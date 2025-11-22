<?php

declare(strict_types=1);

$container = require __DIR__ . '/../bootstrap.php';

/** @var \App\Database $database */
$database = $container['database'];

$sqlFile = __DIR__ . '/../database/migrations/001_init.sql';
if (!file_exists($sqlFile)) {
    fwrite(STDERR, "Migration file not found\n");
    exit(1);
}

$sql = file_get_contents($sqlFile);
if ($sql === false) {
    fwrite(STDERR, "Unable to read migration file\n");
    exit(1);
}

$database->pdo()->exec($sql);

echo "Database migrated successfully." . PHP_EOL;
