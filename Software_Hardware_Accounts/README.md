# Project Center Accounts (stage 1 build)

## Run locally (PHP 8.2+, MySQL/MariaDB, pdo_mysql)
1. `mysql -u root -p < database/accounts_database.sql`
2. Set DB_HOST, DB_USER, DB_PASS environment variables.
3. `php setup.php` to create your administrator. No default password is shipped.
4. `php -S localhost:8000` and open http://localhost:8000
Bootstrap CSS loads from a CDN. The built-in server is for local use only; on Apache, block web access to config/, includes/ and database/.

## Relationships and flow
Projects have many incomes and bills (project is optional). A bill has many items and payments.
Every posting creates one financial_transaction with balanced journal_lines:
income: Dr Cash/Bank, Cr Income. Bill: Dr Expense, Cr Payables. Payment: Dr Payables, Cr Cash/Bank.

## Done
Login, roles, CSRF, projects, income and receipts, multi-item bills, partial payments, basic dashboard.

## Not done yet
Advance and loan screens (tables exist), balance sheet and reports, PDF/Excel/CSV export, charts,
user management, opening balances, editing/reversing income and bills, pagination, Bootstrap Icons,
sidebar, seed data.
