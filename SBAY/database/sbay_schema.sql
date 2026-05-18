CREATE DATABASE IF NOT EXISTS sbay_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sbay_store;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    role ENUM('admin','user') NOT NULL DEFAULT 'user',
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    category ENUM('service','tool','part') NOT NULL,
    description TEXT NOT NULL,
    image VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS carts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    status ENUM('open','ordered') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS cart_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cart_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_cart_product (cart_id, product_id)
);

CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    cart_id INT UNSIGNED NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    shipping_address VARCHAR(255) NOT NULL,
    payment_method ENUM('cash_on_delivery','card') NOT NULL DEFAULT 'cash_on_delivery',
    status ENUM('pending','completed','cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(120) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
);

INSERT INTO products (name, category, description, image, price)
SELECT * FROM (
    SELECT 'Towing', 'service', 'Reliable towing services for all your vehicle needs.', 'assets/images/car-on-tow-truck.webp', 35.00
    UNION ALL SELECT 'Car Diagnosis', 'service', 'Accurate and efficient car diagnostics.', 'assets/images/123.jpg', 25.00
    UNION ALL SELECT 'Maintenance', 'service', 'Regular maintenance to keep your vehicle in top condition.', 'assets/images/2m.jpg', 40.00
    UNION ALL SELECT 'Tool Set', 'tool', 'Complete set of essential tools for mechanics.', 'assets/images/tool set.avif', 74.00
    UNION ALL SELECT 'Software Tools', 'tool', 'Illustrated set of common software tools.', 'assets/images/software tool.webp', 45.00
    UNION ALL SELECT 'Mechanic Tools', 'tool', 'Professional quality mechanic tool collection.', 'assets/images/68389768.avif', 96.00
    UNION ALL SELECT 'Pliers and Wrenches', 'tool', 'Durable pliers with adjustable wrench.', 'assets/images/68389768.avif', 29.00
    UNION ALL SELECT 'Brake Pads', 'part', 'High-friction compound for shorter stopping distance and better heat control.', 'assets/images/Brake-Pads-1024x512.webp', 49.00
    UNION ALL SELECT 'Starter Motor', 'part', 'Reliable cold-start performance with reinforced windings for daily use.', 'assets/images/starter-motors.jpg', 129.00
    UNION ALL SELECT 'Carburetor', 'part', 'Balanced fuel-air delivery for smoother throttle response and stable idle.', 'assets/images/carburetor.jpg', 89.00
    UNION ALL SELECT 'Engine Block', 'part', 'Machined cast housing engineered for strength under heavy thermal load.', 'assets/images/images.jpg', 499.00
    UNION ALL SELECT 'Gear and Transmission', 'part', 'Precision-cut gear set for quiet operation and smoother high-load shifts.', 'assets/images/trans.jpg', 359.00
    UNION ALL SELECT 'Spark Plug', 'part', 'Fast ignition, cleaner burn, and extended service life in hot conditions.', 'assets/images/spark pluug.jpg', 18.00
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM products);

INSERT INTO users (full_name, email, role, password_hash)
SELECT * FROM (
    SELECT 'Site Admin', 'admin@sbay.local', 'admin', '$2y$10$8H9WfKdc9D4vEG6SEys43.GyvYadR4x0YjQOPEvRaFzSmE8RGx8GK'
    UNION ALL
    SELECT 'Demo User', 'user@sbay.local', 'user', '$2y$10$rYQxIu8M0VC5r.ZX5vN2bOn1H9pJm21K7IBy49PP6OSjxw6x9JUjG'
) AS demo_users
WHERE NOT EXISTS (SELECT 1 FROM users);
