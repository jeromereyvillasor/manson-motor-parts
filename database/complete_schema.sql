-- ============================================
-- Manson Chua Motor Parts - Complete Database Schema
-- For Hostinger Deployment
-- ============================================

CREATE DATABASE IF NOT EXISTS `manson_chua_motor_parts` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `manson_chua_motor_parts`;

-- ============================================
-- 1. USERS TABLE (Admin, Manager, Worker)
-- ============================================
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(120) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('admin','manager','worker') NOT NULL DEFAULT 'worker',
    `phone` VARCHAR(30) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `reset_token` VARCHAR(120) NULL,
    `reset_token_expiry` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_email` (`email`),
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 2. CUSTOMERS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `customers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `first_name` VARCHAR(60) NOT NULL,
    `last_name` VARCHAR(60) NOT NULL,
    `email` VARCHAR(120) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(30) NULL,
    `street` VARCHAR(255) NULL,
    `city` VARCHAR(60) NULL,
    `province` VARCHAR(60) NULL,
    `zipcode` VARCHAR(20) NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `reset_token` VARCHAR(120) NULL,
    `reset_token_expires` DATETIME NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_customers_email` (`email`),
    INDEX `idx_customers_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 3. CATEGORIES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_categories_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 4. PRODUCTS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_id` INT NULL,
    `sku` VARCHAR(80) NOT NULL UNIQUE,
    `name` VARCHAR(180) NOT NULL,
    `description` TEXT NULL,
    `brand` VARCHAR(120) NULL,
    `condition_type` ENUM('new','used','refurbished') NOT NULL DEFAULT 'new',
    `cost` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `price` DECIMAL(12,2) NOT NULL,
    `stock_qty` INT NOT NULL DEFAULT 0,
    `stock` INT NOT NULL DEFAULT 0,
    `reorder_level` INT NOT NULL DEFAULT 10,
    `category` VARCHAR(100) NULL,
    `image_path` VARCHAR(255) NULL,
    `image_url` VARCHAR(255) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_products_category` (`category`),
    INDEX `idx_products_active` (`is_active`),
    INDEX `idx_products_stock` (`stock`),
    INDEX `idx_products_price` (`price`),
    INDEX `idx_products_sku` (`sku`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 5. RESERVATIONS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `reservations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `reservation_code` VARCHAR(50) NOT NULL UNIQUE,
    `customer_id` INT NOT NULL,
    `status` ENUM('pending','approved','rejected','claimed','expired','cancelled') DEFAULT 'pending',
    `pickup_date` DATE NULL,
    `expires_at` DATETIME NULL,
    `total_amount` DECIMAL(12,2) DEFAULT 0,
    `notes` TEXT NULL,
    `admin_notes` TEXT NULL,
    `approved_by` INT NULL,
    `approved_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_reservations_customer` (`customer_id`),
    INDEX `idx_reservations_status` (`status`),
    INDEX `idx_reservations_created` (`created_at`),
    INDEX `idx_reservations_code` (`reservation_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 6. RESERVATION ITEMS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `reservation_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `reservation_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `quantity` INT NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(10,2) NOT NULL,
    `subtotal` DECIMAL(10,2) NOT NULL,
    INDEX `idx_reservation_items_reservation` (`reservation_id`),
    INDEX `idx_reservation_items_product` (`product_id`),
    CONSTRAINT `fk_res_items_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_res_items_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 7. POS TRANSACTIONS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `pos_transactions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `transaction_code` VARCHAR(50) NOT NULL UNIQUE,
    `customer_id` INT NULL,
    `customer_name` VARCHAR(120) DEFAULT 'Walk-in Customer',
    `total_amount` DECIMAL(12,2) DEFAULT 0,
    `payment_method` ENUM('cash','gcash','card','paymaya') DEFAULT 'cash',
    `status` ENUM('completed','pending','cancelled') DEFAULT 'completed',
    `created_by` INT NULL,
    `transaction_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_pos_customer` (`customer_id`),
    INDEX `idx_pos_date` (`transaction_date`),
    INDEX `idx_pos_creator` (`created_by`),
    INDEX `idx_pos_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 8. POS TRANSACTION ITEMS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `pos_transaction_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `transaction_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `product_name` VARCHAR(255) NULL,
    `quantity` INT DEFAULT 1,
    `unit_price` DECIMAL(10,2) DEFAULT 0,
    `total_price` DECIMAL(10,2) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_pos_items_transaction` (`transaction_id`),
    INDEX `idx_pos_items_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 9. CARTS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `carts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `quantity` INT DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_cart_item` (`customer_id`, `product_id`),
    INDEX `idx_carts_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 10. SALES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `sales` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sale_code` VARCHAR(50) NOT NULL UNIQUE,
    `cashier_id` INT NOT NULL,
    `customer_id` INT NULL,
    `reservation_id` INT NULL,
    `customer_name` VARCHAR(120) DEFAULT 'Walk-in Customer',
    `sale_channel` ENUM('pos','online') DEFAULT 'pos',
    `payment_method` VARCHAR(30) DEFAULT 'cash',
    `gross_amount` DECIMAL(12,2) DEFAULT 0,
    `discount_amount` DECIMAL(12,2) DEFAULT 0,
    `net_amount` DECIMAL(12,2) DEFAULT 0,
    `amount_paid` DECIMAL(12,2) DEFAULT 0,
    `change_due` DECIMAL(12,2) DEFAULT 0,
    `notes` TEXT NULL,
    `sale_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_sales_code` (`sale_code`),
    INDEX `idx_sales_cashier` (`cashier_id`),
    INDEX `idx_sales_date` (`sale_date`),
    CONSTRAINT `fk_sales_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_sales_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 11. SALE ITEMS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `sale_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sale_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `quantity` INT NOT NULL,
    `unit_cost` DECIMAL(10,2) DEFAULT 0,
    `unit_price` DECIMAL(10,2) NOT NULL,
    `subtotal` DECIMAL(10,2) NOT NULL,
    INDEX `idx_sale_items_sale` (`sale_id`),
    INDEX `idx_sale_items_product` (`product_id`),
    CONSTRAINT `fk_sale_items_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sale_items_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 12. INVOICES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `invoices` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sale_id` INT NOT NULL,
    `invoice_no` VARCHAR(50) NOT NULL UNIQUE,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_invoices_sale` (`sale_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 13. INVENTORY LOGS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `inventory_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT NOT NULL,
    `action_type` VARCHAR(50) NOT NULL,
    `quantity_change` INT NOT NULL,
    `previous_qty` INT NOT NULL,
    `new_qty` INT NOT NULL,
    `reference_type` VARCHAR(50) NULL,
    `reference_id` INT NULL,
    `notes` TEXT NULL,
    `created_by` INT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_inventory_product` (`product_id`),
    INDEX `idx_inventory_reference` (`reference_id`),
    INDEX `idx_inventory_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 14. ACTIVITY LOGS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(50) NULL,
    `entity_id` INT NULL,
    `description` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_activity_user` (`user_id`),
    INDEX `idx_activity_action` (`action`),
    INDEX `idx_activity_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 15. SECURITY LOGS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `security_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `event_type` VARCHAR(100) NOT NULL,
    `user_id` INT NULL,
    `email` VARCHAR(120) NULL,
    `ip_address` VARCHAR(45) NULL,
    `severity` ENUM('low','medium','high','critical') DEFAULT 'low',
    `message` TEXT NULL,
    `details` JSON NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_security_event` (`event_type`),
    INDEX `idx_security_user` (`user_id`),
    INDEX `idx_security_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 16. LOGIN ATTEMPTS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `login_attempts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(120) NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `user_type` VARCHAR(30) NULL,
    `success` TINYINT(1) DEFAULT 0,
    `failure_reason` VARCHAR(100) NULL,
    `attempted_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_login_ip` (`ip_address`),
    INDEX `idx_login_time` (`attempted_at`),
    INDEX `idx_login_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 17. NOTIFICATIONS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `type` VARCHAR(50) NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_notifications_user` (`user_id`),
    INDEX `idx_notifications_read` (`is_read`),
    INDEX `idx_notifications_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 18. SETTINGS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(100) NOT NULL UNIQUE,
    `setting_value` TEXT NULL,
    `setting_type` VARCHAR(50) DEFAULT 'string',
    `description` TEXT NULL,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- 19. SYSTEM ERROR LOGS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `system_error_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `error_type` VARCHAR(100) NOT NULL,
    `error_message` TEXT NOT NULL,
    `file` VARCHAR(255) NULL,
    `line` INT NULL,
    `stack_trace` TEXT NULL,
    `user_id` INT NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_error_type` (`error_type`),
    INDEX `idx_error_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- DEFAULT DATA
-- ============================================

-- Default Admin Users (Password: admin123)
INSERT IGNORE INTO `users` (`name`, `email`, `password_hash`, `role`, `is_active`) VALUES
('Administrator', 'admin@mansonchua.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
('Manager', 'manager@mansonchua.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager', 1),
('Worker', 'worker@mansonchua.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'worker', 1);

-- Default Categories
INSERT IGNORE INTO `categories` (`name`, `description`) VALUES
('Engines', 'Engine and performance parts'),
('Brakes', 'Brake system components'),
('Tires', 'Tires and wheel essentials'),
('Electrical', 'Electrical and wiring parts'),
('Accessories', 'General accessories'),
('Oils & Lubricants', 'Motor oils and lubricants'),
('Body Parts', 'Motorcycle body parts'),
('Suspension', 'Suspension and shock absorbers');

-- Default Settings
INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`, `setting_type`, `description`) VALUES
('app_name', 'Manson Chua Motor Parts', 'string', 'Application name'),
('app_timezone', 'Asia/Manila', 'string', 'Application timezone'),
('maintenance_mode', 'false', 'boolean', 'Maintenance mode status'),
('max_login_attempts', '5', 'integer', 'Maximum failed login attempts'),
('lockout_duration', '900', 'integer', 'Account lockout duration in seconds');

-- ============================================
-- VIEWS FOR REPORTS
-- ============================================

CREATE OR REPLACE VIEW `vw_inventory_overview` AS
SELECT 
    p.id,
    p.sku,
    p.name,
    p.category,
    p.price,
    p.stock_qty as stock,
    p.reorder_level,
    CASE 
        WHEN p.stock_qty <= p.reorder_level THEN 'LOW_STOCK'
        WHEN p.stock_qty = 0 THEN 'OUT_OF_STOCK'
        ELSE 'OK'
    END as stock_status,
    p.is_active
FROM products p
WHERE p.is_active = 1;

CREATE OR REPLACE VIEW `vw_sales_daily_summary` AS
SELECT 
    DATE(sale_date) as sale_day,
    COUNT(*) as total_transactions,
    COALESCE(SUM(net_amount),0) as total_revenue,
    COALESCE(SUM(discount_amount),0) as total_discounts,
    COALESCE(AVG(net_amount),0) as average_sale
FROM sales
GROUP BY DATE(sale_date)
ORDER BY sale_day DESC;

-- View #3: Top selling products (criteria #17, #18)
CREATE OR REPLACE VIEW `vw_top_selling_products` AS
SELECT
    p.id,
    p.name,
    p.category,
    p.brand,
    p.price,
    COALESCE(SUM(si.quantity), 0) AS total_qty_sold,
    COALESCE(SUM(si.subtotal), 0) AS total_revenue
FROM products p
LEFT JOIN sale_items si ON si.product_id = p.id
WHERE p.is_active = 1
GROUP BY p.id, p.name, p.category, p.brand, p.price
ORDER BY total_qty_sold DESC;

-- View #4: Reservation summary with customer name (criteria #17, #18)
CREATE OR REPLACE VIEW `vw_reservation_summary` AS
SELECT
    r.id,
    r.status,
    r.total_amount,
    r.pickup_date,
    r.created_at,
    COALESCE(r.customer_name, CONCAT(c.first_name,' ',c.last_name)) AS customer_name
FROM reservations r
LEFT JOIN customers c ON c.id = r.customer_id;

-- ============================================
-- STORED PROCEDURES (criteria #19)
-- ============================================
DROP PROCEDURE IF EXISTS `sp_top_selling_products`;
CREATE PROCEDURE `sp_top_selling_products`(IN p_limit INT)
BEGIN
    SELECT p.id,
           p.name,
           p.category,
           COALESCE(SUM(si.quantity), 0) AS total_qty,
           COALESCE(SUM(si.subtotal), 0) AS total_revenue
    FROM sale_items si
    JOIN products p ON p.id = si.product_id
    GROUP BY p.id, p.name, p.category
    ORDER BY total_qty DESC
    LIMIT p_limit;
END;

DROP PROCEDURE IF EXISTS `sp_sales_summary`;
CREATE PROCEDURE `sp_sales_summary`(IN p_start DATE, IN p_end DATE)
BEGIN
    SELECT
        COUNT(*) AS total_transactions,
        COALESCE(SUM(net_amount), 0) AS total_revenue,
        COALESCE(SUM(discount_amount), 0) AS total_discounts,
        COALESCE(AVG(net_amount), 0) AS avg_transaction
    FROM sales
    WHERE DATE(sale_date) BETWEEN p_start AND p_end;
END;

DROP PROCEDURE IF EXISTS `sp_low_stock_products`;
CREATE PROCEDURE `sp_low_stock_products`(IN p_threshold INT)
BEGIN
    SELECT id, name, category, brand, stock, price
    FROM products
    WHERE stock <= p_threshold AND is_active = 1
    ORDER BY stock ASC;
END;

-- ============================================
-- TRIGGERS (criteria #8, #19)
-- ============================================

-- Trigger: auto-set archived_at on soft-delete
DROP TRIGGER IF EXISTS `trg_products_before_soft_delete`;
CREATE TRIGGER `trg_products_before_soft_delete`
BEFORE UPDATE ON `products`
FOR EACH ROW
BEGIN
    IF OLD.is_active = 1 AND NEW.is_active = 0 AND NEW.archived_at IS NULL THEN
        SET NEW.archived_at = NOW();
    END IF;
    IF NEW.is_active = 1 THEN
        SET NEW.archived_at = NULL;
    END IF;
END;

-- Trigger: deduct stock after sale item inserted
DROP TRIGGER IF EXISTS `trg_after_sale_item_insert`;
CREATE TRIGGER `trg_after_sale_item_insert`
AFTER INSERT ON `sale_items`
FOR EACH ROW
BEGIN
    UPDATE products
    SET stock = GREATEST(0, stock - NEW.quantity)
    WHERE id = NEW.product_id;
END;
