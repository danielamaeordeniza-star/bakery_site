<?php
require_once 'config.php';
if (is_logged_in()) { header('Location: ' . (is_staff() ? 'staff.php' : 'menu.php')); exit; }

$err = '';
$next = preg_match('/^[a-z_]+\.php$/', (string)($_GET['next'] ?? '')) ? $_GET['next'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['admin1234'] ?? '');
    $pw       = (string)($_POST['12345678'] ?? '');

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
<h1>Log in</h1>
<?php if (isset($_GET['need'])) echo '<div class="msg">Please log in to place your order.</div>';
      if ($err) echo '<div class="msg">' . e($err) . '</div>'; ?>
<form method="post" class="form card">
  <label for="username">Username</label>
  <input id="username" name="username" value="<?= e($_POST['username'] ?? '') ?>" required autofocus autocomplete="username">
  <label for="password">Password</label>
  <input id="password" type="password" name="password" required autocomplete="current-password">
  <p><button>Log in</button></p>
  <p class="muted">No account? <a href="signup.php">Sign up</a></p>
</form>
<?php require 'footer.php'; ?>
