<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Controller;

use OCA\FolderDesign\AppInfo\Application;
use OCA\FolderDesign\Service\ConfigService;
use OCA\FolderDesign\Service\GroupFolderService;
use OCA\FolderDesign\Settings\Admin;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AuthorizedAdminSetting;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

class ConfigController extends Controller {
	public function __construct(
		IRequest $request,
		private ConfigService $config,
		private GroupFolderService $groupFolderService,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[AuthorizedAdminSetting(settings: Admin::class)]
	public function update(array $types = [], array $groupFolders = [], string $starColor = '', bool $favoriteFirst = true, int $iconSize = ConfigService::ICON_SIZE_DEFAULT, bool $includeSubfolders = true, string $folderShape = 'standard', bool $appFolders = true, bool $adminOnly = false): JSONResponse {
		if (!$this->groupFolderService->isAvailable()) {
			// The form cannot list them, so keep what is stored until the app is back.
			$groupFolders = $this->config->get()['groupFolders'];
		}
		try {
			$this->config->set([
				'types' => $types,
				'groupFolders' => $groupFolders,
				'starColor' => $starColor,
				'favoriteFirst' => $favoriteFirst,
				'iconSize' => $iconSize,
				'folderShape' => $folderShape,
				'includeSubfolders' => $includeSubfolders,
				'appFolders' => $appFolders,
				'adminOnly' => $adminOnly,
			]);
		} catch (\InvalidArgumentException $e) {
			return new JSONResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}
		return new JSONResponse([]);
	}
}
