<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Service;

use OCA\GroupFolders\Folder\FolderDefinition;
use OCA\GroupFolders\Folder\FolderManager;
use OCA\GroupFolders\Mount\MountProvider;
use OCP\App\IAppManager;
use OCP\Files\Config\IUserMountCache;
use OCP\IUser;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Access to the optional "Group folders" / "Team folders" app.
 */
class GroupFolderService {
	public function __construct(
		private IAppManager $appManager,
		private IUserMountCache $mountCache,
		private ContainerInterface $container,
		private LoggerInterface $logger,
	) {
	}

	public function isAvailable(): bool {
		return $this->appManager->isEnabledForAnyone('groupfolders') && class_exists(FolderManager::class);
	}

	/**
	 * @return array<int, string> name by group folder id, sorted by name
	 */
	public function getAll(): array {
		$names = [];
		foreach ($this->getDefinitions() as $folder) {
			$names[$folder->id] = $folder->mountPoint;
		}
		natcasesort($names);
		return $names;
	}

	/**
	 * @return array<string, int> group folder id by path inside the user's files
	 */
	public function getPathsForUser(IUser $user): array {
		$idsByRoot = [];
		foreach ($this->getDefinitions() as $folder) {
			$idsByRoot[$folder->rootId] = $folder->id;
		}
		if ($idsByRoot === []) {
			return [];
		}

		// The mount can differ from the configured name if two folders share one.
		$paths = [];
		$root = '/' . $user->getUID() . '/files/';
		foreach ($this->mountCache->getMountsForUser($user) as $mount) {
			$id = $idsByRoot[$mount->getRootId()] ?? null;
			if ($id !== null
				&& $mount->getMountProvider() === MountProvider::class
				&& str_starts_with($mount->getMountPoint(), $root)) {
				$paths['/' . trim(substr($mount->getMountPoint(), strlen($root)), '/')] = $id;
			}
		}
		return $paths;
	}

	/** @return FolderDefinition[] */
	private function getDefinitions(): array {
		if (!$this->isAvailable()) {
			return [];
		}
		try {
			return $this->container->get(FolderManager::class)->getAllFolders();
		} catch (\Throwable $e) {
			$this->logger->error('Could not list the group folders', ['app' => 'folderdesign', 'exception' => $e]);
			return [];
		}
	}
}
