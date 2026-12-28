<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Migration;

use OCA\FolderDesign\AppInfo\Application;
use OCA\FolderDesign\Service\FolderStyleService;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IAppConfig;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

/**
 * Until version 1.9 the app had the id "foldercolor". On installation, this takes over
 * the settings and the styles of single folders from that app and leaves its data as it is.
 */
class TakeOverFoldercolor implements IRepairStep {
	private const OLD_APP = 'foldercolor';
	private const OLD_TABLE = 'foldercolor_folders';
	private const CONFIG_KEY = 'styles';

	public function __construct(
		private IDBConnection $db,
		private IAppConfig $appConfig,
	) {
	}

	public function getName(): string {
		return 'Take over the settings of the earlier app "foldercolor"';
	}

	public function run(IOutput $output): void {
		if ($this->appConfig->hasKey(self::OLD_APP, self::CONFIG_KEY, null)
			&& !$this->appConfig->hasKey(Application::APP_ID, self::CONFIG_KEY, null)) {
			$this->appConfig->setValueArray(
				Application::APP_ID,
				self::CONFIG_KEY,
				$this->appConfig->getValueArray(self::OLD_APP, self::CONFIG_KEY),
			);
		}

		if (!$this->db->tableExists(self::OLD_TABLE) || $this->hasStyles()) {
			return;
		}
		$query = $this->db->getQueryBuilder();
		$result = $query->select('file_id', 'color', 'icon', 'subfolders')->from(self::OLD_TABLE)->executeQuery();
		$rows = $result->fetchAll();
		$result->closeCursor();
		foreach ($rows as $row) {
			$insert = $this->db->getQueryBuilder();
			$insert->insert(FolderStyleService::TABLE)->values([
				'file_id' => $insert->createNamedParameter((int)$row['file_id'], IQueryBuilder::PARAM_INT),
				'color' => $insert->createNamedParameter($row['color']),
				'icon' => $insert->createNamedParameter($row['icon']),
				'subfolders' => $insert->createNamedParameter((bool)$row['subfolders'], IQueryBuilder::PARAM_BOOL),
			])->executeStatement();
		}
	}

	private function hasStyles(): bool {
		$query = $this->db->getQueryBuilder();
		$result = $query->select('file_id')->from(FolderStyleService::TABLE)->setMaxResults(1)->executeQuery();
		$row = $result->fetch();
		$result->closeCursor();
		return $row !== false;
	}
}
