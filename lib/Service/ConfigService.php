<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Service;

use OCP\AppFramework\Services\IAppConfig;

/**
 * Reads and writes the folder styles.
 *
 * A style is ['color' => '#rrggbb' or '', 'icon' => symbol name, 'none' or ''].
 * An empty value means "leave it as Nextcloud (or the folder type) has it".
 * The type 'app' is for the folders of other apps: without a symbol they show the icon of the app.
 */
class ConfigService {
	public const TYPES = ['personal', 'favorite', 'shared', 'group', 'external', 'app'];
	/** Icon size in the list view in pixels. The rows are always 44px high. */
	public const ICON_SIZE_DEFAULT = 24;
	public const ICON_SIZE_MIN = 16;
	public const ICON_SIZE_MAX = 40;
	private const KEY = 'styles';

	public function __construct(
		private IAppConfig $appConfig,
	) {
	}

	public function get(): array {
		return $this->normalize($this->appConfig->getAppValueArray(self::KEY));
	}

	/**
	 * @throws \InvalidArgumentException if a color or symbol is malformed
	 */
	public function set(array $config): array {
		$config = $this->normalize($config, true);
		$this->appConfig->setAppValueArray(self::KEY, $config);
		return $config;
	}

	private function normalize(array $config, bool $strict = false): array {
		$types = [];
		foreach (self::TYPES as $type) {
			$types[$type] = $this->style($config['types'][$type] ?? [], $strict);
		}

		$groupFolders = [];
		foreach ((array)($config['groupFolders'] ?? []) as $id => $style) {
			$style = $this->style($style, $strict);
			if ((int)$id > 0 && ($style['color'] !== '' || $style['icon'] !== '')) {
				$groupFolders[(int)$id] = $style;
			}
		}

		return [
			'types' => $types,
			'groupFolders' => $groupFolders,
			'starColor' => $this->match($config['starColor'] ?? '', '/^#[0-9a-f]{6}$/D', $strict),
			'iconSize' => max(self::ICON_SIZE_MIN, min(self::ICON_SIZE_MAX, (int)($config['iconSize'] ?? self::ICON_SIZE_DEFAULT))),
			'folderShape' => $this->match($config['folderShape'] ?? '', '/^[a-z]{1,20}$/D', $strict) ?: 'standard',
			'includeSubfolders' => (bool)($config['includeSubfolders'] ?? true),
			'favoriteFirst' => (bool)($config['favoriteFirst'] ?? true),
			'appFolders' => (bool)($config['appFolders'] ?? true),
			'adminOnly' => (bool)($config['adminOnly'] ?? false),
		];
	}

	/**
	 * @throws \InvalidArgumentException if $strict and a color or symbol is malformed
	 */
	public function style(mixed $style, bool $strict): array {
		$style = is_array($style) ? $style : [];
		return [
			'color' => $this->match($style['color'] ?? '', '/^#[0-9a-f]{6}$/D', $strict),
			'icon' => $this->match($style['icon'] ?? '', '/^[a-z][a-z-]{0,39}$/D', $strict),
		];
	}

	private function match(mixed $value, string $pattern, bool $strict): string {
		$value = is_string($value) ? strtolower($value) : '';
		if ($value === '' || preg_match($pattern, $value) === 1) {
			return $value;
		}
		if ($strict) {
			throw new \InvalidArgumentException('Invalid color or symbol');
		}
		return '';
	}
}
