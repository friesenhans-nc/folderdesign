<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Service;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\Files\Config\ICachedMountFileInfo;
use OCP\Files\Config\IUserMountCache;
use OCP\IDBConnection;
use OCP\IL10N;
use OCP\IUser;

/** Lists the folders with a style of their own for the administration settings */
class StyledFolderService {
	public function __construct(
		private FolderStyleService $styles,
		private IUserMountCache $mountCache,
		private IDBConnection $db,
		private IL10N $l,
	) {
	}

	/**
	 * Sorted by name, without folders in the trash bin.
	 *
	 * @return array{total: int, folders: list<array{id: int, color: string, icon: string, name: string, details: string}>}
	 */
	public function getList(IUser $viewer, int $offset, int $limit): array {
		$styles = $this->styles->getAll();
		$names = $this->getNames(array_keys($styles));
		$folders = [];
		foreach (array_slice(array_keys($names), $offset, $limit) as $id) {
			$folders[] = [
				'id' => $id,
				'color' => $styles[$id]['color'],
				'icon' => $styles[$id]['icon'],
			] + $this->describe($id, $names[$id], $viewer);
		}
		return ['total' => count($names), 'folders' => $folders];
	}

	/**
	 * @param list<int> $ids
	 * @return array<int, string> names by file id
	 */
	private function getNames(array $ids): array {
		$names = [];
		foreach (array_chunk($ids, 500) as $chunk) {
			$query = $this->db->getQueryBuilder();
			$result = $query->select('fileid', 'name', 'path')->from('filecache')
				->where($query->expr()->in('fileid', $query->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)))
				->executeQuery();
			while ($row = $result->fetch()) {
				if (!str_starts_with((string)$row['path'], 'files_trashbin/')) {
					$names[(int)$row['fileid']] = (string)$row['name'];
				}
			}
			$result->closeCursor();
		}
		ksort($names);
		asort($names, SORT_NATURAL | SORT_FLAG_CASE);
		return $names;
	}

	/**
	 * Names of folders that only their owner can see are not shown to others, not even to administrators.
	 *
	 * @return array{name: string, details: string}
	 */
	private function describe(int $id, string $name, IUser $viewer): array {
		$home = $own = $first = null;
		$isShared = false;
		foreach ($this->mountCache->getMountsForFileId($id) as $mount) {
			$first ??= $mount;
			if ($mount->getUser()->getUID() === $viewer->getUID()) {
				$own ??= $mount;
			}
			if ($mount->getMountPoint() === '/' . $mount->getUser()->getUID() . '/') {
				$home = $mount;
			} else {
				$isShared = true;
			}
		}
		if ($first === null) {
			return ['name' => $this->l->t('Folder without a known location'), 'details' => ''];
		}
		if ($home !== null && $own === null && !$isShared) {
			return ['name' => $this->l->t('Folder that is not shared'), 'details' => $this->l->t('Folder of %s', [$home->getUser()->getDisplayName()])];
		}

		$shown = $own ?? $home ?? $first;
		$path = $this->getPath($shown);
		$kind = match (true) {
			$home !== null => $this->l->t('Folder of %s', [$home->getUser()->getDisplayName()]),
			str_starts_with($shown->getMountProvider(), 'OCA\\GroupFolders\\') => $this->l->t('Group folder'),
			str_starts_with($shown->getMountProvider(), 'OCA\\Files_External\\') => $this->l->t('External storage'),
			default => '',
		};
		return [
			// The root of a storage has no name of its own there.
			'name' => basename($path) ?: $name,
			'details' => implode(' · ', array_filter([$path, $kind])),
		];
	}

	/** The path as the user of the mount sees it */
	private function getPath(ICachedMountFileInfo $mount): string {
		$prefix = '/' . $mount->getUser()->getUID() . '/files/';
		$path = rtrim($mount->getPath(), '/');
		return str_starts_with($path, $prefix) ? substr($path, strlen($prefix)) : '';
	}
}
