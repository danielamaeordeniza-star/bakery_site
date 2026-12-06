<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($db)) {
    mysqli_report(MYSQLI_REPORT_OFF);

    // OPTIONAL: only fill this in if the automatic method below fails.
    // Paste your MYSQL_URL value (from Railway, MySQL service, Variables).
    $manual_url = '';

    // Read variables from the web server's parent process,
    // which keeps them even when PHP's own environment is empty.
    $master = [];
    $stat = @file_get_contents('/proc/self/stat');
    $paths = [];
    if ($stat && preg_match('/^\d+ \(.*\) \S (\d+)/', $stat, $m)) {
        $paths[] = '/proc/' . $m[1] . '/environ';
    }
    $paths[] = '/proc/1/environ';
    foreach ($paths as $f) {
        $raw = @file_get_contents($f);
        if (!$raw) continue;
        foreach (explode("\0", $raw) as $line) {
            $pos = strpos($line, '=');
            if ($pos) $master[substr($line, 0, $pos)] = substr($line, $pos + 1);
        }
        if (isset($master['MYSQLHOST']) || isset($master['MYSQL_URL'])) break;
    }

    $env = function ($key) use ($master) {
        $v = getenv($key);
        if ($v === false || $v === '') $v = $_ENV[$key] ?? $_SERVER[$key] ?? $master[$key] ?? '';
        return $v;
    };

    $host = $env('MYSQLHOST');
    $user = $env('MYSQLUSER');
    $pass = $env('MYSQLPASSWORD');
    $name = $env('MYSQLDATABASE');
    $port = $env('MYSQLPORT');

    $url = $manual_url ?: $env('MYSQL_URL');
    if ((!$host || $manual_url) && $url) {
        $p = parse_url($url);
        $host = $p['host'] ?? '';
        $port = $p['port'] ?? 3306;
        $user = $p['user'] ?? '';
        $pass = $p['pass'] ?? '';
        $name = ltrim($p['path'] ?? '', '/');
    }

    // Local XAMPP only (never used on Railway when variables are found)
    if (!$host) {
        $host = 'localhost'; $user = 'root'; $pass = ''; $name = 'bakery_db'; $port = 3306;
    }

    $db = new mysqli($host, $user, $pass, $name, (int)($port ?: 3306));
    if ($db->connect_error) {
        die('Database connection failed: ' . htmlspecialchars($db->connect_error)
            . ' | host=' . htmlspecialchars($host));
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
      <a href="logout.php">Log out</a>
    <?php else: ?>
      <a href="login.php">Log in</a>
      <a href="signup.php">Sign up</a>
    <?php endif; ?>
  </nav>
</header>
<main>
