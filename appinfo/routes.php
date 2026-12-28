<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

return [
	'routes' => [
		['name' => 'config#update', 'url' => '/config', 'verb' => 'PUT'],
		['name' => 'folder#show', 'url' => '/folders/{fileId}', 'verb' => 'GET', 'requirements' => ['fileId' => '\d+']],
		['name' => 'folder#update', 'url' => '/folders/{fileId}', 'verb' => 'PUT', 'requirements' => ['fileId' => '\d+']],
	],
];
