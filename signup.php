<?php
require_once 'config.php';

// Where customers land after logging in / signing up
$customerHome = 'index.php';

if (is_logged_in()) {
    $dest = is_staff() ? 'staff.php' : $customerHome;
    header('Location: ' . $dest);
    exit;
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $n  = trim($_POST['full_name'] ?? '');
    $un = trim($_POST['username'] ?? '');
    $pw = (string)($_POST['password'] ?? '');
    $pc = (string)($_POST['confirm'] ?? '');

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
            // account created: send the customer to the login page
            flash_set('Account created! Please log in, ' . $n . '.');
            header('Location: login.php?user=' . urlencode($un));
            exit;
        }

        if ($db->errno == 1062) {
            $err = 'That username is already taken. Please choose another.';
        } else {
            $err = 'Could not create the account: ' . $db->error;
        }
    }
}

$title = 'Join us';
require 'header.php';
?>
<section class="auth card">
  <h1>Join us</h1>
  <p class="sub">Create an account to order your favourite bakes.</p>

  <?php if ($err): ?>
    <div class="msg"><?= e($err) ?></div>
  <?php endif; ?>

  <form method="post">
    <label for="full_name">Full name</label>
    <input type="text" id="full_name" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>" required autofocus autocomplete="name">

    <label for="username">Username</label>
    <input type="text" id="username" name="username" value="<?= e($_POST['username'] ?? '') ?>" required autocomplete="username">

    <label for="password">Password (6+ characters)</label>
    <input id="password" type="password" name="password" required minlength="6" autocomplete="new-password">

    <label for="confirm">Confirm password</label>
    <input id="confirm" type="password" name="confirm" required minlength="6" autocomplete="new-password">

    <button type="submit">Create account</button>
  </form>

  <p class="alt-link">Already have an account? <a href="login.php">Log in</a></p>
</section>
<?php require 'footer.php'; ?>
