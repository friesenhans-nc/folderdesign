<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Migration;

use OCP\App\IAppManager;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

/**
 * Until version 1.9 the app had the id "foldercolor". While both are enabled, the settings
 * appear twice and both color the folders. The data of the old app stays as it is.
 */
class DisableFoldercolor implements IRepairStep {
	private const OLD_APP = 'foldercolor';

	public function __construct(
		private IAppManager $appManager,
	) {
	}

	public function getName(): string {
		return 'Disable the earlier app "foldercolor"';
	}

	public function run(IOutput $output): void {
		if ($this->appManager->isEnabledForAnyone(self::OLD_APP)) {
			$this->appManager->disableApp(self::OLD_APP);
			$output->info('The app "foldercolor" was disabled, "folderdesign" replaces it.');
		}
	}
}
