<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Service;

use OCP\App\IAppManager;
use OCP\Config\IUserConfig;
use OCP\IAppConfig;
use OCP\INavigationManager;
use OCP\IUser;
use OCP\L10N\IFactory;
use Psr\Log\LoggerInterface;

/**
 * Finds the folders in which other apps store files, such as "Talk" or "Notes".
 *
 * Nextcloud keeps no list of them. Most apps save the path in the settings of the user,
 * the others always use the same name. For apps that are not known here, a folder at the top
 * level counts too if it has the name of the app.
 */
class AppFolderService {
	/**
	 * Known apps: 'keys' are the user settings that hold a path, 'default' the names used without one.
	 * A default can be translated by the app, so both the English and the translated name count.
	 * 'app' names another app that holds the settings, 'config' an app setting with the default name.
	 */
	private const KNOWN = [
		'spreed' => ['keys' => ['attachment_folder', 'recording_folder'], 'default' => ['Talk'], 'config' => 'default_attachment_folder'],
		'notes' => ['keys' => ['settings'], 'default' => ['Notes'], 'config' => 'defaultFolder'],
		'photos' => ['keys' => ['photosLocation'], 'default' => ['Photos']],
		'deck' => ['keys' => ['attachment_folder'], 'default' => ['Deck']],
		'calendar' => ['keys' => ['attachmentsFolder'], 'default' => ['Calendar'], 'app' => 'dav'],
		'collectives' => ['keys' => ['user_folder'], 'default' => ['Collectives', '.Collectives'], 'config' => 'default_user_folder'],
		'cookbook' => ['keys' => ['folder'], 'default' => ['Recipes']],
		'forms' => ['keys' => [], 'default' => ['Forms']],
		'maps' => ['keys' => [], 'default' => ['Maps']],
		'assistant' => ['keys' => ['data_folder'], 'default' => ['Assistant'], 'config' => 'default_data_folder'],
		'bookmarks' => ['keys' => ['archive.filePath', 'backup.filePath'], 'default' => ['Bookmarks', 'Bookmarks Backups']],
		'whiteboard' => ['keys' => [], 'default' => ['Whiteboard Recordings']],
		'cospend' => ['keys' => ['outputDirectory'], 'default' => ['Cospend']],
		'phonetrack' => ['keys' => ['autoexportpath'], 'default' => ['PhoneTrack_export']],
		'integration_google' => ['keys' => ['drive_output_dir', 'photo_output_dir', 'drive_shared_with_me_output_dir'], 'default' => ['Google Drive', 'Google Photos']],
		'integration_onedrive' => ['keys' => ['onedrive_output_dir'], 'default' => ['OneDrive import']],
		'integration_dropbox' => ['keys' => ['output_dir'], 'default' => ['Dropbox import']],
		'music' => ['keys' => ['path'], 'default' => []],
		'memories' => ['keys' => ['timelinePath'], 'default' => []],
	];

	/** Parts of Nextcloud whose settings hold paths that are no folders of an app */
	private const IGNORED = ['core', 'dav', 'files', 'files_external', 'files_sharing', 'files_trashbin', 'files_versions', 'settings', 'theming', 'viewer', 'foldercolor', 'folderdesign', 'groupfolders'];

	/** Apps in the navigation that store no files, but have names that people also give to their own folders */
	private const WITHOUT_FOLDER = ['contacts', 'external', 'mail', 'tasks'];

	public function __construct(
		private IAppManager $appManager,
		private IUserConfig $userConfig,
		private IAppConfig $appConfig,
		private IFactory $l10nFactory,
		private INavigationManager $navigation,
		private LoggerInterface $logger,
	) {
	}

