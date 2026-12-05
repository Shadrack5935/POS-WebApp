-- ============================================================
--  Inventory & POS Web App - Database Schema
--  Database: inventory_pos
-- ============================================================

CREATE DATABASE IF NOT EXISTS inventory_pos;
USE inventory_pos;

-- ---------------------------------------------------------------
-- Users (formerly "appuser")
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    user_pk       INT AUTO_INCREMENT PRIMARY KEY,
    role          VARCHAR(50)  NOT NULL,   -- Owner, Admin, Staff
    name          VARCHAR(200) NOT NULL,
    dob           VARCHAR(50),
    mobile_number VARCHAR(50),
    email         VARCHAR(200),
    username      VARCHAR(200) NOT NULL UNIQUE,
    password      VARCHAR(255) NOT NULL,
    address       VARCHAR(200),
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------
-- Products (formerly "medicine")
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
    product_pk     INT AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(200) NOT NULL,
    brand          VARCHAR(200),
    category       VARCHAR(100),
    unit           VARCHAR(50),
    description    TEXT,
    quantity       INT DEFAULT 0,
    buying_price   INT DEFAULT 0,
    selling_price  INT DEFAULT 0,
    expiry_date    DATE NULL,
    reorder_level  INT DEFAULT 5,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_product_name (name)
);

-- ---------------------------------------------------------------
-- Categories (formerly "custom_categories")
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    category_pk INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE
);

INSERT IGNORE INTO categories (name) VALUES
    ('General'), ('Electronics'), ('Groceries'), ('Clothing'),
    ('Stationery'), ('Household'), ('Beverages'), ('Other');

-- ---------------------------------------------------------------
-- Customers (for credit / debt tracking)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS customers (
    customer_pk  INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(200) NOT NULL,
    phone        VARCHAR(50),
    address      VARCHAR(200),
    balance_owed INT DEFAULT 0,   -- amount this customer currently owes the shop
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------
-- Sales (formerly "bill")
-- total_paid    = full value of the sale (goods sold)
-- amount_paid   = what the customer actually handed over at checkout
-- balance_due   = total_paid - amount_paid (added to customer's balance_owed if > 0)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sales (
    sale_pk        INT AUTO_INCREMENT PRIMARY KEY,
    sale_date      VARCHAR(50),
    total_paid     INT,
    generated_by   VARCHAR(50),
    customer_pk    INT NULL,
    payment_method VARCHAR(30) DEFAULT 'Cash',   -- Cash, Mobile Money, Card, Credit
    amount_paid    INT DEFAULT 0,
    balance_due    INT DEFAULT 0,
    FOREIGN KEY (customer_pk) REFERENCES customers(customer_pk) ON DELETE SET NULL
);

-- ---------------------------------------------------------------
-- Customer debt repayments
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS customer_payments (
    payment_pk   INT AUTO_INCREMENT PRIMARY KEY,
    customer_pk  INT,
    amount       INT,
    payment_date VARCHAR(50),
    received_by  VARCHAR(200),
    notes        VARCHAR(255),
    FOREIGN KEY (customer_pk) REFERENCES customers(customer_pk) ON DELETE CASCADE
);

-- ---------------------------------------------------------------
-- Sale Items (line items per sale)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sale_items (
    sale_item_pk INT AUTO_INCREMENT PRIMARY KEY,
    sale_pk      INT,
    product_name VARCHAR(200),
    quantity     INT,
    unit_price   INT,
    cost_price   INT DEFAULT 0,   -- buying price AT THE MOMENT OF SALE
    total_price  INT,
    sold_by      VARCHAR(200),
    sale_date    VARCHAR(50),
    FOREIGN KEY (sale_pk) REFERENCES sales(sale_pk) ON DELETE CASCADE,
    INDEX idx_product_name (product_name),
    INDEX idx_sale_date (sale_date)
);

-- ---------------------------------------------------------------
-- Stock Log (restocks — adding quantity to an EXISTING product)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS stock_log (
    stock_log_pk   INT AUTO_INCREMENT PRIMARY KEY,
    product_pk     INT NULL,
    product_name   VARCHAR(200),
    quantity_added INT,
    supplier       VARCHAR(200),
    cost_price     INT,
    restock_date   VARCHAR(50),
    done_by        VARCHAR(200),
    FOREIGN KEY (product_pk) REFERENCES products(product_pk) ON DELETE SET NULL
);

-- ---------------------------------------------------------------
-- Returns / Refunds
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS returns (
    return_pk      INT AUTO_INCREMENT PRIMARY KEY,
    sale_pk        INT,
    product_name   VARCHAR(200),
    quantity       INT,
    refund_amount  INT,
    reason         VARCHAR(255),
    processed_by   VARCHAR(200),
    return_date    VARCHAR(50),
    FOREIGN KEY (sale_pk) REFERENCES sales(sale_pk) ON DELETE CASCADE
);

-- ---------------------------------------------------------------
-- Activity Logs (formerly "system_logs")
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_logs (
    log_pk      INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(200),
    action_type VARCHAR(100),
    details     TEXT,
    log_date    VARCHAR(50),
    log_time    VARCHAR(50),
    INDEX idx_username (username),
    INDEX idx_action_type (action_type)
);

-- ---------------------------------------------------------------
-- Shop configuration
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS shop_config (
    config_key   VARCHAR(100) PRIMARY KEY,
    config_value TEXT
);

INSERT IGNORE INTO shop_config (config_key, config_value) VALUES
    ('shop_name',       'My Shop'),
    ('shop_type',       'Retail (General)'),
    ('shop_address',    ''),
    ('shop_tel',        ''),
    ('shop_email',      ''),
    ('shop_tagline',    ''),
    ('currency_symbol', 'GHS');

-- ---------------------------------------------------------------
-- Default login: username = admin / password = admin123
-- (hashed with PHP password_hash — see includes/create_admin.php note)
-- ---------------------------------------------------------------
INSERT IGNORE INTO users (user_pk, role, name, username, password)
VALUES (1, 'Admin', 'Administrator', 'admin', '$2y$10$t2bGAens72brR5vt3vw9COMWW5RpggzXf3Ns.MemhWF3ooue0jsSm');
-- NOTE: the hash above corresponds to password "admin123"
