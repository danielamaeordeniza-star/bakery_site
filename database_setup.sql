-- Golden Crust Bakery: full database setup (safe to run on an EMPTY database, e.g. Railway MySQL).
-- If you already imported your own bakery_db.sql, DON'T run this; run add_customer_role.sql instead.
CREATE TABLE IF NOT EXISTS users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','staff','customer') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS categories (
  category_id INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(50) NOT NULL UNIQUE
);
CREATE TABLE IF NOT EXISTS products (
  product_id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  product_name VARCHAR(100) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  stock_qty INT NOT NULL DEFAULT 0,
  reorder_level INT NOT NULL DEFAULT 5,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (category_id) REFERENCES categories(category_id)
);
CREATE TABLE IF NOT EXISTS ingredients (
  ingredient_id INT AUTO_INCREMENT PRIMARY KEY,
  ingredient_name VARCHAR(100) NOT NULL,
  quantity DECIMAL(10,2) NOT NULL DEFAULT 0,
  reorder_level DECIMAL(10,2) NOT NULL DEFAULT 5
);
CREATE TABLE IF NOT EXISTS orders (
  order_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  customer_name VARCHAR(100) NOT NULL,
  order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  total_amount DECIMAL(10,2) NOT NULL,
  status ENUM('pending','completed','cancelled') NOT NULL DEFAULT 'pending',
  FOREIGN KEY (user_id) REFERENCES users(user_id)
);
CREATE TABLE IF NOT EXISTS order_items (
  order_item_id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(order_id),
  FOREIGN KEY (product_id) REFERENCES products(product_id)
);
CREATE TABLE IF NOT EXISTS payments (
  payment_id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  amount_paid DECIMAL(10,2) NOT NULL,
  payment_method ENUM('cash','gcash','card') NOT NULL,
  payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(order_id)
);
CREATE OR REPLACE VIEW vw_daily_sales AS
  SELECT DATE(order_date) AS sales_date, COUNT(*) AS total_orders, SUM(total_amount) AS total_sales
  FROM orders WHERE status='completed' GROUP BY DATE(order_date);
CREATE OR REPLACE VIEW vw_monthly_sales AS
  SELECT DATE_FORMAT(order_date,'%Y-%m') AS sales_month, COUNT(*) AS total_orders, SUM(total_amount) AS total_sales
  FROM orders WHERE status='completed' GROUP BY DATE_FORMAT(order_date,'%Y-%m');

-- Sample data
INSERT IGNORE INTO categories (category_name) VALUES ('Bread'),('Cakes'),('Pastries');
INSERT INTO products (category_id, product_name, price, stock_qty, reorder_level)
SELECT c.category_id, v.n, v.p, v.s, 5 FROM categories c JOIN (
  SELECT 'Bread' c,'Pandesal (6 pcs)' n,30.00 p,40 s UNION ALL SELECT 'Bread','Loaf Bread',85.00,15
  UNION ALL SELECT 'Cakes','Chocolate Cake',650.00,6 UNION ALL SELECT 'Cakes','Ube Cake',700.00,5
  UNION ALL SELECT 'Pastries','Croissant',65.00,20 UNION ALL SELECT 'Pastries','Ensaymada',55.00,18
) v ON v.c=c.category_name
WHERE NOT EXISTS (SELECT 1 FROM products);
INSERT INTO ingredients (ingredient_name, quantity, reorder_level)
SELECT * FROM (SELECT 'Flour (kg)' a, 50 b, 10 c UNION ALL SELECT 'Sugar (kg)',30,8 UNION ALL SELECT 'Butter (kg)',4,5) t
WHERE NOT EXISTS (SELECT 1 FROM ingredients);
-- Demo logins (change these!): admin / admin123   staff / staff123
INSERT IGNORE INTO users (full_name, username, password, role) VALUES
 ('Bakery Admin','admin','240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9','admin'),
 ('Bakery Staff','staff','10176e7b7b24d317acfcf8d2064cfd2f24e154f7b5a96603077d5ef813d6a6b6','staff');
