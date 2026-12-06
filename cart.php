<?php
require_once 'config.php';
$cart = $_SESSION['cart'] ?? [];
if (isset($_GET['remove'])) { unset($_SESSION['cart'][(int)$_GET['remove']]); header('Location: cart.php'); exit; }
$err = ''; $ok = '';

$items = []; $total = 0;
if ($cart) {
    $ids = implode(',', array_map('intval', array_keys($cart)));
    $r = $db->query("SELECT * FROM products WHERE product_id IN ($ids) AND is_active=1");
    if ($r) while ($p = $r->fetch_assoc()) {
        $p['qty'] = (int)$cart[(int)$p['product_id']]; $p['sub'] = $p['qty'] * $p['price'];
        $total += $p['sub']; $items[] = $p;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $items) {
    if (!isset($_SESSION['user'])) { header('Location: login.php?need=1'); exit; }
    $uid  = (int)$_SESSION['user']['user_id'];
    $name = $_SESSION['user']['full_name'];

    $db->begin_transaction();
    $good = true; $msg = ''; $oid = 0;

    foreach ($items as $it) {                       // lock + check stock
        $s = $db->prepare('SELECT stock_qty FROM products WHERE product_id=? FOR UPDATE');
        $pid = (int)$it['product_id'];
        $s->bind_param('i', $pid); $s->execute();
        $row = $s->get_result()->fetch_row();
        if (!$row || (int)$row[0] < (int)$it['qty']) { $good = false; $msg = 'Not enough stock for ' . $it['product_name']; break; }
    }
    if ($good) {                                    // total starts at 0 and is set after the items are saved
        $o = $db->prepare("INSERT INTO orders (user_id, customer_name, status, total_amount) VALUES (?, ?, 'pending', 0)");
        $o->bind_param('is', $uid, $name);
        $good = $o->execute();
        $oid = $good ? (int)$db->insert_id : 0;
    }
    if ($good) {
        $i = $db->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?,?,?,?)');
        foreach ($items as $it) {
            $pid = (int)$it['product_id']; $qty = (int)$it['qty']; $price = (string)$it['price'];
            $i->bind_param('iiis', $oid, $pid, $qty, $price);
            if (!$i->execute()) { $good = false; break; }
        }
    }
    if ($good) {
        $good = $db->query("UPDATE orders SET total_amount = (SELECT COALESCE(SUM(subtotal),0) FROM order_items WHERE order_id=$oid) WHERE order_id=$oid") !== false;
    }
    if ($good) {
        $db->commit(); $_SESSION['cart'] = []; $items = [];
        $ok = "Order #$oid placed! Please pay at pickup.";
    } else {
        $db->rollback();
        $err = $msg ?: 'Sorry, we could not place your order. Please try again.';
    }
}

$title = 'Basket'; require 'header.php'; ?>
<h1>Your basket</h1>
<?php if ($ok) echo '<div class="msg ok">' . e($ok) . '</div>'; if ($err) echo '<div class="msg">' . e($err) . '</div>'; ?>
<?php if (!$items): ?><p>Your basket is empty. <a href="menu.php">Browse the menu</a>.</p>
<?php else: ?>
<table><tr><th>Product</th><th>Price</th><th>Qty</th><th>Subtotal</th><th></th></tr>
<?php foreach ($items as $it): ?>
<tr><td><?= e($it['product_name']) ?></td><td><?= peso($it['price']) ?></td><td><?= (int)$it['qty'] ?></td>
<td><?= peso($it['sub']) ?></td><td><a href="cart.php?remove=<?= (int)$it['product_id'] ?>">Remove</a></td></tr>
<?php endforeach; ?>
<tr><th colspan="3">Total</th><th colspan="2"><?= peso($total) ?></th></tr></table>
<form method="post"><button>Place order</button></form>
<?php endif; require 'footer.php'; ?>
