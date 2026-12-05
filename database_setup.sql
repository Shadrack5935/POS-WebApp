-- ============================================================
--  POS SYSTEM (Web Edition) - DATABASE SETUP SCRIPT
--  Import once (phpMyAdmin > Import) to create the 'pharmacy'
--  database and all required tables.
--  After importing, open setup_admin.php once to create the
--  default admin login (admin / admin123), then delete that file.
-- ============================================================

CREATE DATABASE IF NOT EXISTS pharmacy;
USE pharmacy;

CREATE TABLE IF NOT EXISTS appuser (
    appuser_pk    INT AUTO_INCREMENT PRIMARY KEY,
    userRole      VARCHAR(50)  NOT NULL,      -- 'Admin', 'Owner', 'Sales Person'
    name          VARCHAR(200) NOT NULL,
    DOB           VARCHAR(50),
    mobileNumber  VARCHAR(50),
    email         VARCHAR(200),
    userName      VARCHAR(200) NOT NULL UNIQUE,
    password      VARCHAR(255) NOT NULL,      -- bcrypt hash
    address       VARCHAR(200),
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS medicine (
    medicine_pk   INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(200) NOT NULL,
    companyName   VARCHAR(200),
    brand         VARCHAR(200) DEFAULT '',
    category      VARCHAR(100) DEFAULT 'General',
    description   TEXT,
    unit          VARCHAR(50)  DEFAULT 'Piece',
    quantity      BIGINT       DEFAULT 0,
    price         BIGINT       DEFAULT 0,
    buyingPrice   BIGINT       DEFAULT 0,
    sellingPrice  BIGINT       DEFAULT 0,
    expiryDate    VARCHAR(50)  DEFAULT '',
    reorderLevel  INT          DEFAULT 5,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS bill (
    bill_pk       INT AUTO_INCREMENT PRIMARY KEY,
    billDate      VARCHAR(200),   -- dd-MM-yyyy, same format as the desktop app
    totalPaid     BIGINT,
    generatedBy   VARCHAR(50),
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS sale_items (
    sale_item_pk  INT AUTO_INCREMENT PRIMARY KEY,
    bill_pk       INT,
    product_name  VARCHAR(200),
    quantity      INT,
    unit_price    INT,
    total_price   INT,
    sold_by       VARCHAR(200),
    sale_date     VARCHAR(50),
    INDEX idx_bill (bill_pk),
    INDEX idx_product_name (product_name),
    INDEX idx_sale_date (sale_date),
    INDEX idx_sold_by (sold_by)
);

CREATE TABLE IF NOT EXISTS system_logs (
    log_pk        INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(200),
    action_type   VARCHAR(100),
    details       TEXT,
    log_date      VARCHAR(50),
    log_time      VARCHAR(50),
    INDEX idx_username (username),
    INDEX idx_action_type (action_type)
);

CREATE TABLE IF NOT EXISTS shop_config (
    config_key    VARCHAR(100) PRIMARY KEY,
    config_value  TEXT
);

INSERT IGNORE INTO shop_config (config_key, config_value) VALUES
    ('shop_name',       'My Shop'),
    ('shop_type',       'Retail (General)'),
    ('shop_address',    ''),
    ('shop_tel',        ''),
    ('shop_email',      ''),
    ('shop_tagline',    ''),
    ('shop_currency',   'GHS - Ghana Cedi'),
    ('currency_symbol', 'GHS'),
    ('setup_complete',  'true');

CREATE TABLE IF NOT EXISTS custom_categories (
    cat_pk        INT AUTO_INCREMENT PRIMARY KEY,
    shop_type     VARCHAR(100),
    category      VARCHAR(200)
);

-- ============================================================
-- MIGRATING FROM THE OLD DESKTOP DATABASE (optional)
-- If your existing 'pharmacy' database is missing newer columns, run
-- the statements below one by one (remove the leading -- first).
-- Skip any that report "duplicate column".
-- ============================================================
-- ALTER TABLE medicine ADD COLUMN category     VARCHAR(100) DEFAULT 'General';
-- ALTER TABLE medicine ADD COLUMN brand        VARCHAR(200) DEFAULT '';
-- ALTER TABLE medicine ADD COLUMN description  TEXT;
-- ALTER TABLE medicine ADD COLUMN unit         VARCHAR(50)  DEFAULT 'Piece';
-- ALTER TABLE medicine ADD COLUMN buyingPrice  BIGINT       DEFAULT 0;
-- ALTER TABLE medicine ADD COLUMN sellingPrice BIGINT       DEFAULT 0;
-- ALTER TABLE medicine ADD COLUMN expiryDate   VARCHAR(50)  DEFAULT '';
-- ALTER TABLE medicine ADD COLUMN reorderLevel INT          DEFAULT 5;
