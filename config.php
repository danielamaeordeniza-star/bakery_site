<?php
// config.php: loaded first by every page (session, database, helper functions)
define('DEBUG', true);                       // set to false when everything works
error_reporting(E_ALL);
ini_set('display_errors', DEBUG ? '1' : '0');

if (session_status() === PHP_SESSION_NONE) session_start();

$SITE = 'Golden Crust Bakery';

// ---------- database ----------
$local = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);
if ($local) {                                // your own PC (XAMPP)
    $DB_HOST = 'localhost'; $DB_PORT = 3306; $DB_USER = 'root'; $DB_PASS = ''; $DB_NAME = 'bakery_db';
} else {                                     // Railway MySQL (private network)
    $DB_HOST = 'mysql.railway.internal';
    $DB_PORT = 3306;
    $DB_USER = 'root';
    $DB_PASS = 'kpLfLbsYsWYfxrDPzBMkseNEOlhLIHLv';   // = MYSQL_ROOT_PASSWORD in Railway. If "Access denied", paste it again.
    $DB_NAME = 'railway';
}

mysqli_report(MYSQLI_REPORT_OFF);            // pages check results themselves
$db = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, (int)$DB_PORT);
if ($db->connect_error) {
    die('Database connection failed: ' . htmlspecialchars($db->connect_error)
        . ' | host=' . htmlspecialchars($DB_HOST) . ' | db=' . htmlspecialchars($DB_NAME));
}
$db->set_charset('utf8mb4');

// ---------- helpers ----------
if (!function_exists('e')) {
    function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('peso')) {
    function peso($n) { return '₱' . number_format((float)$n, 2); }
}
function is_logged_in() { return !empty($_SESSION['user']); }
function is_staff() {
    return !empty($_SESSION['user']) && in_array($_SESSION['user']['role'] ?? '', ['admin', 'staff'], true);
}
function category_emoji($c) {
    $c = strtolower((string)$c);
    if (strpos($c, 'cake') !== false)  return '🎂';
    if (strpos($c, 'pastr') !== false) return '🥐';
    if (strpos($c, 'drink') !== false) return '☕';
    return '🍞';
}
function flash_set($msg, $type = 'ok') { $_SESSION['flash'] = [$type, $msg]; }
function flash_show() {
    if (!empty($_SESSION['flash'])) {
        [$type, $msg] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="msg ' . e($type === 'ok' ? 'ok' : '') . '">' . e($msg) . '</div>';
    }
}
function trigger_exists(mysqli $db, string $name): bool {
    $st = $db->prepare('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME = ?');
    if (!$st) return false;
    $st->bind_param('s', $name);
    $st->execute();
    $st->bind_result($c);
    $st->fetch();
    $st->close();
    return $c > 0;
}
