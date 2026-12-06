if (!isset($db)) {
    mysqli_report(MYSQLI_REPORT_OFF);

    // Look for each variable in every place PHP may store it
    $env = function ($key) {
        $v = getenv($key);
        if ($v === false || $v === '') $v = $_ENV[$key] ?? $_SERVER[$key] ?? '';
        return $v;
    };

    $host = $env('MYSQLHOST');
    $user = $env('MYSQLUSER');
    $pass = $env('MYSQLPASSWORD');
    $name = $env('MYSQLDATABASE');
    $port = $env('MYSQLPORT');

    // Fallback: a single MYSQL_URL variable, if present
    if (!$host && ($url = $env('MYSQL_URL'))) {
        $p = parse_url($url);
        $host = $p['host'] ?? '';
        $port = $p['port'] ?? 3306;
        $user = $p['user'] ?? '';
        $pass = $p['pass'] ?? '';
        $name = ltrim($p['path'] ?? '', '/');
    }

    // Local XAMPP fallback only when running on your own PC
    if (!$host) {
        $host = 'localhost'; $user = 'root'; $pass = ''; $name = 'bakery_db'; $port = 3306;
    }

    $db = new mysqli($host, $user, $pass, $name, (int)$port);
    if ($db->connect_error) {
        die('Database connection failed: ' . htmlspecialchars($db->connect_error)
            . ' | host=' . htmlspecialchars($host ?: 'EMPTY'));
    }
    $db->set_charset('utf8mb4');
}
