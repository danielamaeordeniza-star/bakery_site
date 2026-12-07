<?php
require_once 'config.php';
if (!is_staff()) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {   // mark paid + completed
    $oid = (int)($_POST['order_id'] ?? 0); $m = $_POST['method'] ?? 'cash';
    if (!in_array($m, ['cash', 'gcash', 'card'], true)) $m = 'cash';
    if (($_POST['action'] ?? 'pay') === 'cancel') {
        $c = $db->prepare("UPDATE orders SET status='cancelled' WHERE order_id=? AND status='pending'");
        $c->bind_param('i', $oid); $c->execute();
        flash_set($c->affected_rows > 0 ? "Order #$oid cancelled." : 'That order cannot be cancelled.', $c->affected_rows > 0 ? 'ok' : 'err');
        header('Location: staff.php'); exit;
    }
    $db->begin_transaction();
    $p = $db->prepare("INSERT INTO payments (order_id, amount_paid, payment_method)
                       SELECT order_id, total_amount, ? FROM orders WHERE order_id=? AND status='pending'");
    $p->bind_param('si', $m, $oid);
    $good = $p->execute();
    if ($good && $p->affected_rows > 0) {
        $good = $db->query("UPDATE orders SET status='completed' WHERE order_id=$oid") !== false;
        // the database trigger lowers stock when an order completes; do it here if that trigger is missing
        if ($good && !trigger_exists($db, 'trg_orders_after_update')) {
            $good = $db->query("UPDATE products p JOIN order_items oi ON oi.product_id = p.product_id
                                SET p.stock_qty = p.stock_qty - oi.quantity WHERE oi.order_id=$oid") !== false;
        }
    }
    if ($good) { $db->commit(); flash_set("Order #$oid marked as paid."); }
    else { $db->rollback(); flash_set('Could not record the payment (check the stock levels).', 'err'); }
    header('Location: staff.php'); exit;
}
$title = 'Dashboard'; require 'header.php'; ?>
<h1>Bakery dashboard</h1>

<h2>Daily sales</h2>
<table><tr><th>Date</th><th>Orders</th><th>Total sales</th></tr>
<?php $r = $db->query("SELECT DATE(order_date) AS sales_date, COUNT(*) AS total_orders, SUM(total_amount) AS total_sales
                FROM orders WHERE status = 'completed' GROUP BY DATE(order_date) ORDER BY sales_date DESC LIMIT 14");
if ($r) while ($x = $r->fetch_assoc()) echo '<tr><td>'.e($x['sales_date']).'</td><td>'.(int)$x['total_orders'].'</td><td>'.peso($x['total_sales']).'</td></tr>'; ?>
</table>

<h2>Monthly sales</h2>
<table><tr><th>Month</th><th>Orders</th><th>Total sales</th></tr>
<?php $r = $db->query("SELECT DATE_FORMAT(order_date, '%Y-%m') AS sales_month, COUNT(*) AS total_orders, SUM(total_amount) AS total_sales
                FROM orders WHERE status = 'completed' GROUP BY DATE_FORMAT(order_date, '%Y-%m') ORDER BY sales_month DESC LIMIT 12");
if ($r) while ($x = $r->fetch_assoc()) echo '<tr><td>'.e($x['sales_month']).'</td><td>'.(int)$x['total_orders'].'</td><td>'.peso($x['total_sales']).'</td></tr>'; ?>
</table>

<h2>Orders</h2>
<table><tr><th>#</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr>
<?php $r = $db->query('SELECT * FROM orders ORDER BY order_date DESC, order_id DESC LIMIT 30');
if ($r) while ($o = $r->fetch_assoc()): ?>
<tr><td><?= (int)$o['order_id'] ?></td><td><?= e($o['customer_name']) ?></td><td><?= e($o['order_date']) ?></td>
<td><?= peso($o['total_amount']) ?></td><td><?= e($o['status']) ?></td><td>
<?php if ($o['status'] === 'pending'): ?>
<form method="post"><input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
<select name="method"><option>cash</option><option>gcash</option><option>card</option></select>
<button name="action" value="pay">Mark paid</button>
<button class="ghost" name="action" value="cancel" onclick="return confirm('Cancel this order?')">Cancel</button></form><?php endif; ?></td></tr>
<?php endwhile; ?></table>

<h2>Low stock</h2>
<table><tr><th>Item</th><th>Stock</th></tr>
<?php $r = $db->query('SELECT product_name AS n, stock_qty AS q FROM products WHERE stock_qty <= reorder_level
        UNION SELECT ingredient_name, quantity FROM ingredients WHERE quantity <= reorder_level');
if ($r) while ($x = $r->fetch_assoc()) echo '<tr><td>'.e($x['n']).'</td><td>'.e($x['q']).'</td></tr>'; ?>
</table>
<?php require 'footer.php'; ?>
