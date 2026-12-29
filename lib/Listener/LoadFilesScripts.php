<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Listener;

use OCA\Files\Event\LoadAdditionalScriptsEvent;
use OCA\Files_Sharing\Event\BeforeTemplateRenderedEvent;
use OCA\FolderDesign\AppInfo\Application;
use OCA\FolderDesign\Service\AppFolderService;
use OCA\FolderDesign\Service\ConfigService;
use OCA\FolderDesign\Service\FolderStyleService;
use OCA\FolderDesign\Service\GroupFolderService;
use OCA\FolderDesign\Service\PermissionService;
use OCA\FolderDesign\Service\SymbolService;
use OCP\AppFramework\Services\IInitialState;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\IUser;
use OCP\IUserSession;
use OCP\Share\IShare;
use OCP\Util;
use Psr\Log\LoggerInterface;

/** @template-implements IEventListener<LoadAdditionalScriptsEvent|BeforeTemplateRenderedEvent> */
class LoadFilesScripts implements IEventListener {
	public function __construct(
		private ConfigService $config,
		private GroupFolderService $groupFolders,
		private AppFolderService $appFolders,
		private SymbolService $symbols,
		private FolderStyleService $folderStyles,
		private PermissionService $permissions,
		private IInitialState $initialState,
		private IUserSession $userSession,
		private LoggerInterface $logger,
	) {
	}

	public function handle(Event $event): void {
		if ($event instanceof LoadAdditionalScriptsEvent) {
			$user = $this->userSession->getUser();
			if ($user !== null && $this->permissions->mayStyleFolders($user)) {
				$this->initialState->provideInitialState('symbols', $this->symbols->getNames());
				Util::addInitScript(Application::APP_ID, 'icons');
				Util::addInitScript(Application::APP_ID, 'sidebar');
			}
			$this->load($user);
		} elseif ($event instanceof BeforeTemplateRenderedEvent && $event->getScope() === null) {
			// A public share page; the scope is set on its password page.
			$this->load(null, $this->describeShare($event->getShare()));
		}
	}

	/**
	 * Where the shared folder is stored. Visitors get neither its path nor its name from this.
	 *
	 * @return array{type: string, groupId?: int}
	 */
	private function describeShare(IShare $share): array {
		try {
			$mount = $share->getNode()->getMountPoint();
			if ($mount->getMountType() === 'group') {
				return ['type' => 'group'] + (method_exists($mount, 'getFolderId') ? ['groupId' => $mount->getFolderId()] : []);
			}
			if (in_array($mount->getMountType(), ['external', 'external-session'], true)) {
				return ['type' => 'external'];
			}
		} catch (\Throwable $e) {
			$this->logger->warning('Could not find the storage of a public share', ['app' => Application::APP_ID, 'exception' => $e]);
		}
		return ['type' => 'shared'];
	}

	private function load(?IUser $user, ?array $publicShare = null): void {
		$config = $this->config->get();
		if ($publicShare !== null) {
			// Visitors need not learn which other group folders exist.
			$config['groupFolders'] = array_intersect_key($config['groupFolders'], [($publicShare['groupId'] ?? 0) => true]);
		}
		$this->initialState->provideInitialState('files', [
			'types' => $config['types'],
			'groupFolders' => (object)$config['groupFolders'],
			'starColor' => $config['starColor'],
			'folderShape' => $config['folderShape'],
			'iconSize' => $config['iconSize'],
			'includeSubfolders' => $config['includeSubfolders'],
			'favoriteFirst' => $config['favoriteFirst'],
			'groupFolderPaths' => (object)($user !== null ? $this->groupFolders->getPathsForUser($user) : []),
			'appFolders' => (object)($user !== null && $config['appFolders'] ? $this->appFolders->getIconsForUser($user) : []),
			'appNames' => (object)($user !== null && $config['appFolders'] ? $this->appFolders->getIconsByName() : []),
			'publicShare' => $publicShare,
			'hasFolderStyles' => $this->folderStyles->getAll() !== [],
		]);

		Util::addStyle(Application::APP_ID, 'files');
		// Init scripts run before the Files app, so the first list is not missed.
		Util::addInitScript(Application::APP_ID, 'icons');
		Util::addInitScript(Application::APP_ID, 'files');
	}
}
