<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
$title = 'Home';
require 'header.php';

$feat = $db->query("SELECT p.product_name, p.price, c.category_name
                    FROM products p JOIN categories c USING(category_id)
                    WHERE p.is_active=1 AND p.stock_qty>0
                    ORDER BY RAND() LIMIT 3");
?>
<section class="hero">
  <div>
    <h1>Warm bread. Sweet cakes. No waiting in line.</h1>
    <p>Pick your favourites from our online counter, place your order, and collect it fresh from the oven.</p>
    <a class="btn alt" href="menu.php">See today's bakes</a>
    <?php if (!is_logged_in()): ?><a class="btn" href="signup.php">Join us</a><?php endif; ?>
  </div>
  <div class="big" aria-hidden="true">🥐</div>
</section>

<?php if ($feat && $feat->num_rows): ?>
<h2>Fresh today</h2>
<div class="grid">
<?php while ($p = $feat->fetch_assoc()): ?>
  <article class="card"><div class="ico" aria-hidden="true"><?= category_emoji($p['category_name']) ?></div>
    <h3><?= e($p['product_name']) ?></h3><div class="price"><?= peso($p['price']) ?></div>
    <p class="muted"><?= e($p['category_name']) ?></p></article>
<?php endwhile; ?>
</div>
<?php endif; ?>

<h2>How it works</h2>
<div class="grid">
  <article class="card"><div class="ico" aria-hidden="true">🍞</div><h3>Choose</h3><p>Browse breads, cakes, and pastries by category.</p></article>
  <article class="card"><div class="ico" aria-hidden="true">🧺</div><h3>Basket</h3><p>Fill your basket and place your order in a few clicks.</p></article>
  <article class="card"><div class="ico" aria-hidden="true">🎂</div><h3>Collect</h3><p>Staff prepare your order and record your payment at pickup.</p></article>
</div>
<h2>About the system</h2>
<p>This Bakery Management System helps owners and staff manage products, stock, customer orders, payments, and daily sales, replacing manual record-keeping with one organized database. Built with PHP and MySQL.</p>
<?php require 'footer.php'; ?>
