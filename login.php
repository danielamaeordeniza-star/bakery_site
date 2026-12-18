<?php
require_once 'config.php';

// Where customers land after logging in. Change to match your file name.
$dashboardPage = 'dashboard.php';

// ---- test customer account (for testing only) ----
define('SEED_CUSTOMER', true);   // set to false when you're done testing
$testUser = 'customer1234';
$testPass = '12345678';

if (SEED_CUSTOMER) {
    $testHash = password_hash($testPass, PASSWORD_DEFAULT);
    $testRole = 'customer';

    $chk = $db->prepare('SELECT user_id FROM users WHERE username = ?');
    $chk->bind_param('s', $testUser);
    $chk->execute();
    $exists = $chk->get_result()->fetch_assoc();

    if ($exists) {
        $fix = $db->prepare('UPDATE users SET password = ?, role = ? WHERE username = ?');
        $fix->bind_param('sss', $testHash, $testRole, $testUser);
        $fix->execute();
    } else {
        $testName = 'Test Customer';
        $ins = $db->prepare('INSERT INTO users (full_name, username, password, role) VALUES (?, ?, ?, ?)');
        $ins->bind_param('ssss', $testName, $testUser, $testHash, $testRole);
        $ins->execute();
    }
}
// --------------------------------------------------

// Already logged in? Go straight to the dashboard.
if (is_logged_in()) {
    header('Location: ' . $dashboardPage);
    exit;
}

$err = '';
$next = '';
if (isset($_GET['next']) && preg_match('/^[a-z_]+\.php$/', $_GET['next'])) {
    $next = $_GET['next'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $pw = (string)($_POST['password'] ?? '');

    // Only customer accounts can log in here
    $sql = "SELECT user_id, full_name, username, password, role, created_at
            FROM users
            WHERE username = ? AND role = 'customer'";
    $s = $db->prepare($sql);
    $s->bind_param('s', $username);
    $s->execute();
    $u = $s->get_result()->fetch_assoc();

    $ok = false;
    $legacy = false;

    if ($u) {
        $stored = (string)$u['password'];
        $info = password_get_info($stored);

        if
