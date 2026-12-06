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
