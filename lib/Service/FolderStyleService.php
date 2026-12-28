<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Service;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\Files\FileInfo;
use OCP\IDBConnection;

/**
 * Styles of single folders, set in the details of a folder.
 *
 * They belong to the folder, so everyone with access to it sees the same.
 * Colors and symbols are written like in ConfigService; empty means "not set".
 */
class FolderStyleService {
	public const TABLE = 'folderdesign_folders';

	/** @var array<int, array{color: string, icon: string, subfolders: bool}>|null */
	private ?array $styles = null;
	/** @var array<string, array{color: string, icon: string}> */
	private array $passedOn = [];
	/** @var array<string, array{color: string, icon: string}> by storage and id of the parent folder */
	private array $inherited = [];

	public function __construct(
		private IDBConnection $db,
		private ConfigService $config,
	) {
	}

	/**
	 * @return array<int, array{color: string, icon: string, subfolders: bool}> by file id
	 */
	public function getAll(): array {
		if ($this->styles === null) {
			$this->styles = [];
			$query = $this->db->getQueryBuilder();
			$result = $query->select('file_id', 'color', 'icon', 'subfolders')->from(self::TABLE)->executeQuery();
			while ($row = $result->fetch()) {
				$this->styles[(int)$row['file_id']] = [
					'color' => (string)$row['color'],
					'icon' => (string)$row['icon'],
					'subfolders' => (bool)$row['subfolders'],
				];
			}
			$result->closeCursor();
		}
		return $this->styles;
	}

	/**
	 * @throws \InvalidArgumentException if the color or symbol is malformed
	 */
	public function set(int $fileId, string $color, string $icon, bool $subfolders): void {
		$style = $this->config->style(['color' => $color, 'icon' => $icon], true);
		$this->db->beginTransaction();
		try {
			$this->delete([$fileId]);
			if ($style['color'] !== '' || $style['icon'] !== '') {
				$query = $this->db->getQueryBuilder();
				$query->insert(self::TABLE)->values([
					'file_id' => $query->createNamedParameter($fileId, IQueryBuilder::PARAM_INT),
					'color' => $query->createNamedParameter($style['color']),
					'icon' => $query->createNamedParameter($style['icon']),
					'subfolders' => $query->createNamedParameter($subfolders, IQueryBuilder::PARAM_BOOL),
				])->executeStatement();
			}
			$this->db->commit();
		} catch (\Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
		$this->styles = null;
		$this->passedOn = [];
		$this->inherited = [];
	}

	/** @param list<int> $fileIds */
	public function delete(array $fileIds): void {
		$query = $this->db->getQueryBuilder();
		$query->delete(self::TABLE)
			->where($query->expr()->in('file_id', $query->createNamedParameter($fileIds, IQueryBuilder::PARAM_INT_ARRAY)))
			->executeStatement();
		$this->styles = null;
	}

	/**
	 * The style that applies to a folder: its own, completed by what its parent folders pass on.
	 *
	 * @return array{color: string, icon: string}
	 */
	public function getEffective(FileInfo $folder): array {
		$styles = $this->getAll();
		if ($styles === []) {
			return ['color' => '', 'icon' => ''];
		}
		return $this->complete($styles[$folder->getId()] ?? null, $this->getInherited($folder));
	}

	/**
	 * What the parent folders in the same storage pass on. The nearest folder wins.
	 *
	 * @return array{color: string, icon: string}
	 */
	public function getInherited(FileInfo $folder): array {
		$none = ['color' => '', 'icon' => ''];
		$parentId = $folder->getParentId();
		if ($parentId <= 0 || $this->getAll() === []) {
			return $none;
		}
		$key = $folder->getStorage()->getId() . '::' . $parentId;
		if (!isset($this->inherited[$key])) {
			// Search results come with a differing internal path, so the path is taken from the cache.
			// It is null for the root of a share, whose parent folder belongs to someone else.
			$path = $folder->getStorage()->getCache()->getPathById($parentId);
			$this->inherited[$key] = $path === null ? $none : $this->getPassedOn($folder, $path);
		}
		return $this->inherited[$key];
	}

	private function getPassedOn(FileInfo $folder, string $path): array {
		$key = $folder->getStorage()->getId() . '::' . $path;
		if (!isset($this->passedOn[$key])) {
			$style = $this->getAll()[$folder->getStorage()->getCache()->getId($path)] ?? null;
			$above = $path === '' ? ['color' => '', 'icon' => ''] : $this->getPassedOn($folder, $this->parent($path));
			$this->passedOn[$key] = $this->complete($style !== null && $style['subfolders'] ? $style : null, $above);
		}
		return $this->passedOn[$key];
	}

	private function parent(string $path): string {
		$parent = dirname($path);
		return $parent === '.' ? '' : $parent;
	}

	private function complete(?array $style, array $above): array {
		return [
			'color' => ($style['color'] ?? '') ?: $above['color'],
			'icon' => ($style['icon'] ?? '') ?: $above['icon'],
		];
	}
}
