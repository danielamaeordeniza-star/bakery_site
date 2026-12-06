<?php
require_once __DIR__ . '/db_env.php';   // reads Railway's MYSQL* variables (or local XAMPP defaults)
$cfg = db_settings();
$DB_HOST = $cfg['host']; $DB_USER = $cfg['user']; $DB_PASS = $cfg['pass']; $DB_NAME = $cfg['name']; $DB_PORT = $cfg['port'];
$DEBUG   = false;   // set true ONLY while testing: shows the real error message
$SITE    = 'Golden Crust Bakery';

// ---- Sessions (safer cookie settings) ----
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$https,'httponly'=>true,'samesite'=>'Lax']);
session_start();

// ---- Database: errors become exceptions, shown as a friendly message ----
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
set_exception_handler(function (Throwable $t) use ($DEBUG) {
    error_log((string)$t);
    http_response_code(500);
    $msg = $DEBUG ? $t->getMessage() : 'Something went wrong. Please try again later.';
    if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok'=>false,'message'=>$msg]);
    } else { echo e($msg); }
});
$db = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);
$db->set_charset('utf8mb4');

// ---- Helpers ----
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function peso($n) { return '₱' . number_format((float)$n, 2); }
function cart_count() { return array_sum(array_map('intval', $_SESSION['cart'] ?? [])); }
function is_logged_in() { return isset($_SESSION['user']); }
function is_staff() { return is_logged_in() && in_array($_SESSION['user']['role'], ['admin','staff'], true); }
function require_staff() { if (!is_staff()) redirect('login.php'); }
function redirect($url) { header('Location: ' . $url); exit; }
function category_emoji($c) { return ['Bread'=>'🍞','Cakes'=>'🎂','Pastries'=>'🥐'][$c] ?? '🧁'; }
function set_flash($msg, $type = 'ok') { $_SESSION['flash'] = [$msg, $type]; }
function take_flash() { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function json_out($data, $code = 200) {
    http_response_code($code); header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE); exit;
}

// ---- CSRF protection for every POST form ----
function csrf_token() { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check($json = false) {
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        if ($json) json_out(['ok'=>false,'message'=>'Session expired. Refresh the page.'], 419);
        http_response_code(419); die('Session expired. Go back, refresh the page and try again.');
    }
}

// ---- Basket logic shared by menu.php and api/cart.php ----
function add_to_cart(mysqli $db, int $pid, int $qty): array {
    $qty = max(1, min(99, $qty));
    $s = $db->prepare('SELECT product_name, stock_qty FROM products WHERE product_id=? AND is_active=1');
    $s->bind_param('i', $pid); $s->execute();
    $p = $s->get_result()->fetch_assoc();
    if (!$p) return [false, 'That item is not available.'];
    $stock = (int)$p['stock_qty'];
    if ($stock < 1) return [false, $p['product_name'] . ' is sold out.'];
    $want = ($_SESSION['cart'][$pid] ?? 0) + $qty;
    $_SESSION['cart'][$pid] = min($want, $stock);
    return [true, $want > $stock ? "Only $stock available — basket updated." : 'Added to your basket 🧺'];
}
