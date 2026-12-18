<?php
require_once 'config.php';

// Where customers land after logging in. Change to match your file name.
$dashboardPage = 'index.php';   // page customers land on after login

// ---- test customer account (for testing only) ----
define('SEED_CUSTOMER', true);   // set to false when you're done testing
$testUser = 'customer1234';
$testPass = 'bakery123';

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

        if ($info['algo']) {
            $ok = password_verify($pw, $stored);
        } else {
            $ok = hash_equals(strtolower($stored), hash('sha256', $pw));
            $legacy = $ok;
        }
    }

    if ($ok) {
        if ($legacy) {
            $newHash = password_hash($pw, PASSWORD_DEFAULT);
            $uid = (int)$u['user_id'];
            $up = $db->prepare('UPDATE users SET password = ? WHERE user_id = ?');
            $up->bind_param('si', $newHash, $uid);
            $up->execute();
        }

        session_regenerate_id(true);
        unset($u['password']);
        $_SESSION['user'] = $u;
        flash_set('Welcome back, ' . $u['full_name'] . '!');

        $go = $next ? $next : $dashboardPage;
        header('Location: ' . $go);
        exit;
    }

    $err = 'Invalid username or password.';
}

$prefillUser = $_POST['username'] ?? '';
$prefillPass = '';
if (SEED_CUSTOMER) {
    if ($prefillUser === '') {
        $prefillUser = $testUser;
    }
    $prefillPass = $testPass;
}

$title = 'Customer Log in';
require 'header.php';
?>
<section class="auth card">
  <h1>Welcome back</h1>
  <p class="sub">Log in to place and track your orders.</p>

  <?php if (isset($_GET['need'])): ?>
    <div class="msg">Please log in to place your order.</div>
  <?php endif; ?>
  <?php if ($err): ?>
    <div class="msg"><?= e($err) ?></div>
  <?php endif; ?>

  <form method="post">
    <label for="username">Username</label>
    <input type="text" id="username" name="username" value="<?= e($prefillUser) ?>" required autofocus autocomplete="username">

    <label for="password">Password</label>
    <input id="password" type="password" name="password" value="<?= e($prefillPass) ?>" required autocomplete="current-password">

    <button type="submit">Log in</button>
  </form>

  <p class="alt-link">No account? <a href="signup.php">Sign up</a></p>
</section>
<?php require 'footer.php'; ?>
