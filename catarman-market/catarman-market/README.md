# Catarman Public Market Space Rental Monitoring System
PHP 8 · MySQL · Bootstrap 5 · JavaScript

## Setup (XAMPP / Laragon / any PHP + MySQL host)
1. Copy this folder into `htdocs` (XAMPP) or `www` (Laragon).
2. Import `schema.sql` in phpMyAdmin (creates the `catarman_market` database, tables and 6 sample stalls).
3. Edit DB credentials in `config.php` if needed.
4. Open `http://localhost/catarman-market/login.php`. First login: **admin / admin123** (created automatically). Change it right away.

## Modules
Dashboard · Stalls · Vendors · Leases (start/end; stall status updates itself) · Payments (with printable receipt) · Monthly report (paid / unpaid, printable).
Security: PDO prepared statements, password_hash, CSRF tokens, output escaping, admin-only deletes.

## Git workflow
    git init && git add . && git commit -m "Initial commit"
    git branch -M main
    git remote add origin https://github.com/<you>/catarman-market.git
    git push -u origin main
Work on feature branches (`feature/payments`), open a pull request, merge into `main`.
