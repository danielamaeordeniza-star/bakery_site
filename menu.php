<?php
require_once 'config.php';

$cat = (int)($_GET['cat'] ?? 0);
$q   = trim((string)($_GET['q'] ?? ''));
$qs  = http_build_query(array_filter(['cat' => $cat ?: null, 'q' => $q !== '' ? $q : null]));
$back = 'menu.php' . ($qs ? '?' . $qs : '');

// ---- add to basket ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid = (int)($_POST['product_id'] ?? 0);
    $qty = max(1, (int)($_POST['qty'] ?? 1));

    $st = $db->prepare('SELECT product_name, stock_qty FROM products WHERE product_id = ? AND is_active = 1');
    $st->bind_param('i', $pid);
    $st->execute();
    $p = $st->get_result()->fetch_assoc();

    if (!$p) {
        flash_set('That item is not available.', 'err');
    } else {
        $have = (int)($_SESSION['cart'][$pid] ?? 0);
        $room = (int)$p['stock_qty'] - $have;
        if ($room <= 0) {
            flash_set('Sorry, there is no more ' . $p['product_name'] . ' available today.', 'err');
        } else {
            $add = min($qty, $room);
            $_SESSION['cart'][$pid] = $have + $add;
            $msg = 'Added ' . $add . ' × ' . $p['product_name'] . ' to your basket 🧺';
            if ($add < $qty) $msg .= ' (only ' . $add . ' more were available)';
            flash_set($msg);
        }
    }
    header('Location: ' . $back); exit;
}

// ---- load products ----
$sql = 'SELECT p.product_id, p.product_name, p.price, p.stock_qty, p.reorder_level, c.category_id, c.category_name
        FROM products p JOIN categories c ON c.category_id = p.category_id
        WHERE p.is_active = 1';
$types = ''; $params = [];
if ($cat)       { $sql .= ' AND p.category_id = ?';     $types .= 'i'; $params[] = $cat; }
if ($q !== '')  { $sql .= ' AND p.product_name LIKE ?'; $types .= 's'; $params[] = '%' . addcslashes($q, '%_\\') . '%'; }
$sql .= ' ORDER BY c.category_name, p.product_name';
$st = $db->prepare($sql);
if ($params) $st->bind_param($types, ...$params);
$st->execute();
$products = $st->get_result();

$cats = $db->query('SELECT category_id, category_name FROM categories ORDER BY category_name');
$cartCount = array_sum(array_map('intval', $_SESSION['cart'] ?? []));

$title = 'Our Bakes'; require 'header.php'; ?>
<h1>Our Bakes</h1>

<form method="get" class="search">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search the menu">
  <?php if ($cat): ?><input type="hidden" name="cat" value="<?= $cat ?>"><?php endif; ?>
  <button>Search</button>
  <?php if ($q !== '' || $cat): ?><a class="btn ghost small" href="menu.php">Clear</a><?php endif; ?>
</form>

<div class="chips">
  <a href="menu.php<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>" class="<?= $cat ? '' : 'on' ?>">All</a>
  <?php if ($cats) while ($c = $cats->fetch_assoc()): ?>
    <a href="menu.php?<?= e(http_build_query(array_filter(['cat' => $c['category_id'], 'q' => $q !== '' ? $q : null]))) ?>"
       class="<?= $cat === (int)$c['category_id'] ? 'on' : '' ?>"><?= category_emoji($c['category_name']) ?> <?= e($c['category_name']) ?></a>
  <?php endwhile; ?>
</div>

<?php if ($cartCount): ?>
  <p><a class="btn alt" href="cart.php">View basket (<?= $cartCount ?>)</a></p>
<?php endif; ?>

<?php
$cur = null; $shown = 0;
while ($p = $products->fetch_assoc()):
    $shown++;
    $stock = (int)$p['stock_qty'];
    $inCart = (int)($_SESSION['cart'][(int)$p['product_id']] ?? 0);
    $room = $stock - $inCart;
    if ($cur !== $p['category_name']) {
        if ($cur !== null) echo '</div>';
        $cur = $p['category_name'];
        if (!$cat) echo '<h2 class="cat">' . category_emoji($cur) . ' ' . e($cur) . '</h2>';
        echo '<div class="grid">';
    } ?>
  <div class="card">
    <div class="ico"><?= category_emoji($p['category_name']) ?></div>
    <h3><?= e($p['product_name']) ?></h3>
    <div class="price"><?= peso($p['price']) ?></div>
    <?php if ($stock <= 0): ?>
      <p class="stock-low">Sold out</p>
    <?php elseif ($stock <= (int)$p['reorder_level']): ?>
      <p class="stock-low">Only <?= $stock ?> left today</p>
    <?php else: ?>
      <p class="muted"><?= $stock ?> available today</p>
    <?php endif; ?>
    <?php if ($inCart): ?><p class="muted">In your basket: <?= $inCart ?></p><?php endif; ?>

    <?php if ($room > 0): ?>
    <form method="post" action="menu.php<?= $qs ? '?' . e($qs) : '' ?>">
      <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
      <input type="number" name="qty" value="1" min="1" max="<?= $room ?>">
      <button>Add to basket</button>
    </form>
    <?php elseif ($stock > 0): ?>
      <p class="muted">All available stock is in your basket.</p>
    <?php endif; ?>
  </div>
<?php endwhile;
if ($cur !== null) echo '</div>';
if (!$shown) echo '<p>No items found. <a href="menu.php">See the full menu</a>.</p>';
require 'footer.php'; ?>
