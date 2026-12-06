-- Golden Crust Bakery: Part 2 (procedures, functions, triggers)
-- Run this SECOND, after Part 1. Needs a client that understands DELIMITER
-- (HeidiSQL, DBeaver, MySQL Workbench or the mysql command line).

DROP PROCEDURE IF EXISTS sp_add_order_item;
DROP PROCEDURE IF EXISTS sp_record_payment;
DROP FUNCTION  IF EXISTS fn_is_low_stock;
DROP FUNCTION  IF EXISTS fn_order_total;
DROP TRIGGER   IF EXISTS trg_orders_after_update;
DROP TRIGGER   IF EXISTS trg_order_items_after_insert;
DROP TRIGGER   IF EXISTS trg_products_before_update;

DELIMITER $$

CREATE PROCEDURE sp_add_order_item (IN p_order_id INT, IN p_product_id INT, IN p_quantity INT)
BEGIN
  DECLARE v_price  DECIMAL(10,2);
  DECLARE v_stock  INT;
  DECLARE v_status VARCHAR(20);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT status INTO v_status FROM orders WHERE order_id = p_order_id;
  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order not found';
  ELSEIF v_status <> 'pending' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Items can only be added to pending orders';
  END IF;

  SELECT price, stock_qty INTO v_price, v_stock
  FROM products
  WHERE product_id = p_product_id AND is_active = 1;

  IF v_price IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product not found or inactive';
  ELSEIF v_stock < p_quantity THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Not enough stock for this quantity';
  END IF;

  INSERT INTO order_items (order_id, product_id, quantity, unit_price)
  VALUES (p_order_id, p_product_id, p_quantity, v_price);

  COMMIT;
END$$

CREATE PROCEDURE sp_record_payment (IN p_order_id INT, IN p_amount DECIMAL(10,2), IN p_method VARCHAR(10))
BEGIN
  DECLARE v_status VARCHAR(20);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT status INTO v_status FROM orders WHERE order_id = p_order_id;
  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order not found';
  ELSEIF v_status = 'cancelled' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot pay a cancelled order';
  END IF;

  INSERT INTO payments (order_id, amount_paid, payment_method)
  VALUES (p_order_id, p_amount, p_method);

  UPDATE orders SET status = 'completed' WHERE order_id = p_order_id;

  COMMIT;
END$$

CREATE FUNCTION fn_is_low_stock (p_product_id INT) RETURNS TINYINT(1) READS SQL DATA
BEGIN
  DECLARE v_low TINYINT(1) DEFAULT 0;
  SELECT (stock_qty <= reorder_level) INTO v_low
  FROM products
  WHERE product_id = p_product_id;
  RETURN COALESCE(v_low, 0);
END$$

CREATE FUNCTION fn_order_total (p_order_id INT) RETURNS DECIMAL(10,2) READS SQL DATA
BEGIN
  DECLARE v_total DECIMAL(10,2);
  SELECT COALESCE(SUM(subtotal), 0) INTO v_total
  FROM order_items
  WHERE order_id = p_order_id;
  RETURN v_total;
END$$

CREATE TRIGGER trg_orders_after_update AFTER UPDATE ON orders FOR EACH ROW
BEGIN
  IF NEW.status = 'completed' AND OLD.status <> 'completed' THEN
    UPDATE products p
    JOIN order_items oi ON oi.product_id = p.product_id
    SET p.stock_qty = p.stock_qty - oi.quantity
    WHERE oi.order_id = NEW.order_id;
  END IF;
END$$

CREATE TRIGGER trg_order_items_after_insert AFTER INSERT ON order_items FOR EACH ROW
BEGIN
  UPDATE orders
  SET total_amount = total_amount + NEW.subtotal
  WHERE order_id = NEW.order_id;
END$$

CREATE TRIGGER trg_products_before_update BEFORE UPDATE ON products FOR EACH ROW
BEGIN
  IF NEW.stock_qty < 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Insufficient stock: stock_qty cannot be negative';
  END IF;
END$$

DELIMITER ;
