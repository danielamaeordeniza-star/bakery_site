<?php
require_once 'config.php';

// ---- test customer account (LOCAL ONLY) -----------------------------------------------------
// Creates customer1234 / 12345678 once, only when running locally and only if it is missing.
$testUser = 'customer1234';
$testPass = '12345678';
if (!empty($local)) {
    $chk = $db->prepare('SELECT user_id FROM users WHERE username = ?');
    $chk->bind_param('s', $testUser);
    $chk->execute();
    if (!$chk->get_result()->fetch_assoc()) {
        $testName = 'Test Customer';
        $testRole = 'customer';
        $testHash = password_hash($testPass, PASSWORD_DEFAULT);
        $ins = $db->prepare('INSERT INTO users (full_name, username, password, role) VALUES (?, ?, ?, ?)');
        $ins->bind_param('ssss', $testName, $testUser, $testHash, $testRole);
        $ins->execute();
    }
}
// ---------------------------------------------------------------------------------------------

if (is_logged_in()) {
    header('Location: ' . (is_staff() ? 'staff.php' : 'menu.php'));
    exit;
}

$err  = '';
$next = preg_match('/^[a-z_]+\.php$/', (string)($_GET['next'] ?? '')) ? $_GET['next'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $pw       = (string)($_POST['password'] ?? '');

    // Only customer accounts can log in here
    $s = $db->prepare(
        "SELECT user_id, full_name, username, password, role, created_at
         FROM users
         WHERE username = ? AND role = 'customer'"
    );
    $s->bind_param('s', $username);
    $s->execute();
    $u = $s->get_result()->fetch_assoc();

    $ok = false; $legacy = false;
    if ($u) {
        $stored = (string)$u['password'];
        if (str_starts_with($stored, '$2y$') ||
