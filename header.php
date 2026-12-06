<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($db)) {
    mysqli_report(MYSQLI_REPORT_OFF);

    // ===== ONLY CHANGE THE PASSWORD LINE =====
    $host = 'mysql.railway.internal';
    $port = 3306;
    $user = 'root';
    $pass = 'kpLfLbsYsWYfxrDPzBMkseNEOlhLIHLv';  // copy MYSQL_ROOT_PASSWORD from Railway, keep the quotes
    $name = 'railway';
    // =========================================

    if ($pass === 'PASTE_PASSWORD') {
        die('Password not set yet: edit the $pass line in header.php');
    }

    $db = new mysqli($host, $user, $pass, $name, (int)$port);
    if ($db->connect_error) {
        die('Database connection failed: ' . htmlspecialchars($db->connect_error)
            . ' | host=' . htmlspecialchars($host)
            . ' | port=' . (int)$port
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
      <a href="logout.php">Log out</a>
    <?php else: ?>
      <a href="login.php">Log in</a>
      <a href="signup.php">Sign up</a>
    <?php endif; ?>
  </nav>
</header>
<main>
