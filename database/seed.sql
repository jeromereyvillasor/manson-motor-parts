USE `manson_motorparts`;

INSERT INTO categories (name, description)
VALUES
('Engines', 'Engine and performance parts'),
('Brakes', 'Brake system components'),
('Tires', 'Tires and wheel essentials'),
('Electrical', 'Electrical and wiring parts'),
('Accessories', 'General accessories')
ON DUPLICATE KEY UPDATE description=VALUES(description);

INSERT INTO products (category_id, sku, name, description, brand, condition_type, cost, price, stock_qty, reorder_level, is_active)
SELECT c.id, 'ENG-001', 'Engine Oil 10W-40 1L', 'Fully synthetic engine oil', 'Motul', 'new', 240, 350, 60, 10, 1 FROM categories c WHERE c.name='Engines'
UNION ALL
SELECT c.id, 'BRK-001', 'Brake Pad Set Front', 'Front brake pad set', 'EBC', 'new', 220, 350, 30, 10, 1 FROM categories c WHERE c.name='Brakes'
UNION ALL
SELECT c.id, 'TYR-001', 'Tire 80/90-17', 'Rear tire for commuter bikes', 'Maxxis', 'new', 520, 750, 20, 8, 1 FROM categories c WHERE c.name='Tires'
UNION ALL
SELECT c.id, 'ELE-001', 'Battery 12V 5Ah', 'Maintenance-free battery', 'Yuasa', 'new', 900, 1200, 15, 5, 1 FROM categories c WHERE c.name='Electrical'
UNION ALL
SELECT c.id, 'ACC-001', 'Chain Lubricant 400ml', 'Chain care lubricant spray', 'Motul', 'new', 150, 220, 50, 12, 1 FROM categories c WHERE c.name='Accessories'
ON DUPLICATE KEY UPDATE name=VALUES(name), price=VALUES(price), stock_qty=VALUES(stock_qty);
