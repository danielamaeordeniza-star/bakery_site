<?php
$title = 'Orders';
require 'init.php';
require_login();

function trigger_exists(mysqli $db, string $name): bool {
    $st = $db->prepare('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME = ?');
    if (!$st) return false;
    $st->bind_param('s', $name);
    $st->execute();
    $st->bind_result($c);
    $st->fetch();
    $st->close();
    return $c > 0;
}

function get_order(mysqli $db, int $oid): ?array {
    if (is_admin()) {
        $st = $db->prepare('SELECT * FROM orders WHERE order_id = ?');
        $st->bind_param('i', $oid);
    } else {
        $uid = current_user_id();
        $st = $db->prepare('SELECT * FROM orders WHERE order_id = ? AND user_id = ?');
        $st->bind_param('ii', $oid, $uid);
    }
    $st->execute();
    return $st->get_result()->fetch_assoc() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $oid    = (int)($_POST['order_id'] ?? 0);
    $order  = get_order($db, $oid);

    if (!$order || $order['status'] !== 'pending') {
        flash_set('That order cannot be changed.', 'err');
        redirect('orders.php');
    }

    if ($action === 'pay') {
        $method = $_POST['method'] ?? 'cash';
        if (!in_array($method, ['cash', 'gcash', 'card'], true)) $method = 'cash';
        $amount = (string)$order['total_amount'];

        $db->begin_transaction();
        $st = $db->prepare('INSERT INTO payments (order_id, amount_paid, payment_method) VALUES (?, ?, ?)');
        $ok = false;
        if ($st) {
            $st->bind_param('iss', $oid, $amount, $method);
            $ok = $st->execute();
        }
        if ($ok) $ok = $db->query("UPDATE orders SET status = 'completed' WHERE order_id = $oid AND status = 'pending'") !== false;
        if ($ok && !trigger_exists($db, 'trg_orders_after_update')) {
            $ok = $db->query("UPDATE products p JOIN order_items oi ON oi.product_id = p.product_id
                              SET p.stock_qty = p.stock_qty - oi.quantity WHERE oi.order_id = $oid") !== false;
        }
        if ($ok) {
            $db->commit();
            flash_set("Payment recorded. Order #$oid is completed.");
        } else {
            $db->rollback();
            flash_set('Could not record the payment (check the stock levels).', 'err');
        }
        redirect('orders.php');
    }

    if ($action === 'cancel') {
        $db->query("UPDATE orders SET status = 'cancelled' WHERE order_id = $oid AND status = 'pending'");
        flash_set("Order #$oid cancelled.");
        redirect('orders.php');
    }
    redirect('orders.php');
}

if (is_admin()) {
    $res = $db->query('SELECT o.*, u.full_name AS staff_name FROM orders o JOIN users u ON u.user_id = o.user_id ORDER BY o.order_id DESC LIMIT 100');
} else {
    $uid = current_user_id();
    $res = $db->query("SELECT o.*, u.full_name AS staff_name FROM orders o JOIN users u ON u.user_id = o.user_id WHERE o.user_id = $uid ORDER BY o.order_id DESC LIMIT 100");
}
$orders = [];
if ($res) while ($r = $res->fetch_assoc()) $orders[] = $r;

$itemsBy = [];
if ($orders) {
    $ids = implode(',', array_map(fn($o) => (int)$o['order_id'], $orders));
    $ir = $db->query("SELECT oi.order_id, oi.quantity, oi.unit_price, oi.subtotal, p.product_name
                      FROM order_items oi JOIN products p ON p.product_id = oi.product_id
                      WHERE oi.order_id IN ($ids) ORDER BY oi.order_item_id");
    if ($ir) while ($r = $ir->fetch_assoc()) $itemsBy[(int)$r['order_id']][] = $r;
}

subnav();
flash_show();
?>
<h1><?= is_admin() ? 'All orders' : 'Your orders' ?></h1>
<?php if (!$orders): ?>
  <p>No orders yet.</p>
  <a class="btn alt" href="menu.php">See today's bakes</a>
<?php endif; ?>

<?php foreach ($orders as $o): $oid = (int)$o['order_id']; ?>
<div class="order-card">
  <div class="order-head">
    <div>
      <strong>Order #<?= $oid ?></strong> for <?= e($o['customer_name']) ?>
      <div class="muted"><?= e($o['order_date']) ?><?= is_admin() ? ' &middot; taken by ' . e($o['staff_name']) : '' ?></div>
    </div>
    <span class="badge <?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span>
  </div>

  <div class="table-wrap">
  <table class="table" style="margin-top:12px">
    <tr><th>Item</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr>
    <?php foreach ($itemsBy[$oid] ?? [] as $it): ?>
      <tr><td><?= e($it['product_name']) ?></td><td><?= (int)$it['quantity'] ?></td>
          <td><?= peso($it['unit_price']) ?></td><td><?= peso($it['subtotal']) ?></td></tr>
    <?php endforeach; ?>
  </table>
  </div>
  <div class="total-row">Total: <?= peso($o['total_amount']) ?></div>

  <?php if ($o['status'] === 'pending'): ?>
  <div class="actions">
    <form method="post" action="orders.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="pay">
      <input type="hidden" name="order_id" value="<?= $oid ?>">
      <select name="method">
        <option value="cash">Cash</option>
        <option value="gcash">GCash</option>
        <option value="card">Card</option>
      </select>
      <button class="btn small" type="submit">Record payment</button>
    </form>
    <form method="post" action="orders.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="cancel">
      <input type="hidden" name="order_id" value="<?= $oid ?>">
      <button class="btn small ghost" type="submit">Cancel order</button>
    </form>
  </div>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php require 'footer.php'; ?>
