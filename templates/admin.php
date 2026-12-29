<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

/** @var \OCP\IL10N $l */
/** @var array $_ */

use OCA\FolderDesign\Service\ConfigService;

$config = $_['config'];

$icons = $_['symbols'];

$types = [
	'personal' => [$l->t('Personal folders'), $l->t('Your own folders that are not shared')],
	'favorite' => [$l->t('Favorites'), $l->t('Folders marked with a star')],
	'shared' => [$l->t('Shares'), $l->t('Folders you share and folders shared with you')],
	'group' => [$l->t('Group folders'), $l->t('Applies to every group folder without its own style')],
	'external' => [$l->t('External storage'), $l->t('Connected storage, for example SMB, SFTP or S3')],
	'app' => [$l->t('Folders of apps'), $l->t('Used by other apps, for example Talk, Notes or Calendar')],
];

// Colors and symbols by folder type, in the order of $types. Folders of apps are added below. An empty value is the Nextcloud default.
$colorSeries = [
	[$l->t('Nextcloud default'), ['', '', '', '', ''], ''],
	[$l->t('Classic'), ['#0082c9', '#e9a100', '#2d8a4e', '#7b4bb3', '#5f6b76'], ''],
	[$l->t('Vivid'), ['#1565ff', '#ffb300', '#00a651', '#e5007d', '#ff5a1f'], '#d50000'],
	[$l->t('Pastel'), ['#a5c8f0', '#f7dc8c', '#a9dcb4', '#d3b8ec', '#f5bfae'], '#c77700'],
	[$l->t('Nature'), ['#5b7f3a', '#d9a02e', '#2f6f63', '#a5532a', '#7a6a58'], ''],
	[$l->t('Ocean'), ['#0b5fa5', '#f2b84b', '#12a5a0', '#23407a', '#6fb7d9'], ''],
	[$l->t('Sunset'), ['#e4572e', '#ffc145', '#c2336b', '#6b2d73', '#f08a5d'], ''],
	[$l->t('Subtle'), ['#6c8299', '#b59a5b', '#6f9482', '#8d7ba3', '#8a8d91'], ''],
	[$l->t('Shades of gray'), ['#8c9196', '#2b2f33', '#6b7075', '#4a4f54', '#b5b9bd'], ''],
];
$symbolSeries = [
	[$l->t('Nextcloud default'), ['', '', '', '', '']],
	[$l->t('Classic'), ['', 'star', 'share-variant', 'account-group', 'server']],
	[$l->t('People'), ['account', 'heart', 'account-multiple', 'account-group', 'earth']],
	[$l->t('Office'), ['briefcase', 'flag', 'email', 'domain', 'archive']],
	[$l->t('Technology'), ['laptop', 'lightbulb', 'link-variant', 'network', 'database']],
	[$l->t('Home'), ['home', 'heart', 'account-plus', 'account-group', 'harddisk']],
	[$l->t('Security'), ['lock', 'star', 'link-variant', 'shield', 'server']],
	[$l->t('No symbols'), ['none', 'none', 'none', 'none', 'none', 'none']],
];

$shapes = [
	'standard' => $l->t('Nextcloud default'),
	'rounded' => $l->t('Rounded'),
	'angular' => $l->t('Angular'),
	'outline' => $l->t('Outline'),
	'register' => $l->t('Tab on the right'),
	'twotone' => $l->t('Two-tone'),
	'open' => $l->t('Open'),
	'document' => $l->t('With document'),
	'glossy' => $l->t('Glossy'),
];
$otherShapes = [
	'circle' => $l->t('Circle'),
	'square' => $l->t('Square'),
	'hexagon' => $l->t('Hexagon'),
	'box' => $l->t('Box'),
	'briefcase' => $l->t('Briefcase'),
	'book' => $l->t('Book'),
	'clipboard' => $l->t('Clipboard'),
	'cloud' => $l->t('Cloud'),
	'house' => $l->t('House'),
	'shield' => $l->t('Shield'),
	'symbol' => $l->t('Symbol only'),
];

$series = static function (string $kind, string $heading, string $hint, array $list) use ($types): void { ?>
	<h3 id="folderdesign-<?php p($kind); ?>-heading"><?php p($heading); ?></h3>
	<p class="settings-hint"><?php p($hint); ?></p>
	<div class="folderdesign-series" role="group" aria-labelledby="folderdesign-<?php p($kind); ?>-heading">
		<?php foreach ($list as $entry) { ?>
			<button type="button" class="folderdesign-card" aria-pressed="false"
				data-series="<?php p($kind); ?>"
				data-values="<?php p(json_encode(array_combine(array_keys($types), array_pad($entry[1], count($types), '')))); ?>"
				data-star="<?php p($entry[2] ?? ''); ?>">
				<span class="folderdesign-card-preview" aria-hidden="true"></span>
				<span><?php p($entry[0]); ?></span>
			</button>
		<?php } ?>
	</div>
<?php };

