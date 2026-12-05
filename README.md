# Inventory & POS — Web App

A PHP + MySQL web version of the original desktop Pharmacy Management System,
generalized for **any retail business** (not just pharmacies). All the
medicine-specific naming has been replaced with general inventory terms:

| Old (desktop) term | New (web app) term |
|---|---|
| Medicine / AddMedicine / SellMedicine | Product / Add Product / Sell Product |
| `medicine` table | `products` table |
| `appuser` table | `users` table |
| `bill` table | `sales` table |
| `system_logs` table | `activity_logs` table |
| Pharmacist role | Staff role |

Because it's a web app, your client can log in and use it from **any device**
with a browser — phone, tablet, laptop — as long as it can reach the server.

## Requirements
- PHP 8.0+ with the `pdo_mysql` extension
- MySQL 8.0.29+ / MariaDB 10.3+ (needed for the `migration.sql` upgrade path;
  a fresh install via `database.sql` works on older versions too)
- Any web server (Apache, Nginx, or PHP's built-in server for testing)

## Setup

1. **Create the database**
   Import the schema (this also creates a default admin account):
   ```bash
   mysql -u root -p < database.sql
   ```
   This creates the `inventory_pos` database with all tables and a default
   login:
   - Username: `admin`
   - Password: `admin123`

   ⚠️ **Change this password immediately after your first login** (via
   "My Profile").

2. **Configure the database connection**
   Edit `config.php` and set your MySQL host/username/password if they
   differ from the defaults (`localhost` / `root` / no password).

3. **Run the app**
   - **Local testing:** from the project folder, run:
     ```bash
     php -S localhost:8000
     ```
     then open `http://localhost:8000/login.php`.
   - **Production:** copy the whole folder to your web server's document
     root (e.g. `/var/www/html/pos/` or a subdomain), and make sure
     `config.php` points to your production database.

4. **Log in** with `admin` / `admin123`, then go to **Shop Settings** to set
   your shop's name, type, currency, contact details, etc.

## Setting up on an EXISTING install (already has data)
If you previously deployed an earlier version of this app and don't want to
lose your existing products/sales/users, run the migration script instead of
re-importing the full schema:
```bash
mysql -u root -p inventory_pos < migration.sql
```
This adds the new tables/columns (customers, returns, stock log, payment
method, credit balances) and converts the expiry date field to a proper date
column, without touching your existing records.

## Folder structure

```
config.php              → database connection settings
database.sql            → full schema + seed data
includes/                → shared PHP (auth, helpers, layout)
actions/                 → form-processing endpoints (delete, sell, etc.)
api/                     → JSON endpoints used by the POS screen's live search
assets/css/style.css     → all styling (fully responsive/mobile-friendly)
*.php (root)             → the actual pages (dashboard, products, sell, etc.)
```

## Features
- **Login / logout** with hashed passwords and activity logging
- **Role-based access**: Owner (full access), Admin (manage products, users,
  settings, logs), Staff (day-to-day sales & inventory viewing)
- **Products**: add, view/search, edit, delete, category management, low
  stock alerts, **expiry date picker** (calendar input, no manual typing)
- **Restock**: add new stock to an *existing* product (separate from "Add
  Product," which is only for brand-new items) — keeps a running restock
  history with supplier and cost per batch
- **Expiring Soon**: flags already-expired stock and stock expiring within a
  configurable window (7/14/30/60/90 days)
- **Sell Product (POS)**: live product search, cart, stock validation,
  **payment method selection** (Cash, Mobile Money, Card, or Credit),
  automatically decrements stock and records the sale
- **Customers & Credit tracking**: customer records, running balance owed,
  full credit-sale and repayment history per customer, record partial or
  full debt repayments
- **Returns / Refunds**: look up any past sale by number, return some or all
  of the items (with a reason), automatically restocks the returned items
  and logs the refund
- **Sales history & printable receipts** (now showing payment method and any
  balance owed)
- **Analytics dashboard** (Admin/Owner only) — profit/loss by day, week,
  month, year, or a custom range; revenue trend chart; best-selling and
  slow-moving products; products with zero sales in the period ("dead
  stock"); staff performance; refunds and outstanding credit for the
  period; customers owing the most; and stock data warnings (e.g. negative
  quantities). This is the go-to page for decisions like what to restock,
  discount, or stop ordering, and who still owes money.
- **User management** (Admin/Owner only)
- **Activity logs** — every login, sale, and inventory change is recorded
- **Shop settings** — shop name, type, currency, contact info shown across
  the app and on receipts
- Fully **responsive** layout — the sidebar collapses into a hamburger menu
  on phones/tablets

## Security notes for going live
- Change the default admin password right away.
- Serve the app over **HTTPS** in production.
- Consider adding rate-limiting/lockout on repeated failed logins.
- Restrict direct database access (`config.php` credentials) to a dedicated
  MySQL user with only the privileges this app needs.

## Opening the app
Put the folder in `C:\xampp\htdocs\` (rename it to anything, e.g. `mystore`) and open
`http://localhost/webapp/` — no `login.php` needed. You are sent to the login page
automatically if you are not signed in, wherever the folder is named.

## Accurate historical profit
Each sale stores the product's buying price at that moment (`sale_items.cost_price`),
so changing a buying price later (e.g. when restocking) never rewrites past profit.
Existing installs: run `migration.sql` once to add the column (old sales are
backfilled with the current buying price as a one-time best guess).
