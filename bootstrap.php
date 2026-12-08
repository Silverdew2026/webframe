<?php
require_once __DIR__ . '/lib/encode.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/helpers.php';
require_once __DIR__ . '/lib/redis_client.php';

$config = require __DIR__ . '/config.php';
$GLOBALS['config'] = $config;

$dblj = db($config);
$encode = new \encode\Encode($config['encode_key'] ?? 'webframe');
$routes = require __DIR__ . '/routes.php';
