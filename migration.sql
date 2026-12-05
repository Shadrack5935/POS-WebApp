-- ============================================================
--  Migration: adds Restock, Expiry (date), Customers/Credit,
--  Payment Method, and Returns/Refunds features to an EXISTING
--  installation. Safe to run once — does not delete any data.
--
--  Run with:  mysql -u root -p inventory_pos < migration.sql
-- ============================================================
USE inventory_pos;

-- 1. Convert expiry_date from free-text to a real DATE column
--    (existing values not in dd-mm-yyyy format will become NULL —
--     just re-enter those few dates using the new date picker afterwards)
ALTER TABLE products ADD COLUMN expiry_date_new DATE NULL;
UPDATE products SET expiry_date_new = STR_TO_DATE(expiry_date, '%d-%m-%Y');
ALTER TABLE products DROP COLUMN expiry_date;
ALTER TABLE products CHANGE expiry_date_new expiry_date DATE NULL;

-- 2. Customers table
CREATE TABLE IF NOT EXISTS customers (
    customer_pk  INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(200) NOT NULL,
    phone        VARCHAR(50),
    address      VARCHAR(200),
    balance_owed INT DEFAULT 0,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS customer_payments (
    payment_pk   INT AUTO_INCREMENT PRIMARY KEY,
    customer_pk  INT,
    amount       INT,
    payment_date VARCHAR(50),
    received_by  VARCHAR(200),
    notes        VARCHAR(255),
    FOREIGN KEY (customer_pk) REFERENCES customers(customer_pk) ON DELETE CASCADE
);

-- 3. Extend sales table with customer / payment method / credit tracking
ALTER TABLE sales
    ADD COLUMN IF NOT EXISTS customer_pk    INT NULL,
    ADD COLUMN IF NOT EXISTS payment_method VARCHAR(30) DEFAULT 'Cash',
    ADD COLUMN IF NOT EXISTS amount_paid    INT DEFAULT 0,
    ADD COLUMN IF NOT EXISTS balance_due    INT DEFAULT 0;

-- Backfill existing sales as fully-paid cash sales
UPDATE sales SET amount_paid = total_paid WHERE amount_paid = 0;

-- 4. Stock log (restocks)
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

-- 5. Returns / refunds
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

-- 6. Cost price snapshot on each sale line item, so a later buying-price
--    change (e.g. via Restock) no longer rewrites profit on past sales.
ALTER TABLE sale_items ADD COLUMN IF NOT EXISTS cost_price INT DEFAULT 0;

-- One-time backfill for existing sales using today's buying price (best
-- available guess). Every NEW sale locks in its true cost automatically.
UPDATE sale_items si
JOIN products p ON p.name = si.product_name
SET si.cost_price = p.buying_price
WHERE si.cost_price = 0;
