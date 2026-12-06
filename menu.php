<?php
$title = 'Menu';
require 'init.php';

$cat  = (int)($_GET['cat'] ?? 0);
$back = 'menu.php' . ($cat ? '?cat=' . $cat : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!is_logged_in()) {
        flash_set('Please log in to add items to your basket.', 'err');
        redirect('login.php?next=menu.php');
    }
    $pid = (int)($_POST['product_id'] ?? 0);
    $st = $db->prepare('SELECT product_name, stock_qty FROM products WHERE product_id = ? AND is_active = 1');
    $st->bind_param('i', $pid);
    $st->execute();
    $p = $st->get_result()->fetch_assoc();
    if (!$p) { flash_set('That item is not available.', 'err'); redirect($back); }

    $have = (int)($_SESSION['cart'][$pid] ?? 0);
    if ($have + 1 > (int)$p['stock_qty']) {
        flash_set('Sorry, no more ' . $p['product_name'] . ' in stock.', 'err');
        redirect($back);
    }
    $_SESSION['cart'][$pid] = $have + 1;
    flash_set('Added ' . $p['product_name'] . ' to your basket.');
    redirect($back);
}

subnav();
flash_show();

$cats = $db->query('SELECT category_id, category_name FROM categories ORDER BY category_id');
$sql = 'SELECT p.product_id, p.product_name, p.price, p.stock_qty, p.reorder_level, c.category_name
        FROM products p JOIN categories c ON c.category_id = p.category_id
        WHERE p.is_active = 1' . ($cat ? ' AND p.category_id = ' . $cat : '') . '
        ORDER BY c.category_id, p.product_name';
$products = $db->query($sql);
?>
<h1>Today's bakes</h1>
<div class="chips">
  <a href="menu.php" class="<?= $cat ? '' : 'on' ?>">All</a>
  <?php if ($cats) while ($c = $cats->fetch_assoc()): ?>
    <a href="menu.php?cat=<?= (int)$c['category_id'] ?>" class="<?= $cat === (int)$c['category_id'] ? 'on' : '' ?>"><?= e($c['category_name']) ?></a>
  <?php endwhile; ?>
</div>

<?php if ($products && $products->num_rows): ?>
<div class="grid">
<?php while ($p = $products->fetch_assoc()): $stock = (int)$p['stock_qty']; ?>
  <article class="card">
    <div class="ico" aria-hidden="true"><?= category_emoji($p['category_name']) ?></div>
    <h3><?= e($p['product_name']) ?></h3>
    <div class="price"><?= peso($p['price']) ?></div>
    <p class="muted"><?= e($p['category_name']) ?></p>
    <?php if ($stock <= 0): ?>
      <p class="stock-low">Sold out</p>
    <?php elseif ($stock <= (int)$p['reorder_level']): ?>
      <p class="stock-low">Only <?= $stock ?> left</p>
    <?php endif; ?>
    <form method="post" action="menu.php<?= $cat ? '?cat=' . $cat : '' ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
      <button class="btn small" type="submit" <?= $stock <= 0 ? 'disabled' : '' ?>>Add to basket</button>
    </form>
  </article>
<?php endwhile; ?>
</div>
<?php else: ?>
  <p>No items found.</p>
<?php endif; ?>
<?php require 'footer.php'; ?>
