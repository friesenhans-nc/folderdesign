<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Controller;

use OCA\FolderDesign\AppInfo\Application;
use OCA\FolderDesign\Service\FolderStyleService;
use OCA\FolderDesign\Service\PermissionService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\IRequest;
use OCP\IUserSession;

/** The style of a single folder, for its details in the Files app */
class FolderController extends Controller {
	public function __construct(
		IRequest $request,
		private FolderStyleService $styles,
		private PermissionService $permissions,
		private IRootFolder $rootFolder,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	public function show(int $fileId): JSONResponse {
		$folder = $this->find($fileId);
		return $folder === null ? new JSONResponse([], Http::STATUS_NOT_FOUND) : $this->describe($folder);
	}

	#[NoAdminRequired]
	public function update(int $fileId, string $color = '', string $icon = '', bool $subfolders = false): JSONResponse {
		$folder = $this->find($fileId);
		if ($folder === null) {
			return new JSONResponse([], Http::STATUS_NOT_FOUND);
		}
		if (!$this->isEditable($folder)) {
			return new JSONResponse([], Http::STATUS_FORBIDDEN);
		}
		try {
			$this->styles->set($fileId, $color, $icon, $subfolders);
		} catch (\InvalidArgumentException $e) {
			return new JSONResponse(['message' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}
		return $this->describe($folder);
	}

	/** The folder as the current user sees it. It can be reachable in several ways: prefer one that may be changed. */
	private function find(int $fileId): ?Folder {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return null;
		}
		$home = $this->rootFolder->getUserFolder($user->getUID());
		$found = null;
		foreach ($home->getById($fileId) as $node) {
			if ($node instanceof Folder && $node->getPath() !== $home->getPath()) {
				if ($node->isUpdateable()) {
					return $node;
				}
				$found ??= $node;
			}
		}
		return $found;
	}

	private function isEditable(Folder $folder): bool {
		$user = $this->userSession->getUser();
		return $user !== null && $folder->isUpdateable() && $this->permissions->mayStyleFolders($user);
	}

	private function describe(Folder $folder): JSONResponse {
		$own = $this->styles->getAll()[$folder->getId()] ?? ['color' => '', 'icon' => '', 'subfolders' => true];
		return new JSONResponse($own + [
			'effective' => implode('/', $this->styles->getEffective($folder)),
			'editable' => $this->isEditable($folder),
		]);
	}
}
