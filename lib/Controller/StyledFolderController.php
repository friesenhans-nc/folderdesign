<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Controller;

use OCA\FolderDesign\AppInfo\Application;
use OCA\FolderDesign\Service\FolderStyleService;
use OCA\FolderDesign\Service\StyledFolderService;
use OCA\FolderDesign\Settings\Admin;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AuthorizedAdminSetting;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

/** All folders with a style of their own, for the administration settings */
class StyledFolderController extends Controller {
	private const PAGE = 50;

	public function __construct(
		IRequest $request,
		private StyledFolderService $folders,
		private FolderStyleService $styles,
		private IUserSession $userSession,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[AuthorizedAdminSetting(settings: Admin::class)]
	public function index(int $offset = 0): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse([], Http::STATUS_FORBIDDEN);
		}
		return new JSONResponse($this->folders->getList($user, max(0, $offset), self::PAGE));
	}

	/** Works without access to the folder: only its style is removed. */
	#[AuthorizedAdminSetting(settings: Admin::class)]
	public function destroy(int $fileId): JSONResponse {
		$this->styles->delete([$fileId]);
		return new JSONResponse([]);
	}
}
