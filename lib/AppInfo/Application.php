<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\AppInfo;

use OCA\DAV\Events\SabrePluginAddEvent;
use OCA\Files\Event\LoadAdditionalScriptsEvent;
use OCA\Files_Sharing\Event\BeforeTemplateRenderedEvent;
use OCA\FolderDesign\Listener\AddDavPlugin;
use OCA\FolderDesign\Listener\LoadFilesScripts;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\BeforeSabrePubliclyLoadedEvent;

class Application extends App implements IBootstrap {
	public const APP_ID = 'folderdesign';

	public function __construct() {
		parent::__construct(self::APP_ID);
	}

	public function register(IRegistrationContext $context): void {
		$context->registerEventListener(LoadAdditionalScriptsEvent::class, LoadFilesScripts::class);
		$context->registerEventListener(BeforeTemplateRenderedEvent::class, LoadFilesScripts::class);
		$context->registerEventListener(SabrePluginAddEvent::class, AddDavPlugin::class);
		$context->registerEventListener(BeforeSabrePubliclyLoadedEvent::class, AddDavPlugin::class);
	}

	public function boot(IBootContext $context): void {
	}
}
