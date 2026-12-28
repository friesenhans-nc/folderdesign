<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Listener;

use OCA\DAV\Events\SabrePluginAddEvent;
use OCA\FolderDesign\Dav\FolderStylePlugin;
use OCP\BeforeSabrePubliclyLoadedEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use Psr\Container\ContainerInterface;

/** @template-implements IEventListener<SabrePluginAddEvent|BeforeSabrePubliclyLoadedEvent> */
class AddDavPlugin implements IEventListener {
	public function __construct(
		private ContainerInterface $container,
	) {
	}

	public function handle(Event $event): void {
		if ($event instanceof SabrePluginAddEvent || $event instanceof BeforeSabrePubliclyLoadedEvent) {
			$event->getServer()?->addPlugin($this->container->get(FolderStylePlugin::class));
		}
	}
}
