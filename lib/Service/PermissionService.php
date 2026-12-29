<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Service;

use OCA\FolderDesign\Settings\Admin;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\Settings\IManager;

/** Who may set the style of single folders. Changing the folder itself must be allowed too. */
class PermissionService {
	public function __construct(
		private ConfigService $config,
		private IGroupManager $groupManager,
		private IManager $settingsManager,
	) {
	}

	public function mayStyleFolders(IUser $user): bool {
		return !$this->config->get()['adminOnly'] || $this->isAdmin($user);
	}

	/** Administrators, and members of groups that the settings of this app are delegated to */
	private function isAdmin(IUser $user): bool {
		if ($this->groupManager->isAdmin($user->getUID())) {
			return true;
		}
		foreach ($this->settingsManager->getAllowedAdminSettings('theming', $user) as $settings) {
			foreach ($settings as $setting) {
				if ($setting instanceof Admin) {
					return true;
				}
			}
		}
		return false;
	}
}
