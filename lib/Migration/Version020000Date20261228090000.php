<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\FolderDesign\Migration;

use Closure;
use OCA\FolderDesign\Service\FolderStyleService;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Table for the styles that single folders get in their details
 */
class Version020000Date20261228090000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		if ($schema->hasTable(FolderStyleService::TABLE)) {
			return null;
		}
		$table = $schema->createTable(FolderStyleService::TABLE);
		$table->addColumn('file_id', Types::BIGINT, ['notnull' => true, 'unsigned' => true]);
		$table->addColumn('color', Types::STRING, ['notnull' => false, 'length' => 7]);
		$table->addColumn('icon', Types::STRING, ['notnull' => false, 'length' => 40]);
		$table->addColumn('subfolders', Types::BOOLEAN, ['notnull' => false, 'default' => false]);
		$table->setPrimaryKey(['file_id']);
		return $schema;
	}
}
