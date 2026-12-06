-- Golden Crust Bakery: Part 1 (tables, data, view) for Railway MySQL
-- Run this FIRST, against the "railway" database.

SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW  IF EXISTS vw_monthly_sales;
DROP VIEW  IF EXISTS daily_sales;
DROP VIEW  IF EXISTS monthly_sales;
DROP TABLE IF EXISTS vw_monthly_sales;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS ingredients;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE categories (
  category_id int(11) NOT NULL AUTO_INCREMENT,
  category_name varchar(80) NOT NULL,
  description varchar(255) DEFAULT NULL,
  PRIMARY KEY (category_id),
  UNIQUE KEY category_name (category_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE ingredients (
  ingredient_id int(11) NOT NULL AUTO_INCREMENT,
  ingredient_name varchar(100) NOT NULL,
  unit varchar(20) NOT NULL,
  quantity decimal(10,2) NOT NULL DEFAULT 0.00,
  reorder_level decimal(10,2) NOT NULL DEFAULT 5.00,
  updated_at timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (ingredient_id),
  UNIQUE KEY ingredient_name (ingredient_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE users (
  user_id int(11) NOT NULL AUTO_INCREMENT,
  full_name varchar(100) NOT NULL,
  username varchar(50) NOT NULL,
  password varchar(255) NOT NULL,
  role enum('admin','staff') NOT NULL DEFAULT 'staff',
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (user_id),
  UNIQUE KEY username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE products (
  product_id int(11) NOT NULL AUTO_INCREMENT,
  category_id int(11) NOT NULL,
  product_name varchar(100) NOT NULL,
  price decimal(10,2) NOT NULL CHECK (price >= 0),
  stock_qty int(11) NOT NULL DEFAULT 0 CHECK (stock_qty >= 0),
  reorder_level int(11) NOT NULL DEFAULT 5,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (product_id),
  KEY category_id (category_id),
  CONSTRAINT products_ibfk_1 FOREIGN KEY (category_id) REFERENCES categories (category_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE orders (
  order_id int(11) NOT NULL AUTO_INCREMENT,
  user_id int(11) NOT NULL,
  customer_name varchar(100) NOT NULL,
  order_date datetime NOT NULL DEFAULT current_timestamp(),
  status enum('pending','completed','cancelled') NOT NULL DEFAULT 'pending',
  total_amount decimal(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (order_id),
  KEY user_id (user_id),
  CONSTRAINT orders_ibfk_1 FOREIGN KEY (user_id) REFERENCES users (user_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE order_items (
  order_item_id int(11) NOT NULL AUTO_INCREMENT,
  order_id int(11) NOT NULL,
  product_id int(11) NOT NULL,
  quantity int(11) NOT NULL CHECK (quantity > 0),
  unit_price decimal(10,2) NOT NULL,
  subtotal decimal(10,2) GENERATED ALWAYS AS (quantity * unit_price) STORED,
  PRIMARY KEY (order_item_id),
  KEY order_id (order_id),
  KEY product_id (product_id),
  CONSTRAINT order_items_ibfk_1 FOREIGN KEY (order_id) REFERENCES orders (order_id) ON DELETE CASCADE,
  CONSTRAINT order_items_ibfk_2 FOREIGN KEY (product_id) REFERENCES products (product_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE payments (
  payment_id int(11) NOT NULL AUTO_INCREMENT,
  order_id int(11) NOT NULL,
  amount_paid decimal(10,2) NOT NULL,
  payment_method enum('cash','gcash','card') NOT NULL DEFAULT 'cash',
  payment_date datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (payment_id),
  KEY order_id (order_id),
  CONSTRAINT payments_ibfk_1 FOREIGN KEY (order_id) REFERENCES orders (order_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO categories (category_id, category_name, description) VALUES
(1, 'Bread', 'Loaves, rolls and buns'),
(2, 'Cakes', 'Whole cakes and slices'),
(3, 'Pastries', 'Croissants, danishes and pies');

INSERT INTO ingredients (ingredient_id, ingredient_name, unit, quantity, reorder_level, updated_at) VALUES
(1, 'All-purpose flour', 'kg', 40.00, 10.00, '2026-12-04 16:24:03'),
(2, 'Sugar', 'kg', 25.00, 8.00, '2026-12-04 16:24:03'),
(3, 'Butter', 'kg', 12.00, 4.00, '2026-12-04 16:24:03'),
(4, 'Eggs', 'pcs', 120.00, 30.00, '2026-12-04 16:24:03'),
(5, 'Yeast', 'kg', 3.00, 1.00, '2026-12-04 16:24:03');

INSERT INTO users (user_id, full_name, username, password, role, created_at) VALUES
(1, 'Bakery Admin', 'admin', '240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9', 'admin', '2026-12-04 16:24:03'),
(2, 'Staff One', 'staff1', '10176e7b7b24d317acfcf8d2064cfd2f24e154f7b5a96603077d5ef813d6a6b6', 'staff', '2026-12-04 16:24:03');

INSERT INTO products (product_id, category_id, product_name, price, stock_qty, reorder_level, is_active, created_at) VALUES
(1, 1, 'Pandesal (pack of 10)', 30.00, 50, 10, 1, '2026-12-04 16:24:03'),
(2, 1, 'Ensaymada', 35.00, 30, 10, 1, '2026-12-04 16:24:03'),
(3, 2, 'Chocolate Cake (whole)', 650.00, 5, 2, 1, '2026-12-04 16:24:03'),
(4, 2, 'Mocha Cake Slice', 90.00, 20, 5, 1, '2026-12-04 16:24:03'),
(5, 3, 'Butter Croissant', 55.00, 25, 8, 1, '2026-12-04 16:24:03');

INSERT INTO orders (order_id, user_id, customer_name, order_date, status, total_amount) VALUES
(1, 2, 'Maria Santos', '2026-12-05 00:24:03', 'completed', 205.00),
(2, 2, 'Juan Dela Cruz', '2026-12-05 00:24:03', 'pending', 650.00);

INSERT INTO order_items (order_item_id, order_id, product_id, quantity, unit_price) VALUES
(1, 1, 1, 2, 30.00),
(2, 1, 5, 1, 55.00),
(3, 1, 4, 1, 90.00),
(4, 2, 3, 1, 650.00);

INSERT INTO payments (payment_id, order_id, amount_paid, payment_method, payment_date) VALUES
(1, 1, 205.00, 'cash', '2026-12-05 00:24:03');

-- The original dump exported this as an empty table; recreated here as a real view
CREATE VIEW vw_monthly_sales AS
SELECT DATE_FORMAT(order_date, '%Y-%m') AS sales_month,
       COUNT(*) AS total_orders,
       SUM(total_amount) AS total_sales
FROM orders
WHERE status = 'completed'
GROUP BY DATE_FORMAT(order_date, '%Y-%m');
