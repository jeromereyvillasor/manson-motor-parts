<?php
// Database setup script - Full rebuild
// Motor Parts Reservation, POS, Inventory & Sales Management System

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'manson_chua_motor_parts';

// Create connection
$conn = new mysqli($dbHost, $dbUser, $dbPass);
if ($conn->connect_error) { die('Connection failed: ' . $conn->connect_error); }

$conn->query("CREATE DATABASE IF NOT EXISTS $dbName");
$conn->select_db($dbName);
$conn->set_charset('utf8mb4');
echo "Database ready.<br>";

// ==========================================
// TABLE CREATION
// ==========================================

// Helper to run SQL and report
function runSQL($conn, $sql, $label) {
    if ($conn->query($sql) === TRUE) {
        echo "$label: OK<br>";
    } else {
        echo "$label: " . $conn->error . "<br>";
    }
}

// customers
runSQL($conn, "CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    street VARCHAR(255),
    city VARCHAR(100),
    province VARCHAR(100),
    zipcode VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)", "customers table");

// users (admin, manager, worker)
runSQL($conn, "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','manager','worker') NOT NULL DEFAULT 'worker',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)", "users table");

// products
runSQL($conn, "CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT DEFAULT 0,
    category VARCHAR(100),
    brand VARCHAR(100) DEFAULT 'Generic',
    condition_type ENUM('new','used','refurbished') DEFAULT 'new',
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)", "products table");

// Add brand/condition columns if upgrading existing DB (safe for MySQL 5.x)
function addColumnIfNotExists($conn, $table, $col, $def) {
    $r = $conn->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$table' AND COLUMN_NAME='$col'");
    if ($r->fetch_row()[0] == 0) { $conn->query("ALTER TABLE $table ADD COLUMN $col $def"); echo "Added column $col to $table<br>"; }
}
addColumnIfNotExists($conn,'products','brand',"VARCHAR(100) DEFAULT 'Generic'");
addColumnIfNotExists($conn,'products','condition_type',"ENUM('new','used','refurbished') DEFAULT 'new'");
addColumnIfNotExists($conn,'products','is_active','TINYINT(1) NOT NULL DEFAULT 1');
addColumnIfNotExists($conn,'products','deleted_at','DATETIME NULL');
addColumnIfNotExists($conn,'products','archived_at','DATETIME NULL');
addColumnIfNotExists($conn,'products','description','TEXT NULL');

// pos_transactions
runSQL($conn, "CREATE TABLE IF NOT EXISTS pos_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    worker_id INT NOT NULL,
    customer_name VARCHAR(200) DEFAULT 'Walk-in Customer',
    total_amount DECIMAL(10,2) NOT NULL,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    amount_paid DECIMAL(10,2) DEFAULT 0,
    change_due DECIMAL(10,2) DEFAULT 0,
    payment_method VARCHAR(50) DEFAULT 'cash',
    transaction_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(50) DEFAULT 'completed',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (worker_id) REFERENCES users(id)
)", "pos_transactions table");

// Add missing columns if upgrading (safe for MySQL 5.x)
addColumnIfNotExists($conn,'pos_transactions','customer_name',"VARCHAR(200) DEFAULT 'Walk-in Customer'");
addColumnIfNotExists($conn,'pos_transactions','discount_amount','DECIMAL(10,2) DEFAULT 0');
addColumnIfNotExists($conn,'pos_transactions','amount_paid','DECIMAL(10,2) DEFAULT 0');
addColumnIfNotExists($conn,'pos_transactions','change_due','DECIMAL(10,2) DEFAULT 0');
addColumnIfNotExists($conn,'pos_transactions','notes','TEXT');

// pos_transaction_items
runSQL($conn, "CREATE TABLE IF NOT EXISTS pos_transaction_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES pos_transactions(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
)", "pos_transaction_items table");

// reservations
runSQL($conn, "CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    status ENUM('pending','approved','rejected','completed','cancelled') DEFAULT 'pending',
    pickup_date DATE,
    total_amount DECIMAL(10,2) DEFAULT 0,
    notes TEXT,
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id)
)", "reservations table");

// reservation_items
runSQL($conn, "CREATE TABLE IF NOT EXISTS reservation_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
)", "reservation_items table");

// cart_items
runSQL($conn, "CREATE TABLE IF NOT EXISTS cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_item (customer_id, product_id)
)", "cart_items table");

