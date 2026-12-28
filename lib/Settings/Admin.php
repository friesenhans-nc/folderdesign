<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Settings;

use OCA\FolderDesign\AppInfo\Application;
use OCA\FolderDesign\Service\ConfigService;
use OCA\FolderDesign\Service\GroupFolderService;
use OCA\FolderDesign\Service\SymbolService;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\Settings\IDelegatedSettings;
use OCP\Util;

class Admin implements IDelegatedSettings {
	public function __construct(
		private ConfigService $config,
		private GroupFolderService $groupFolders,
		private SymbolService $symbols,
	) {
	}

	public function getForm(): TemplateResponse {
		Util::addStyle(Application::APP_ID, 'admin');
		Util::addScript(Application::APP_ID, 'icons');
		Util::addScript(Application::APP_ID, 'admin');

		return new TemplateResponse(Application::APP_ID, 'admin', [
			'symbols' => $this->symbols->getNames(),
			'config' => $this->config->get(),
			'groupFoldersAvailable' => $this->groupFolders->isAvailable(),
			'groupFolders' => $this->groupFolders->getAll(),
		], '');
	}

	/** Shows the form in the existing "Theming" section, called "Design" in German. */
	public function getSection(): string {
		return 'theming';
	}

	public function getPriority(): int {
		return 50;
	}

	public function getName(): ?string {
		return 'FolderDesign';
	}

	public function getAuthorizedAppConfig(): array {
		return [];
	}
}
