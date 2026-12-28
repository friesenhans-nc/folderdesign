<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Dav;

use OCA\DAV\Connector\Sabre\Directory;
use OCA\FolderDesign\Service\FolderStyleService;
use Sabre\DAV\INode;
use Sabre\DAV\PropFind;
use Sabre\DAV\Server;
use Sabre\DAV\ServerPlugin;

/** Tells the Files app the style of single folders, as "color/symbol" */
class FolderStylePlugin extends ServerPlugin {
	public const PROPERTY = '{http://nextcloud.org/ns}folderdesign';

	public function __construct(
		private FolderStyleService $styles,
	) {
	}

	public function initialize(Server $server): void {
		$server->on('propFind', $this->propFind(...));
	}

	private function propFind(PropFind $propFind, INode $node): void {
		if ($node instanceof Directory) {
			$propFind->handle(self::PROPERTY, fn (): string => implode('/', $this->styles->getEffective($node->getFileInfo())));
		}
	}
}
