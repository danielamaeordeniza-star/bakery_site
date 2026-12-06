<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($db)) {
    mysqli_report(MYSQLI_REPORT_OFF);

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

    if (!$host && ($url = $env('MYSQL_URL'))) {
        $p = parse_url($url);
        $host = $p['host'] ?? '';
        $port = $p['port'] ?? 3306;
        $user = $p['user'] ?? '';
        $pass = $p['pass'] ?? '';
        $name = ltrim($p['path'] ?? '', '/');
    }

    // Used when PHP does not receive Railway's variables
    if (!$host) {
        $host = 'PASTE_MYSQLHOST';
        $port = 3306;                    // PASTE your MYSQLPORT
        $user = 'root';                  // PASTE your MYSQLUSER
        $pass = 'PASTE_MYSQLPASSWORD';
        $name = 'railway';               // PASTE your MYSQLDATABASE
    }

    $db = new mysqli($host, $user, $pass, $name, (int)$port);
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
