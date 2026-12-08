<?php
$timezone = 'Asia/Shanghai';
date_default_timezone_set($timezone);

return [
    'app_name'  => 'webframe',
    'timezone'  => $timezone,

    'db' => [
        'driver'   => 'sqlite',
        'path'     => __DIR__ . '/data/webframe.sqlite',
        'host'     => '127.0.0.1',
        'dbname'   => 'webframe',
        'username' => 'root',
        'password' => '',
        'charset'  => 'utf8mb4',
    ],

    'redis' => [
        'enabled' => false,
        'host'    => '127.0.0.1',
        'port'    => 6379,
        'timeout' => 1.0,
    ],

    'session' => [
        'timeout' => 600,
    ],

    'encode_key' => 'change-me',
];
