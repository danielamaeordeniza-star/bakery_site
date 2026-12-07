<?php
require_once 'config.php';

// ---- default admin account -----------------------------------------------------------------
// Makes sure the account admin1234 / 12345678 exists (created once, only if it is missing).
// It is stored in the database like any other account, so you can change its password later.
// When you are done testing: change that password, then set SEED_ADMIN to false.
define('SEED_ADMIN', true);
if (SEED_ADMIN) {
    $seedUser = 'admin1234'; $seedPass = '12345678';
    $chk = $db->prepare('SELECT user_id FROM users WHERE username = ?');
    $chk->bind_param('s', $seedUser);
    $chk->execute();
    if (!$chk->get_result()->fetch_assoc()) {
        $seedName = 'Admin'; $seedRole = 'admin'; $seedHash = password_hash($seedPass, PASSWORD_DEFAULT);
        $ins = $db->prepare('INSERT INTO users (full_name, username, password, role) VALUES (?, ?, ?, ?)');
        $ins->bind_param('ssss', $seedName, $seedUser, $seedHash, $seedRole);
        $ins->execute();
    }
}
// ---------------------------------------------------------------------------------------------
if (is_logged_in()) { header('Location: ' . (is_staff() ? 'staff.php' : 'menu.php')); exit; }

$err = '';
$next = preg_match('/^[a-z_]+\.php$/', (string)($_GET['next'] ?? '')) ? $_GET['next'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $pw       = (string)($_POST['password'] ?? '');

    $s = $db->prepare('SELECT user_id, full_name, username, password, role, created_at FROM users WHERE username = ?');
    $s->bind_param('s', $username);
    $s->execute();
    $u = $s->get_result()->fetch_assoc();

    $ok = false; $legacy = false;
    if ($u) {
        $stored = (string)$u['password'];
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon')) {
            $ok = password_verify($pw, $stored);                         // accounts made on the site
        } else {
            $ok = hash_equals(strtolower($stored), hash('sha256', $pw)); // original sample accounts
            $legacy = $ok;
        }
    }

    if ($ok) {
        if ($legacy) {                                                    // upgrade old SHA-256 hash to bcrypt
            $h = password_hash($pw, PASSWORD_DEFAULT);
            $up = $db->prepare('UPDATE users SET password = ? WHERE user_id = ?');
            $uid = (int)$u['user_id'];
            $up->bind_param('si', $h, $uid);
            $up->execute();
        }
        session_regenerate_id(true);
        unset($u['password']);
        $_SESSION['user'] = $u;
        flash_set('Welcome back, ' . $u['full_name'] . '!');
        header('Location: ' . ($next ?: (in_array($u['role'], ['admin', 'staff'], true) ? 'staff.php' : 'menu.php')));
        exit;
    }
    $err = 'Invalid username or password.';
}

$title = 'Log in'; require 'header.php'; ?>
<section class="auth card">
  <h1>Welcome back</h1>
  <p class="sub">Log in to place and track your orders.</p>
  <?php if (isset($_GET['need'])) echo '<div class="msg">Please log in to place your order.</div>';
        if ($err) echo '<div class="msg">' . e($err) . '</div>'; ?>
  <form method="post">
    <label for="username">Username</label>
    <input id="username" name="username" value="<?= e($_POST['username'] ?? ($local ? 'admin1234' : '')) ?>" required autofocus autocomplete="username">
    <label for="password">Password</label>
    <input id="password" type="password" name="password" value="<?= $local ? '12345678' : '' ?>" required autocomplete="current-password">
    <button>Log in</button>
  </form>
  <p class="alt-link">No account? <a href="signup.php">Sign up</a></p>
</section>
<?php require 'footer.php'; ?>
