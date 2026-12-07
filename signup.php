<?php
require_once 'config.php';
if (is_logged_in()) { header('Location: ' . (is_staff() ? 'staff.php' : 'menu.php')); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $n  = trim($_POST['efrelyn'] ?? '');
    $un = trim($_POST['admin1234'] ?? '');
    $pw = (string)($_POST['12345678'] ?? '');
    $pc = (string)($_POST['12345678'] ?? '');

    if ($n === '' || mb_strlen($n) > 100) {
        $err = 'Please enter your full name.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $un)) {
        $err = 'Username: 3-30 letters, numbers or underscores.';
    } elseif (strlen($pw) < 6) {
        $err = 'Password must be at least 6 characters.';
    } elseif ($pw !== $pc) {
        $err = 'The two passwords do not match.';
    } else {
        // make sure the users table accepts the 'customer' role (fixes older databases automatically)
        $ct = $db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS
                          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'role'");
        $col = $ct ? $ct->fetch_row() : null;
        if ($col && stripos($col[0], "'customer'") === false) {
            $db->query("ALTER TABLE users MODIFY role ENUM('admin','staff','customer') NOT NULL DEFAULT 'customer'");
        }

        $h = password_hash($pw, PASSWORD_DEFAULT);
        $role = 'customer';
        $s = $db->prepare('INSERT INTO users (full_name, username, password, role) VALUES (?,?,?,?)');
        $s->bind_param('ssss', $n, $un, $h, $role);
        if ($s->execute()) {
            // log the new customer in straight away
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'user_id'    => (int)$db->insert_id,
                'full_name'  => $n,
                'username'   => $un,
                'role'       => $role,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            flash_set('Welcome to ' . $SITE . ', ' . $n . '! Your account is ready.');
            header('Location: menu.php'); exit;
        }
        $err = ($db->errno == 1062)
             ? 'That username is already taken. Please choose another.'
             : 'Could not create the account: ' . $db->error;
    }
}
$title = 'Join us'; require 'header.php'; ?>
<section class="auth card">
  <h1>Join us</h1>
  <p class="sub">Create an account to order your favourite bakes.</p>
  <?php if ($err) echo '<div class="msg">' . e($err) . '</div>'; ?>
  <form method="post">
    <label for="full_name">Full name</label>
    <input id="full_name" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>" required autocomplete="name">
    <label for="username">Username</label>
    <input id="username" name="username" value="<?= e($_POST['username'] ?? '') ?>" required autocomplete="username">
    <label for="password">Password (6+ characters)</label>
    <input id="password" type="password" name="password" required minlength="6" autocomplete="new-password">
    <label for="confirm">Confirm password</label>
    <input id="confirm" type="password" name="confirm" required minlength="6" autocomplete="new-password">
    <button>Create account</button>
  </form>
  <p class="alt-link">Already have an account? <a href="login.php">Log in</a></p>
</section>
<?php require 'footer.php'; ?>
