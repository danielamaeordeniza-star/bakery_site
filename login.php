<?php
require_once 'config.php';

// ---- test customer account (LOCAL ONLY) -----------------------------------------------------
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

    $ok = false;
    $legacy = false;
    if ($u) {
        $stored = (string)$u['password'];
        $info   = password_get_info($stored);
        if (!empty($info['algo'])) {
            // bcrypt / argon accounts made on the site
            $ok = password_verify($pw, $stored);
        } else {
            // old SHA-256 sample accounts
            $ok = hash_equals(strtolower($stored), hash('sha256', $pw));
            $legacy = $ok;
        }
    }

    if ($ok) {
        if ($legacy) {
            $h   = password_hash($pw, PASSWORD_DEFAULT);
            $uid = (int)$u['user_id'];
            $up  = $db->prepare('UPDATE users SET password = ? WHERE user_id = ?');
            $up->bind_param('si', $h, $uid);
            $up->execute();
        }
        session_regenerate_id(true);
        unset($u['password']);
        $_SESSION['user'] = $u;
        flash_set('Welcome back, ' . $u['full_name'] . '!');
        header('Location: ' . ($next ?: 'menu.php'));
        exit;
    }
    $err = 'Invalid username or password.';
}

$title = 'Customer Log in';
require 'header.php';
?>
<section class="auth card">
  <h1>Welcome back</h1>
  <p class="sub">Log in to place and track your orders.</p>
  <?php
    if (isset($_GET['need'])) echo '<div class="msg">Please log in to place your order.</div>';
    if ($err)                 echo '<div class="msg">' . e($err) . '</div>';
  ?>
  <form method="post">
    <label for="username">Username</label>
    <input id="username" name="username"
           value="<?= e($_POST['username'] ?? (!empty($local) ? $testUser : '')) ?>"
           required autofocus autocomplete="username">

    <label for="password">Password</label>
    <input id="password" type="password" name="password"
           value="<?= !empty($local) ? e($testPass) : '' ?>"
           required autocomplete="current-password">

    <button>Log in</button>
  </form>
  <p class="alt-link">No account? <a href="signup.php">Sign up</a></p>
</section>
<?php require 'footer.php'; ?>
