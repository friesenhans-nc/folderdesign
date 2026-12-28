<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\BackgroundJob;

use OCA\FolderDesign\Service\FolderStyleService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\IJob;
use OCP\BackgroundJob\TimedJob;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/** Removes the styles of folders that no longer exist. Folders in the trash bin keep theirs. */
class CleanUp extends TimedJob {
	public function __construct(
		ITimeFactory $time,
		private IDBConnection $db,
		private FolderStyleService $styles,
	) {
		parent::__construct($time);
		$this->setInterval(24 * 60 * 60);
		$this->setTimeSensitivity(IJob::TIME_INSENSITIVE);
	}

	protected function run($argument): void {
		foreach (array_chunk(array_keys($this->styles->getAll()), 500) as $fileIds) {
			$query = $this->db->getQueryBuilder();
			$result = $query->select('fileid')->from('filecache')
				->where($query->expr()->in('fileid', $query->createNamedParameter($fileIds, IQueryBuilder::PARAM_INT_ARRAY)))
				->executeQuery();
			$existing = array_map(intval(...), $result->fetchAll(\PDO::FETCH_COLUMN));
			$result->closeCursor();
			$gone = array_values(array_diff($fileIds, $existing));
			if ($gone !== []) {
				$this->styles->delete($gone);
			}
		}
	}
}