	/**
	 * The folders need not exist.
	 *
	 * @return array<string, string> URL of the icon of the app, or '' if it has none, by path inside the user's files
	 */
	public function getIconsForUser(IUser $user): array {
		$icons = [];
		$others = array_diff($this->userConfig->getApps($user->getUID()), array_keys(self::KNOWN), self::IGNORED);
		foreach ([...array_keys(self::KNOWN), ...$others] as $app) {
			if (!$this->appManager->isEnabledForUser($app, $user)) {
				continue;
			}
			try {
				$paths = isset(self::KNOWN[$app]) ? $this->getKnownPaths($app, $user) : $this->guessPaths($app, $user);
			} catch (\Throwable $e) {
				$this->logger->warning('Could not find the folders of the app ' . $app, ['app' => 'folderdesign', 'exception' => $e]);
				continue;
			}
			foreach ($paths as $path) {
				$path = '/' . trim($path, '/');
				if ($path !== '/') {
					$icons[$path] ??= $this->appManager->getAppIcon($app, true) ?? $this->appManager->getAppIcon($app) ?? '';
				}
			}
		}
		return $icons;
	}

	/**
	 * Apps in the navigation that are not known here, for example ones written for this Nextcloud.
	 *
	 * @return array<string, string> URL of the icon by name, see normalizeName()
	 */
	public function getIconsByName(): array {
		$icons = [];
		foreach ($this->navigation->getAll() as $entry) {
			$app = (string)($entry['app'] ?? $entry['id']);
			if (isset(self::KNOWN[$app]) || in_array($app, [...self::IGNORED, ...self::WITHOUT_FOLDER], true) || $this->appManager->isShipped($app)) {
				continue;
			}
			$icon = ($entry['icon'] ?? '') ?: ($this->appManager->getAppIcon($app) ?? '');
			foreach ([$entry['name'] ?? '', $app] as $name) {
				$name = $this->normalizeName((string)$name);
				if ($name !== '') {
					$icons[$name] ??= $icon;
				}
			}
		}
		return $icons;
	}

	/** "Foto-Planer" and "fotoplaner" are the same name. js/files.js does the same with the folders. */
	private function normalizeName(string $name): string {
		$name = \Normalizer::normalize($name, \Normalizer::FORM_C) ?: $name;
		return preg_replace('/[\s_-]+/u', '', mb_strtolower($name)) ?? '';
	}

	/** @return list<string> */
	private function getKnownPaths(string $app, IUser $user): array {
		$known = self::KNOWN[$app];
		$values = $this->userConfig->getValues($user->getUID(), $known['app'] ?? $app);
		if ($app === 'notes') {
			$values['settings'] = json_decode((string)($values['settings'] ?? ''), true)['notesPath'] ?? '';
		} elseif ($app === 'memories') {
			// Several folders are possible here.
			return explode(';', (string)($values['timelinePath'] ?? ''));
		}

		$paths = [];
		foreach ($known['keys'] as $key) {
			if (is_string($values[$key] ?? null) && $values[$key] !== '') {
				$paths[] = $values[$key];
			}
		}
		if ($paths !== []) {
			return $paths;
		}

		$defaults = $known['default'];
		if (isset($known['config']) && $this->appConfig->hasKey($app, $known['config'], null)) {
			$configured = $this->appConfig->getValueString($app, $known['config'], '', $this->appConfig->isLazy($app, $known['config']));
			if ($configured !== '') {
				$defaults = [$configured];
			}
		}
		$l = $this->l10nFactory->get($app, $this->l10nFactory->getUserLanguage($user));
		foreach ($defaults as $name) {
			$paths[] = $name;
			$paths[] = str_starts_with($name, '.') ? '.' . $l->t(substr($name, 1)) : $l->t($name);
		}
		return $paths;
	}

	/**
	 * Other apps: settings that are named like a folder and hold an absolute path.
	 *
	 * @return list<string>
	 */
	private function guessPaths(string $app, IUser $user): array {
		return array_values(array_filter(
			$this->userConfig->getValues($user->getUID(), $app, '', true),
			static fn (mixed $value, string $key): bool => is_string($value)
				&& preg_match('/folder|director|dir$|path|location/i', $key) === 1
				&& preg_match('/last|recent|url/i', $key) === 0
				&& preg_match('#^/[^/\x00-\x1f][^\x00-\x1f]{0,250}$#D', $value) === 1,
			ARRAY_FILTER_USE_BOTH,
		));
	}
}