// sales (POS transactions - primary table used by the app)
runSQL($conn, "CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_code VARCHAR(50) NOT NULL UNIQUE,
    cashier_id INT NOT NULL,
    customer_id INT NULL,
    reservation_id INT NULL,
    customer_name VARCHAR(120) DEFAULT 'Walk-in Customer',
    sale_channel ENUM('pos','online') DEFAULT 'pos',
    payment_method VARCHAR(30) DEFAULT 'cash',
    gross_amount DECIMAL(12,2) DEFAULT 0,
    discount_amount DECIMAL(12,2) DEFAULT 0,
    net_amount DECIMAL(12,2) DEFAULT 0,
    amount_paid DECIMAL(12,2) DEFAULT 0,
    change_due DECIMAL(12,2) DEFAULT 0,
    notes TEXT NULL,
    sale_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sales_code (sale_code),
    INDEX idx_sales_cashier (cashier_id),
    INDEX idx_sales_date (sale_date),
    FOREIGN KEY (cashier_id) REFERENCES users(id) ON DELETE RESTRICT
)", "sales table");

// sale_items (line items for each sale)
runSQL($conn, "CREATE TABLE IF NOT EXISTS sale_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_cost DECIMAL(10,2) DEFAULT 0,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    INDEX idx_sale_items_sale (sale_id),
    INDEX idx_sale_items_product (product_id),
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
)", "sale_items table");

// notifications
runSQL($conn, "CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    type VARCHAR(60) NOT NULL,
    title VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notifications_user (user_id),
    INDEX idx_notifications_read (is_read),
    INDEX idx_notifications_created (created_at)
)", "notifications table");

// login_attempts (brute-force protection)
runSQL($conn, "CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(191) NOT NULL,
    role VARCHAR(40) NULL,
    ip_address VARCHAR(64) NOT NULL,
    user_agent VARCHAR(255) NULL,
    success TINYINT(1) NOT NULL DEFAULT 0,
    reason VARCHAR(255) NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_attempts_identity (email, ip_address, attempted_at),
    INDEX idx_login_attempts_attempted_at (attempted_at)
)", "login_attempts table");

// security_logs
runSQL($conn, "CREATE TABLE IF NOT EXISTS security_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(80) NOT NULL,
    email VARCHAR(191) NULL,
    user_id INT NULL,
    role VARCHAR(40) NULL,
    ip_address VARCHAR(64) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'info',
    message VARCHAR(255) NULL,
    meta_json TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_security_logs_created (created_at),
    INDEX idx_security_logs_event (event_type)
)", "security_logs table");

// activity_logs (audit)
runSQL($conn, "CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(120) NOT NULL,
    module VARCHAR(60) NOT NULL,
    details TEXT NULL,
    ip_address VARCHAR(64) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activity_logs_created (created_at),
    INDEX idx_activity_logs_user (user_id)
)", "activity_logs table");

// system_error_logs
runSQL($conn, "CREATE TABLE IF NOT EXISTS system_error_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    module VARCHAR(60) NOT NULL,
    level VARCHAR(20) NOT NULL DEFAULT 'error',
    message TEXT NOT NULL,
    context_json LONGTEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_system_error_logs_created (created_at),
    INDEX idx_system_error_logs_module (module)
)", "system_error_logs table");

// Performance indexes (#16)
runSQL($conn, "CREATE INDEX IF NOT EXISTS idx_products_active_category ON products (is_active, category)", "index products active/category");
runSQL($conn, "CREATE INDEX IF NOT EXISTS idx_products_name_brand ON products (name, brand)", "index products name/brand");
runSQL($conn, "CREATE INDEX IF NOT EXISTS idx_sales_date ON sales (sale_date)", "index sales date");
runSQL($conn, "CREATE INDEX IF NOT EXISTS idx_sale_items_product ON sale_items (product_id)", "index sale_items product");
runSQL($conn, "CREATE INDEX IF NOT EXISTS idx_reservations_customer_status ON reservations (customer_id, status)", "index reservations customer/status");

