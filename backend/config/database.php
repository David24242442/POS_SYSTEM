<?php

$mysqlOptions = [];
if (extension_loaded('pdo_mysql')) {
    $mysqlOptions[PDO::ATTR_TIMEOUT] = 3;
    if ($sslCa = env('MYSQL_ATTR_SSL_CA')) {
        $sslKey = defined('Pdo\\Mysql::ATTR_SSL_CA') ? constant('Pdo\\Mysql::ATTR_SSL_CA') : PDO::MYSQL_ATTR_SSL_CA;
        $mysqlOptions[$sslKey] = $sslCa;
    }
}

return [
    'default' => env('DB_CONNECTION', 'mysql_client'),

    'connections' => [
        /*
        |--------------------------------------------------------------------------
        | Client / Branch Local Database (MySQL / MariaDB)
        |--------------------------------------------------------------------------
        */
        'mysql_client' => [
            'driver' => 'mysql',
            'url' => env('DB_CLIENT_URL'),
            'host' => env('DB_CLIENT_HOST', '127.0.0.1'),
            'port' => env('DB_CLIENT_PORT', '3306'),
            'database' => env('DB_CLIENT_DATABASE', 'zyra_pos_client'),
            'username' => env('DB_CLIENT_USERNAME', 'root'),
            'password' => env('DB_CLIENT_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => 'InnoDB',
            'options' => $mysqlOptions,
        ],

        /*
        |--------------------------------------------------------------------------
        | Central / HQ Consolidated Database (PostgreSQL)
        |--------------------------------------------------------------------------
        */
        'pgsql_central' => [
            'driver' => 'pgsql',
            'url' => env('DB_CENTRAL_URL'),
            'host' => env('DB_CENTRAL_HOST', '127.0.0.1'),
            'port' => env('DB_CENTRAL_PORT', '5432'),
            'database' => env('DB_CENTRAL_DATABASE', 'zyra_pos_central'),
            'username' => env('DB_CENTRAL_USERNAME', 'postgres'),
            'password' => env('DB_CENTRAL_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_CENTRAL_SSLMODE', 'prefer'),
            'options' => [
                PDO::ATTR_TIMEOUT => 3,
            ],
        ],

        'sqlite' => [
            'driver' => 'sqlite',
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ],

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],
];
