<?php
// Finds the database settings on Railway (or falls back to local XAMPP values).
function env_first(array $names, $default = '') {
    foreach ($names as $n) { $v = getenv($n); if ($v !== false && $v !== '') return $v; }
    return $default;
}
function db_settings(): array {
    $u = parse_url(env_first(['MYSQL_URL', 'MYSQL_PUBLIC_URL', 'DATABASE_URL'])) ?: [];
    return [
        'host' => env_first(['MYSQLHOST', 'MYSQL_HOST'], $u['host'] ?? 'localhost'),
        'user' => env_first(['MYSQLUSER', 'MYSQL_USER'], $u['user'] ?? 'root'),
        'pass' => env_first(['MYSQLPASSWORD', 'MYSQL_PASSWORD', 'MYSQL_ROOT_PASSWORD'], isset($u['pass']) ? urldecode($u['pass']) : ''),
        'name' => env_first(['MYSQLDATABASE', 'MYSQL_DATABASE'], isset($u['path']) ? ltrim($u['path'], '/') : 'bakery_db'),
        'port' => (int)env_first(['MYSQLPORT', 'MYSQL_PORT'], $u['port'] ?? 3306),
    ];
}
