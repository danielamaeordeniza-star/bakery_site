<?php
require_once 'config.php';

// Where customers land after logging in
$customerHome = 'index.php';

// ---- default admin account (testing only) ----------------------------------------------
define('SEED_ADMIN', true);   // set to false when you are done testing
if (SEED_ADMIN) {
    $seedUser = 'admin1234';
    $seedPass = '12345678';
    $chk = $db->prepare('SELECT user_id FROM users WHERE username = ?');
    $chk->bind_param('s', $seedUser);
    $chk->execute();
    if (!$chk->get_result()->fetch_assoc()) {
        $seedName = 'Admin';
        $seedRole = 'admin';
        $seedHash = password_hash($seedPass, PASSWORD_DEFAULT);
        $ins = $db->prepare('INSERT INTO users (full_name, username, password, role) VALUES (?, ?, ?, ?)');
        $ins->bind_param('ssss', $seedName, $seedUser, $seedHash, $seedRole);
        $ins->execute();
    }
}

// ---- test customer account (testing only) ----------------------------------------------
define('SEED_CUSTOMER', true);   // set to false when you are done testing
$testUser = 'customer1234';
$testPass = '12345678';
if (SEED_CUSTOMER) {
    $testHash = password_hash($testPass, PASSWORD_DEFAULT);
    $testRole = 'customer';
    $chk2 = $db->prepare('SELECT user_id FROM users WHERE username = ?');
    $chk2->bind_param('s', $testUser);
    $chk2->execute();
    if ($chk2->get_result()->fetch_assoc()) {
        $fix = $db->prepare('UPDATE users SET password = ?, role = ? WHERE username = ?');
        $fix->bind_param('sss', $testHash, $testRole, $testUser);
        $fix->execute();
    } else {
        $testName = 'Test Customer';
        $ins2 = $db->prepare('INSERT INTO users (full_name, username, password, role) VALUES (?, ?, ?, ?)');
        $ins2->bind_param('ssss', $testName, $testUser, $testHash, $testRole);
        $ins2->execute();
    }
}
// -----------------------------------------------------------------------------------------

// Already logged in? Staff go to staff.php, customers go to index.php
if (is_logged_in()) {
    $dest = is_staff() ? 'staff.php' : $customerHome;
    header('Location: ' . $dest);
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

    $s = $db->prepare('SELECT user_id, full_name, username, password, role, created_at FROM users WHERE username = ?');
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

        $isStaffRole = in_array($u['role'], ['admin', 'staff'], true);
        if ($next) {
            $go = $next;
        } elseif ($isStaffRole) {
            $go = 'staff.php';
        } else {
            $go = $customerHome;
        }
        header('Location: ' . $go);
        exit;
    }

    $err = 'Invalid username or password.';
}

$prefillUser = $_POST['username'] ?? '';
$prefillPass = '';
$fromSignup = false;

// Coming from the sign up page? Prefill the new username.
if ($prefillUser === '' && isset($_GET['user']) && preg_match('/^[A-Za-z0-9_.]{3,30}$/', $_GET['user'])) {
    $prefillUser = $_GET['user'];
    $fromSignup = true;
}

if (SEED_CUSTOMER && !$fromSignup) {
    if ($prefillUser === '') {
        $prefillUser = $testUser;
    }
    $prefillPass = $testPass;
}

$title = 'Log in';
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
