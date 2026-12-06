<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($db)) {
    mysqli_report(MYSQLI_REPORT_OFF);

    // ===== FILL THESE IN (Railway > MySQL service > Variables > eye icon) =====
    // Use the PUBLIC values (MYSQL_PUBLIC_URL), they work from anywhere.
    $manual = [
        'host' => '',        // e.g. xxxx.proxy.rlwy.net
        'port' => '',        // e.g. 12345
        'user' => '',        // e.g. root
        'pass' => '',        // your MYSQLPASSWORD
        'name' => '',        // e.g. railway
    ];
    // =========================================================================

    $get = function ($key) {
        $v = getenv($key);
        if ($v === false || $v === '') $v = $_ENV[$key] ?? $_SERVER[$key] ?? '';
        return $v;
    };

    if ($manual['host'] !== '') {
        // 1) values typed above
        $host = $manual['host'];
        $port = $manual['port'];
        $user = $manual['user'];
        $pass = $manual['pass'];
        $name = $manual['name'];
    } else {
        // 2) Railway variables, if PHP can see them
        $host = $get('MYSQLHOST');
        $port = $get('MYSQLPORT');
        $user = $get('MYSQLUSER');
        $pass = $get('MYSQLPASSWORD');
        $name = $get('MYSQLDATABASE');

        // 3) or a single MYSQL_URL
        if (!$host && ($url = $get('MYSQL_URL'))) {
            $p = parse_url($url);
            $host = $p['host'] ?? '';
            $port = $p['port'] ?? '';
            $user = isset($p['user']) ? urldecode($p['user']) : '';
            $pass = isset($p['pass']) ? urldecode($p['pass']) : '';
            $name = ltrim($p['path'] ?? '', '/');
        }

        // 4) local XAMPP
        if (!$host) {
            $host = 'localhost'; $port = 3306; $user = 'root'; $pass = ''; $name = 'bakery_db';
        }
    }

    $db = new mysqli($host, $user, $pass, $name, (int)($port ?: 3306));
    if ($db->connect_error) {
        die('Database connection failed: ' . htmlspecialchars($db->connect_error)
            . ' | host=' . htmlspecialchars($host)
            . ' | port=' . htmlspecialchars((string)($port ?: 3306))
            . ' | user=' . htmlspecialchars($user)
            . ' | db=' . htmlspecialchars($name));
    }
    $db->set_charset('utf8mb4');
}

if (!function_exists('e')) {
    function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('peso')) {
    function peso($n) { return '₱' . number_format((float)$n, 2); }
}
if (!function_exists('is_logged_in')) {
    function is_logged_in() { return !empty($_SESSION['user_id']); }
}
if (!function_exists('category_emoji')) {
    function category_emoji($c) {
        $c = strtolower((string)$c);
        if (strpos($c, 'cake') !== false)  return '🎂';
        if (strpos($c, 'pastr') !== false) return '🥐';
        if (strpos($c, 'drink') !== false) return '☕';
        return '🍞';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Golden Crust Bakery') ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
  <a href="index.php"><strong>🥖 Golden Crust Bakery</strong></a>
  <nav>
    <a href="menu.php">Menu</a>
    <?php if (is_logged_in()): ?>
      <a href="logout.php">Log in</a>
    <?php endif; ?>
  </nav>
</header>
<main>
