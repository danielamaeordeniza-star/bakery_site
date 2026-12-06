<?php
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($db)) {
    mysqli_report(MYSQLI_REPORT_OFF);

    // ===== ONLY CHANGE THE PASSWORD LINE =====
    $host = 'mysql.railway.internal';
    $port = 3306;
    $user = 'root';
    $pass = trim('kpLfLbsYsWYfxrDPzBMkseNEOlhLIHLv');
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
  <title><?= e(($title ?? 'Welcome') . ' | ' . $SITE) ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="top">
  <a class="logo" href="index.php">🥖 <?= e($SITE) ?></a>
  <nav>
    <a href="menu.php">Menu</a>
    <a href="cart.php">Basket<?= $cartCount ? ' (' . $cartCount . ')' : '' ?></a>
    <?php if ($user): ?><a href="my_orders.php">My orders</a><?php endif; ?>
    <?php if (is_staff()): ?>
      <a href="staff.php">Dashboard</a>
      <a href="staff_products.php">Products</a>
      <a href="staff_ingredients.php">Ingredients</a>
      <a href="staff_payments.php">Payments</a>
    <?php endif; ?>
    <?php if ($user): ?>
      <a href="logout.php">Log out (<?= e($user['username']) ?>)</a>
    <?php else: ?>
      <a href="login.php">Log in</a>
      <a href="signup.php">Sign up</a>
    <?php endif; ?>
  </nav>
</header>
<main>
<?php flash_show(); ?>

<main>