// Views (criteria #18)
runSQL($conn, "CREATE OR REPLACE VIEW vw_sales_daily_summary AS
    SELECT DATE(sale_date) AS sale_day,
           COUNT(*) AS total_transactions,
           COALESCE(SUM(net_amount), 0) AS total_sales,
           COALESCE(AVG(net_amount), 0) AS avg_sale,
           COALESCE(SUM(discount_amount), 0) AS total_discounts
    FROM sales
    GROUP BY DATE(sale_date)
    ORDER BY sale_day DESC", "view vw_sales_daily_summary");

runSQL($conn, "CREATE OR REPLACE VIEW vw_inventory_overview AS
    SELECT p.id,
           p.name,
           p.category,
           p.brand,
           p.stock,
           p.is_active,
           CASE
               WHEN p.stock = 0 THEN 'out-of-stock'
               WHEN p.stock <= 10 THEN 'low-stock'
               ELSE 'in-stock'
           END AS stock_status
    FROM products p", "view vw_inventory_overview");

runSQL($conn, "CREATE OR REPLACE VIEW vw_top_selling_products AS
    SELECT p.id, p.name, p.category, p.price,
           COALESCE(SUM(si.quantity), 0) AS total_qty_sold,
           COALESCE(SUM(si.subtotal), 0) AS total_revenue
    FROM products p
    LEFT JOIN sale_items si ON si.product_id = p.id
    WHERE p.is_active = 1
    GROUP BY p.id, p.name, p.category, p.price
    ORDER BY total_qty_sold DESC", "view vw_top_selling_products");

runSQL($conn, "CREATE OR REPLACE VIEW vw_reservation_summary AS
    SELECT r.id, r.status, r.total_amount, r.pickup_date, r.created_at,
           COALESCE(r.customer_name, CONCAT(c.first_name,' ',c.last_name)) AS customer_name
    FROM reservations r
    LEFT JOIN customers c ON c.id = r.customer_id", "view vw_reservation_summary");

// Stored procedures (criteria #19)
runSQL($conn, "DROP PROCEDURE IF EXISTS sp_top_selling_products", "drop sp_top_selling_products");
runSQL($conn, "CREATE PROCEDURE sp_top_selling_products(IN p_limit INT)
    BEGIN
        SELECT p.id, p.name, p.category,
               COALESCE(SUM(si.quantity), 0) AS total_qty,
               COALESCE(SUM(si.subtotal), 0) AS total_revenue
        FROM sale_items si
        JOIN products p ON p.id = si.product_id
        GROUP BY p.id, p.name, p.category
        ORDER BY total_qty DESC
        LIMIT p_limit;
    END", "procedure sp_top_selling_products");

runSQL($conn, "DROP PROCEDURE IF EXISTS sp_sales_summary", "drop sp_sales_summary");
runSQL($conn, "CREATE PROCEDURE sp_sales_summary(IN p_start DATE, IN p_end DATE)
    BEGIN
        SELECT COUNT(*) AS total_transactions,
               COALESCE(SUM(net_amount), 0) AS total_revenue,
               COALESCE(SUM(discount_amount), 0) AS total_discounts,
               COALESCE(AVG(net_amount), 0) AS avg_transaction
        FROM sales
        WHERE DATE(sale_date) BETWEEN p_start AND p_end;
    END", "procedure sp_sales_summary");

runSQL($conn, "DROP PROCEDURE IF EXISTS sp_low_stock_products", "drop sp_low_stock_products");
runSQL($conn, "CREATE PROCEDURE sp_low_stock_products(IN p_threshold INT)
    BEGIN
        SELECT id, name, category, brand, stock, price
        FROM products
        WHERE stock <= p_threshold AND is_active = 1
        ORDER BY stock ASC;
    END", "procedure sp_low_stock_products");

// Triggers (criteria #8, #19)
runSQL($conn, "DROP TRIGGER IF EXISTS trg_products_before_soft_delete", "drop trg_products_before_soft_delete");
runSQL($conn, "CREATE TRIGGER trg_products_before_soft_delete
    BEFORE UPDATE ON products
    FOR EACH ROW
    BEGIN
        IF OLD.is_active = 1 AND NEW.is_active = 0 AND NEW.archived_at IS NULL THEN
            SET NEW.archived_at = NOW();
        END IF;
        IF NEW.is_active = 1 THEN
            SET NEW.archived_at = NULL;
        END IF;
    END", "trigger trg_products_before_soft_delete");

runSQL($conn, "DROP TRIGGER IF EXISTS trg_after_sale_item_insert", "drop trg_after_sale_item_insert");
runSQL($conn, "CREATE TRIGGER trg_after_sale_item_insert
    AFTER INSERT ON sale_items
    FOR EACH ROW
    BEGIN
        UPDATE products
        SET stock = GREATEST(0, stock - NEW.quantity)
        WHERE id = NEW.product_id;
    END", "trigger trg_after_sale_item_insert");

// ==========================================
// SEED USERS (deterministic credentials)
// ==========================================
$defaultPass = password_hash('Password123!', PASSWORD_BCRYPT);

$conn->query("INSERT INTO users (name,email,password,role)
              VALUES ('Admin User','admin@mansonchua.com','$defaultPass','admin')
              ON DUPLICATE KEY UPDATE name=VALUES(name), password=VALUES(password), role=VALUES(role)");

$conn->query("INSERT INTO users (name,email,password,role)
              VALUES ('Manager User','manager@mansonchua.com','$defaultPass','manager')
              ON DUPLICATE KEY UPDATE name=VALUES(name), password=VALUES(password), role=VALUES(role)");

$conn->query("INSERT INTO users (name,email,password,role)
              VALUES ('Worker User','worker@mansonchua.com','$defaultPass','worker')
              ON DUPLICATE KEY UPDATE name=VALUES(name), password=VALUES(password), role=VALUES(role)");

$conn->query("INSERT INTO customers (first_name,last_name,email,password,phone,street,city,province,zipcode)
              VALUES ('Demo','Customer','customer@mansonchua.com','$defaultPass','09170000004','N/A','N/A','N/A','0000')
              ON DUPLICATE KEY UPDATE first_name=VALUES(first_name), last_name=VALUES(last_name), password=VALUES(password), phone=VALUES(phone)");

echo "Seeded login accounts with password: Password123!<br>";

// ==========================================
// SEED PRODUCTS
// ==========================================
$r = $conn->query("SELECT COUNT(*) as cnt FROM products");
$cnt = $r->fetch_assoc()['cnt'];

if ($cnt < 30) {
    // [name, description, price, stock, category, brand, condition_type]
    $products = [
        // ENGINES
        ['Engine Oil 10W-40 - 1L','Fully synthetic motorcycle engine oil, API SL/JASO MA2',350,200,'Engines','Motul','new'],
        ['Engine Oil 20W-50 - 1L','Semi-synthetic motorcycle engine oil for all 4-stroke engines',280,180,'Engines','Shell','new'],
        ['Spark Plug (NGK CR7HSA)','Standard spark plug for 4-stroke motorcycle engines',85,300,'Engines','NGK','new'],
        ['Spark Plug (Iridium)','High-performance iridium tip spark plug for better ignition',250,150,'Engines','NGK','new'],
        ['Ignition Coil','OEM replacement ignition coil for standard motorcycles',950,45,'Engines','Generic','new'],
        ['CDI Unit (AC)','AC-type CDI for scooters and standard motorcycles',650,60,'Engines','Generic','new'],
        ['CDI Unit (DC)','DC-type CDI with advanced timing curve',850,40,'Engines','Racing Boy','new'],
        ['Piston Kit (STD)','Standard piston kit with rings and pin for 125cc engine',1200,35,'Engines','Generic','new'],
        ['Piston Kit (Oversize)','Oversize +0.25 piston kit for engine rebuild',1450,25,'Engines','Generic','new'],
        ['Gasket Set (Full)','Complete engine gasket set including head and base gaskets',750,50,'Engines','Generic','new'],
        ['Carburetor (Standard)','Replacement carburetor for 100-125cc motorcycles',1800,20,'Engines','Generic','new'],
        ['Carburetor Repair Kit','Carburetor rebuild kit with jets, needle, and float',350,80,'Engines','Generic','new'],
        ['Engine Kit 125cc','Complete short block engine assembly for 125cc bikes',15999,8,'Engines','Honda','new'],
        ['Timing Chain Kit','Timing chain with tensioner and guides',1200,30,'Engines','Generic','new'],
        ['Starter Motor','OEM-spec electric starter motor',2800,15,'Engines','Generic','new'],
        ['Alternator Stator','Replacement alternator stator coil',1500,20,'Engines','Generic','new'],

        // BRAKES
        ['Brake Pads (Front)','Semi-metallic front brake pads for disc brakes',350,120,'Brakes','EBC','new'],
        ['Brake Pads (Rear)','Semi-metallic rear brake pads for disc brakes',320,100,'Brakes','EBC','new'],
        ['Brake Pads (Carbon)','Carbon fiber composite brake pads for high performance',650,50,'Brakes','EBC','new'],
        ['Disc Rotor (Front) 260mm','Stainless steel front disc brake rotor 260mm',1800,30,'Brakes','Generic','new'],
        ['Disc Rotor (Rear) 220mm','Stainless steel rear disc brake rotor 220mm',1600,28,'Brakes','Generic','new'],
        ['Brake Lever Set','Adjustable short brake and clutch lever set',450,70,'Brakes','Racing Boy','new'],
        ['Brake Fluid DOT4 - 500ml','DOT 4 hydraulic brake fluid',220,60,'Brakes','Generic','new'],
        ['Brake Hose (Steel Braided)','Steel braided brake hose for better pedal feel',850,25,'Brakes','Generic','new'],
        ['Drum Brake Shoe (Rear)','Replacement rear drum brake shoe set',280,90,'Brakes','Generic','new'],

        // TIRES
        ['Tire 70/90-17 (Front)','Standard front tire for small motorcycles',650,40,'Tires','Maxxis','new'],
        ['Tire 80/90-17 (Rear)','Standard rear tire for small motorcycles',750,35,'Tires','Maxxis','new'],
        ['Tire 110/70-17 (Front)','Sport front tire for medium motorcycles',1200,20,'Tires','Dunlop','new'],
        ['Tire 130/70-17 (Rear)','Sport rear tire for medium motorcycles',1400,18,'Tires','Dunlop','new'],
        ['Tire 2.75-17 (Universal)','Economy all-around tire',450,50,'Tires','Generic','new'],
        ['Inner Tube 2.75/3.00-17','Standard inner tube for 17-inch wheels',120,100,'Tires','Generic','new'],
        ['Wheel Rim 17 inch (Front)','Alloy front wheel rim 17 inch',2200,15,'Tires','Generic','new'],
        ['Wheel Rim 17 inch (Rear)','Alloy rear wheel rim 17 inch',2400,12,'Tires','Generic','new'],

        // CHAINS & SPROCKETS
        ['Chain Set 428 (120L)','Standard 428 drive chain 120 links',450,80,'Chains','Generic','new'],
        ['Chain Set 520 (120L)','Heavy duty 520 O-ring chain 120 links',1200,40,'Chains','EK Chain','new'],
        ['Sprocket Set (Front+Rear)','Matched front and rear sprocket set',850,50,'Chains','Generic','new'],
        ['Front Sprocket 14T','14-tooth front drive sprocket',280,60,'Chains','Generic','new'],
        ['Rear Sprocket 42T','42-tooth rear driven sprocket',550,55,'Chains','Generic','new'],
        ['Chain Lubricant 400ml','Aerosol chain lube for O-ring chains',220,150,'Chains','Motul','new'],

        // ELECTRICAL
        ['Battery 12V 5Ah','Maintenance-free sealed motorcycle battery',1200,40,'Electrical','Yuasa','new'],
        ['Battery 12V 9Ah','Heavy-duty motorcycle battery for big bikes',1800,25,'Electrical','Yuasa','new'],
        ['Signal Light (Amber)','Universal turn signal light bulb set',120,200,'Electrical','Generic','new'],
        ['LED Signal Lights Set','LED indicator lights front and rear set',450,60,'Electrical','Generic','new'],
        ['Headlight Bulb H4','H4 halogen bulb 35/35W for headlight',85,150,'Electrical','Generic','new'],
        ['LED Headlight Assembly','High-beam LED headlight unit with DRL',2800,20,'Electrical','Generic','new'],
        ['Wiring Harness (Universal)','Universal wiring harness for standard motorcycles',1500,15,'Electrical','Generic','new'],
        ['Voltage Regulator/Rectifier','OEM replacement voltage regulator-rectifier',850,35,'Electrical','Generic','new'],
        ['Motorcycle Horn','High-output disc horn 12V 110dB',250,80,'Electrical','Generic','new'],

        // BODY PARTS
        ['Helmet (Full Face)','ECE-certified full face safety helmet',2500,30,'Safety','Generic','new'],
        ['Helmet (Open Face)','Open face helmet with visor',1800,25,'Safety','Generic','new'],
        ['Fairing Set (Universal)','ABS plastic body fairing kit',3500,10,'Body Parts','Generic','new'],
        ['Side Cover (Left)','Left side body cover panel',650,20,'Body Parts','Generic','new'],
        ['Side Cover (Right)','Right side body cover panel',650,18,'Body Parts','Generic','new'],
        ['Seat Cover (Waterproof)','UV-resistant waterproof seat cover',350,70,'Body Parts','Generic','new'],
        ['Foot Peg Set','Aluminum CNC foot peg set with rubbers',550,45,'Body Parts','Racing Boy','new'],
        ['Side Mirror Set','Universal convex side mirror set',320,60,'Body Parts','Generic','new'],
        ['Muffler (Standard)','Replacement stock muffler/exhaust',2800,12,'Body Parts','Generic','new'],
        ['Performance Exhaust','4-into-1 performance exhaust pipe',8500,6,'Body Parts','Racing Boy','new'],
        ['Windshield Visor','Motorcycle windshield deflector',1200,15,'Body Parts','Generic','new'],

        // ACCESSORIES
        ['Air Filter (Standard)','Replaceable paper air filter element',180,100,'Accessories','Generic','new'],
        ['Air Filter (High Flow)','High-flow oiled cotton air filter',650,40,'Accessories','K&N','new'],
        ['Fuel Filter (Inline)','Inline fuel filter cartridge',120,120,'Accessories','Generic','new'],
        ['Oil Filter (Standard)','Spin-on oil filter for 125-150cc bikes',85,200,'Accessories','Generic','new'],
        ['Throttle Cable','OEM replacement throttle cable 1.2m',150,90,'Accessories','Generic','new'],
        ['Clutch Cable','OEM replacement clutch cable 1.2m',150,85,'Accessories','Generic','new'],
        ['Brake Cable (Rear)','Rear mechanical brake cable',120,90,'Accessories','Generic','new'],
        ['Speedometer Cable','Replacement speedometer cable 1.2m',120,70,'Accessories','Generic','new'],
        ['Shock Absorber (Rear Pair)','Gas-charged rear shock absorber set',2800,20,'Accessories','KYB','new'],
        ['Fork Oil Seal Kit','Front fork oil seal and dust seal kit',350,40,'Accessories','Generic','new'],
        ['Radiator Coolant 1L','Pre-mixed motorcycle coolant',280,80,'Accessories','Generic','new'],
        ['Chain Cleaner 400ml','Aerosol chain degreaser and cleaner',180,100,'Accessories','Motul','new'],
        ['Lubricant WD-40 400ml','Multi-purpose lubricant spray',150,150,'Accessories','WD-40','new'],
        ['Handlebar Grips','Ergonomic rubber handlebar grips pair',120,130,'Accessories','Generic','new'],
        ['Kickstand','Side stand kickstand with spring',350,60,'Accessories','Generic','new'],
        ['Oil Drain Plug Bolt','Engine oil drain plug with washer',45,200,'Accessories','Generic','new'],
        ['Bearing Set (Wheel)','Front/rear wheel bearing set',280,80,'Accessories','Generic','new'],
        ['Swingarm Bearings','Swingarm pivot bearing and bushing set',350,50,'Accessories','Generic','new'],
        ['Steer Stem Bearing','Steering stem bearing set',280,45,'Accessories','Generic','new'],
        ['Rearview Mirror (Pair)','Chrome OEM-style rearview mirrors',280,70,'Accessories','Generic','new'],
        ['Tank Bag','Magnetic tank bag 10L capacity',850,25,'Accessories','Generic','new'],
        ['Tire Patch Kit','Self-vulcanizing tire repair kit',85,200,'Accessories','Generic','new'],
    ];

    $stmt = $conn->prepare("INSERT INTO products (name,description,price,stock,category,brand,condition_type) VALUES (?,?,?,?,?,?,?)");
    $inserted = 0;
    foreach ($products as $p) {
        $stmt->bind_param('ssdisss', $p[0], $p[1], $p[2], $p[3], $p[4], $p[5], $p[6]);
        if ($stmt->execute()) $inserted++;
    }
    $stmt->close();
    echo "Inserted $inserted products.<br>";
} else {
    echo "Products already seeded ($cnt found). Skipping.<br>";
}

$conn->close();

echo "<hr><h2 style='color:green'>Setup Complete!</h2>";
echo "<p><strong>Test Accounts:</strong></p><ul>";
echo "<li><strong>Admin:</strong> admin@mansonchua.com / Password123!</li>";
echo "<li><strong>Worker:</strong> worker@mansonchua.com / Password123!</li>";
echo "<li><strong>Manager:</strong> manager@mansonchua.com / Password123!</li>";
echo "<li><strong>Customer:</strong> customer@mansonchua.com / Password123!</li>";
echo "</ul>";
echo "<p><a href='/index.php' style='color:blue'>Go to Homepage &rarr;</a></p>";
?>
