# Inventory Management System

A small PHP and MySQL coursework project for managing product stock, categories, suppliers, sales, and user accounts. It uses plain PHP pages grouped by feature instead of a full MVC framework.

## Setup with XAMPP

1. Copy this folder into `C:\xampp\htdocs\InventoryMS`.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin and import `database.sql` for a fresh database. If you already have the earlier project database, import `upgrade.sql` once instead.
4. Check the database login in `config/db.php` (the default XAMPP root account has an empty password).
5. Visit `http://localhost/InventoryMS/auth/register.php` and create the first administrator account.
6. Sign in at `http://localhost/InventoryMS/auth/login.php`.

The first registered account is assigned administrator access by the registration page. Later registrations are disabled.

## Main features

- Registration and login with hashed passwords, remembered username cookie, session protection, and five-minute inactivity timeout.
- Category, product, and supplier add/edit/delete pages.
- Set a product cost and selling price, and record a sale for one product; stock is reduced.
- Record full, partial, or no payment, then add later customer payments from Sales History.
- Dashboard shows sales revenue, cash received, outstanding customer balances, and gross profit.
- Administrators can add, edit, and delete staff accounts from Users.
- Reports can be filtered by date range and show sales, received amounts, balances, and gross profit.
- Reports can be downloaded as a CSV file for the selected date range.
- Dashboard charts compare the last seven days of revenue and profit and show stock by category.
- Dashboard counts and recent inventory information.

## Database

`database.sql` creates the six tables used by the project: users, categories, suppliers, products, sales, and sale_details. Sales currently support one product line per sale to keep the coursework implementation easy to follow. Gross profit is selling revenue minus the product cost saved when that sale was made. Earlier sales did not store product cost, so `upgrade.sql` marks their historical profit as zero rather than guessing.