$row = static function (string $kind, string $key, string $name, string $hint, array $style) use ($l, $icons): void {
	$id = 'folderdesign-' . $kind . '-' . $key;
	$inherit = $kind === 'group' ? $l->t('As for all group folders') : $l->t('Nextcloud default');
	$inheritColor = $key === 'app' ? $l->t('As for other folders') : $inherit;
	$inheritIcon = $key === 'app' ? $l->t('Icon of the app') : $l->t('Symbol: %s', [$inherit]);
	?>
	<li class="folderdesign-row" data-kind="<?php p($kind); ?>" data-key="<?php p($key); ?>" data-color="<?php p($style['color']); ?>">
		<span class="folderdesign-preview" aria-hidden="true"></span>
		<span class="folderdesign-name">
			<strong><?php p($name); ?></strong>
			<?php if ($hint !== '') { ?><small><?php p($hint); ?></small><?php } ?>
		</span>
		<span class="folderdesign-color">
			<label class="hidden-visually" for="<?php p($id); ?>-color"><?php p($l->t('Color for %s', [$name])); ?></label>
			<input type="color" id="<?php p($id); ?>-color">
			<span class="folderdesign-value" data-default="<?php p($inheritColor); ?>"></span>
			<button type="button" class="folderdesign-clear" aria-label="<?php p($l->t('Reset color for %s', [$name])); ?>" title="<?php p($l->t('Reset color')); ?>">✕</button>
		</span>
		<span class="folderdesign-icon">
			<label class="hidden-visually" id="<?php p($id); ?>-icon-label" for="<?php p($id); ?>-icon-button"><?php p($l->t('Symbol for %s', [$name])); ?></label>
			<button type="button" class="folderdesign-choice" id="<?php p($id); ?>-icon-button" aria-haspopup="dialog" aria-expanded="false"
				aria-labelledby="<?php p($id); ?>-icon-label <?php p($id); ?>-icon-button"></button>
			<?php // Holds the value and the names for js/admin.js, which shows them with the symbols. ?>
			<select id="<?php p($id); ?>-icon" hidden>
				<option value=""><?php p($inheritIcon); ?></option>
				<option value="none"<?php if ($style['icon'] === 'none') { ?> selected<?php } ?>><?php p($l->t('No symbol')); ?></option>
				<?php foreach ($icons as $icon => $label) { ?>
					<option value="<?php p($icon); ?>"<?php if ($style['icon'] === $icon) { ?> selected<?php } ?>><?php p($label); ?></option>
				<?php } ?>
			</select>
		</span>
	</li>
	<?php
};
?>
<div id="folderdesign-admin" class="section"
	data-saving="<?php p($l->t('Saving …')); ?>"
	data-saved="<?php p($l->t('Saved. Reload the Files page to see the change.')); ?>"
	data-error="<?php p($l->t('The settings could not be saved.')); ?>">
	<h2>FolderDesign</h2>
	<p class="settings-hint"><?php p($l->t('Choose a color and, if you like, a symbol for each kind of folder. The settings apply to all accounts in the Files app of the web interface.')); ?></p>

	<?php
	$series('color', $l->t('Color style'), $l->t('Changes only the colors. The symbols stay as they are.'), $colorSeries);
	$series('icon', $l->t('Symbol series'), $l->t('Changes only the symbols. The colors stay as they are.'), $symbolSeries);
	?>

	<h3><?php p($l->t('Basic shape')); ?></h3>
	<p class="settings-hint"><?php p($l->t('Changes the look of the folder itself, for all folders. Colors and symbols stay as they are.')); ?></p>
	<div id="folderdesign-shapes" data-shape="<?php p($config['folderShape']); ?>">
		<?php foreach (['folders' => [$l->t('Folders'), $shapes], 'others' => [$l->t('Other shapes instead of a folder'), $otherShapes]] as $group => [$heading, $list]) { ?>
			<h4 id="folderdesign-shapes-<?php p($group); ?>"><?php p($heading); ?></h4>
			<div class="folderdesign-series" role="group" aria-labelledby="folderdesign-shapes-<?php p($group); ?>">
				<?php foreach ($list as $shape => $name) { ?>
					<button type="button" class="folderdesign-card" aria-pressed="false" data-shape-name="<?php p($shape); ?>">
						<span class="folderdesign-card-preview" aria-hidden="true"></span>
						<span><?php p($name); ?></span>
					</button>
				<?php } ?>
			</div>
		<?php } ?>
		<p class="settings-hint"><?php p($l->t('With "Symbol only" there is no folder around the symbol: every kind of folder is shown as the symbol chosen for it. Folders without a symbol keep the folder.')); ?></p>
	</div>

	<h3><?php p($l->t('Icon size')); ?></h3>
	<p class="settings-hint"><?php p($l->t('Applies to files and folders in the list view. The grid view keeps its size.')); ?></p>
	<div class="folderdesign-size">
		<label class="hidden-visually" for="folderdesign-size"><?php p($l->t('Icon size')); ?></label>
		<input type="range" id="folderdesign-size" step="2"
			min="<?php p((string)ConfigService::ICON_SIZE_MIN); ?>"
			max="<?php p((string)ConfigService::ICON_SIZE_MAX); ?>"
			value="<?php p((string)$config['iconSize']); ?>"
			data-default="<?php p((string)ConfigService::ICON_SIZE_DEFAULT); ?>">
		<output for="folderdesign-size" data-default="<?php p($l->t('Nextcloud default')); ?>"></output>
		<span class="folderdesign-size-preview" aria-hidden="true"></span>
	</div>

	<h3><?php p($l->t('Adjust individually')); ?></h3>
	<ul class="folderdesign-list">
		<?php foreach ($types as $type => [$name, $hint]) {
			$row('type', $type, $name, $hint, $config['types'][$type]);
		} ?>
	</ul>

	<div class="folderdesign-options">
		<span class="folderdesign-star" data-color="<?php p($config['starColor']); ?>">
			<label for="folderdesign-star"><?php p($l->t('Color of the favorite star')); ?></label>
			<input type="color" id="folderdesign-star">
			<span class="folderdesign-value" data-default="<?php p($l->t('Nextcloud default')); ?>"></span>
			<button type="button" class="folderdesign-clear" aria-label="<?php p($l->t('Reset color of the favorite star')); ?>" title="<?php p($l->t('Reset color')); ?>">✕</button>
		</span>
		<span>
			<input type="checkbox" class="checkbox" id="folderdesign-subfolders"<?php if ($config['includeSubfolders']) { ?> checked<?php } ?>>
			<label for="folderdesign-subfolders"><?php p($l->t('Include subfolders: they get the color and symbol of the folder above them')); ?></label>
		</span>
		<span>
			<input type="checkbox" class="checkbox" id="folderdesign-favorite-first"<?php if ($config['favoriteFirst']) { ?> checked<?php } ?>>
			<label for="folderdesign-favorite-first"><?php p($l->t('Use the favorites style for shares, group folders and external storage too')); ?></label>
		</span>
		<span>
			<input type="checkbox" class="checkbox" id="folderdesign-app-folders"<?php if ($config['appFolders']) { ?> checked<?php } ?>>
			<label for="folderdesign-app-folders"><?php p($l->t('Recognize folders of apps and show the icon of the app on them')); ?></label>
		</span>
	</div>

	<h3><?php p($l->t('Individual group folders')); ?></h3>
	<?php if (!$_['groupFoldersAvailable']) { ?>
		<p class="settings-hint"><?php p($l->t('Install and enable the app "Team folders" (formerly "Group folders") to give group folders their own colors.')); ?></p>
	<?php } elseif ($_['groupFolders'] === []) { ?>
		<p class="settings-hint"><?php p($l->t('There are no group folders yet.')); ?></p>
	<?php } else { ?>
		<ul class="folderdesign-list">
			<?php foreach ($_['groupFolders'] as $id => $name) {
				$row('group', (string)$id, $name, '', $config['groupFolders'][$id] ?? ['color' => '', 'icon' => '']);
			} ?>
		</ul>
	<?php } ?>

	<h3 id="folderdesign-styled-heading"><?php p($l->t('Folders with their own color or symbol')); ?></h3>
	<p class="settings-hint"><?php p($l->t('Set by users in the details of a folder. "Reset" removes the color and the symbol for everyone, and the folder follows the settings above again. It takes effect at once.')); ?></p>
	<div class="folderdesign-options">
		<span>
			<input type="checkbox" class="checkbox" id="folderdesign-admin-only"<?php if ($config['adminOnly']) { ?> checked<?php } ?>>
			<label for="folderdesign-admin-only"><?php p($l->t('Only administrators may set the color and symbol of single folders')); ?></label>
		</span>
	</div>
	<ul id="folderdesign-styled" class="folderdesign-list" aria-labelledby="folderdesign-styled-heading"
		data-reset="<?php p($l->t('Reset')); ?>"
		data-reset-label="<?php p($l->t('Reset color and symbol of %s', ['%s'])); ?>"></ul>
	<button type="button" id="folderdesign-styled-more" hidden><?php p($l->t('Show more')); ?></button>
	<p id="folderdesign-styled-status" class="settings-hint" role="status"
		data-empty="<?php p($l->t('No folder has its own color or symbol.')); ?>"
		data-error="<?php p($l->t('The list could not be loaded.')); ?>"
		data-failed="<?php p($l->t('The folder could not be reset.')); ?>"></p>

	<div id="folderdesign-picker" popover role="dialog" aria-label="<?php p($l->t('Symbol')); ?>">
		<input type="search" role="combobox" autocomplete="off" aria-expanded="true" aria-autocomplete="list" aria-controls="folderdesign-picker-list"
			aria-label="<?php p($l->t('Search symbol')); ?>" placeholder="<?php p($l->t('Search symbol')); ?>">
		<div id="folderdesign-picker-list" role="listbox" aria-label="<?php p($l->t('Symbol')); ?>"></div>
		<p role="status" data-empty="<?php p($l->t('No symbol found')); ?>"></p>
	</div>

	<p class="folderdesign-buttons">
		<button type="button" id="folderdesign-reset"><?php p($l->t('Reset everything')); ?></button>
		<span id="folderdesign-status" role="status"></span>
	</p>
</div>
