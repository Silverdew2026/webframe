<?php
/**
 * Idempotent installer: creates all tables for the configured driver.
 *
 * CLI:  php install.php
 * Web:  open install.php in a browser once, then delete or protect it.
 */
require_once __DIR__ . '/bootstrap.php';

$driver = $config['db']['driver'] ?? 'sqlite';
$file = __DIR__ . '/schema/schema.' . ($driver === 'mysql' ? 'mysql' : 'sqlite') . '.sql';
$sql = file_get_contents($file);
if ($sql === false) {
    exit("Cannot read schema file: $file\n");
}

$statements = array_filter(array_map('trim', explode(';', $sql)));
foreach ($statements as $stmt) {
    if ($stmt !== '') {
        $dblj->exec($stmt);
    }
}

$msg = "webframe installed OK (driver: $driver). You can register the first account now.\n";
if (PHP_SAPI === 'cli') {
    echo $msg;
} else {
    header('Content-Type: text/plain; charset=utf-8');
    echo $msg;
}
