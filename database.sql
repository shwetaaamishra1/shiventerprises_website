-- ============================================================
--  SHIV ENTERPRISES — Electronics Shop
--  Database Schema
--  Run this file in phpMyAdmin to set up your database
-- ============================================================

-- Step 1: Create and select the database
CREATE DATABASE IF NOT EXISTS shiv_enterprises;
USE shiv_enterprises;

-- ============================================================
-- TABLE 1: categories
-- Stores product categories like Mobile, Laptop, TV etc.
-- ============================================================
CREATE TABLE categories (
    category_id   INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    description   TEXT
);

-- ============================================================
-- TABLE 2: users
-- Stores customer accounts (and admin accounts via role)
-- ============================================================
CREATE TABLE users (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(100) NOT NULL UNIQUE,   -- email must be unique
    password      VARCHAR(255) NOT NULL,           -- stored as hashed password
    phone         VARCHAR(15),
    address       TEXT,
    role          ENUM('customer', 'admin') DEFAULT 'customer',
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLE 3: products
-- Stores all electronics items sold by Shiv Enterprises
-- ============================================================
CREATE TABLE products (
    product_id    INT AUTO_INCREMENT PRIMARY KEY,
    category_id   INT,                             -- which category this product belongs to
    name          VARCHAR(150) NOT NULL,
    description   TEXT,
    price         DECIMAL(10, 2) NOT NULL,         -- e.g. 25999.00
    stock         INT DEFAULT 0,                   -- how many units available
    image         VARCHAR(255),                    -- path to product image file
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (category_id) REFERENCES categories(category_id)
        ON DELETE SET NULL
);

-- ============================================================
-- TABLE 4: orders
-- One row = one order placed by a customer
-- ============================================================
CREATE TABLE orders (
    order_id      INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,                    -- which customer placed the order
    total_amount  DECIMAL(10, 2) NOT NULL,         -- total before tax
    gst_amount    DECIMAL(10, 2) NOT NULL,         -- 18% GST
    final_amount  DECIMAL(10, 2) NOT NULL,         -- total after tax
    status        ENUM('pending', 'confirmed', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    ordered_at    DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE
);

-- ============================================================
-- TABLE 5: order_items
-- Stores individual products inside each order
-- One order can have multiple items (one row per item)
-- ============================================================
CREATE TABLE order_items (
    item_id       INT AUTO_INCREMENT PRIMARY KEY,
    order_id      INT NOT NULL,                    -- which order this item belongs to
    product_id    INT NOT NULL,                    -- which product was ordered
    quantity      INT NOT NULL,                    -- how many units
    unit_price    DECIMAL(10, 2) NOT NULL,         -- price at time of purchase

    FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON DELETE CASCADE
);

-- ============================================================
-- TABLE 6: bills
-- Auto-generated bill for every completed order
-- ============================================================
CREATE TABLE bills (
    bill_id         INT AUTO_INCREMENT PRIMARY KEY,
    order_id        INT NOT NULL UNIQUE,           -- one bill per order
    bill_number     VARCHAR(20) NOT NULL UNIQUE,   -- e.g. SHIV-2024-0001
    subtotal        DECIMAL(10, 2) NOT NULL,
    gst_percent     DECIMAL(5, 2) DEFAULT 18.00,
    gst_amount      DECIMAL(10, 2) NOT NULL,
    total_amount    DECIMAL(10, 2) NOT NULL,
    payment_status  ENUM('paid', 'unpaid') DEFAULT 'unpaid',
    generated_at    DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON DELETE CASCADE
);

-- ============================================================
-- SAMPLE DATA — Insert this to test your website
-- ============================================================

-- Categories
INSERT INTO categories (name, description) VALUES
('Mobiles',    'Smartphones and feature phones'),
('Laptops',    'Laptops and notebooks'),
('TVs',        'LED, OLED and Smart TVs'),
('Accessories','Chargers, cables, earphones');

-- Admin user (password is 'admin123' — hashed with bcrypt)
INSERT INTO users (name, email, password, phone, role) VALUES
('Admin', 'admin@shiventerprises.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 '9999999999', 'admin');

-- Sample customer
INSERT INTO users (name, email, password, phone, address, role) VALUES
('Rahul Sharma', 'rahul@email.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 '9876543210', 'Nagpur, Maharashtra', 'customer');

-- Sample products
INSERT INTO products (category_id, name, description, price, stock, image) VALUES
(1, 'Samsung Galaxy M34', '6GB RAM, 128GB Storage, 6000mAh battery', 18999.00, 50, 'samsung_m34.jpg'),
(1, 'Redmi Note 13 Pro',  '8GB RAM, 256GB Storage, 200MP camera',     24999.00, 30, 'redmi_note13.jpg'),
(2, 'HP Pavilion 15',     'Intel i5, 8GB RAM, 512GB SSD, Windows 11', 54999.00, 20, 'hp_pavilion.jpg'),
(2, 'Lenovo IdeaPad',     'Ryzen 5, 16GB RAM, 512GB SSD',             49999.00, 15, 'lenovo_ideapad.jpg'),
(3, 'LG 43" Smart TV',    '4K UHD, WebOS, HDR10',                     32999.00, 10, 'lg_tv.jpg'),
(4, 'boAt Rockerz 450',   'Bluetooth Headphones, 15hr battery',        1499.00, 100,'boat_450.jpg');
