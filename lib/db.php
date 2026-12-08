<?php
function db(array $cfg): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $d = $cfg['db'];
    if (($d['driver'] ?? 'sqlite') === 'mysql') {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $d['host'], $d['dbname'], $d['charset']);
        $pdo = new PDO($dsn, $d['username'], $d['password'], [PDO::ATTR_PERSISTENT => true]);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->query("SET NAMES " . $d['charset']);

        // Pin the MySQL session time zone to PHP's current UTC offset so
        // DATETIME values written by PHP and by NOW() never disagree.
        // A numeric offset works everywhere; named zones require the
        // mysql.time_zone* tables to be loaded, which is not guaranteed.
        $off = (new DateTime('now'))->getOffset();
        $abs = abs($off);
        $pdo->query(sprintf("SET time_zone = '%s%02d:%02d'",
            $off < 0 ? '-' : '+', intdiv($abs, 3600), intdiv($abs % 3600, 60)));
    } else {
        $path = $d['path'];
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $pdo = new PDO('sqlite:' . $path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('PRAGMA foreign_keys = ON');
    }

    return $pdo;
}
