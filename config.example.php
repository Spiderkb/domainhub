<?php
// Kopirajte v config.php in prilagodite.
return [
    'app_name'  => 'DomainHub',
    'app_url'   => 'http://localhost:8000',
    'currency'  => 'EUR',
    'timezone'  => 'Europe/Ljubljana',
    // 32-bajtni ključ v base64 za šifriranje API poverilnic (ustvari ga bin/install.php)
    'app_key'   => '',
    'db' => [
        // 'sqlite' ali 'mysql'
        'driver'   => 'sqlite',
        'path'     => __DIR__ . '/storage/database.sqlite',
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'domainhub',
        'username' => 'root',
        'password' => '',
    ],
    'http_timeout' => 30,
    'debug'        => false,
];
