# Maseno SmartMarket — Smart Online Marketplace System

Web-based digital marketplace prototype for **Maseno University** students, student entrepreneurs, and surrounding local traders (School of Computing and Informatics — Group IT Project).

## Features Implemented
- **Role-Based Access Control**: Buyer, Seller, and Administrator accounts with secure `password_hash()` / `password_verify()` authentication and CSRF protection.
- **Marketplace Catalog & Filtering**: Browse by Maseno categories (Books & Textbooks, Electronics, Hostel & Furniture, Fashion, Food & Commodities, Stationery, Services & Accommodation), search by keyword, filter by campus zone (`Siriba Campus`, `College Campus`, `Nyawita`, `Mabungo`, `Tsunami Area`, `Main Gate / Student Center`, `Maseno Town`), price range (KES), condition, and availability.
- **Seller Hub**: Create, edit, and remove listings, upload product photos (with MIME & size validation), and update listing status (`available`, `reserved`, `sold`).
- **Item-Specific Enquiries & Messaging**: Buyers can submit enquiries directly from any product page and continue threaded conversations with sellers.
- **Trust & Admin Moderation**: Verified seller badges, campus safety guidelines, suspicious listing reporting, and an administrator moderation panel for reports, listings, users, and categories.
- **JSON API**: `public/api/listings.php` exposes filtered active listings as JSON.

## Quick Start (Zero-Config SQLite)
Run from the project folder in PowerShell:
```powershell
.\start.ps1
```
Then open: `http://127.0.0.1:8080`

On first load, `database/maseno_marketplace.sqlite` is automatically created and seeded with realistic Maseno sample data.

### Demo Accounts (Password: `Password123!`)
- **Buyer**: `caleb.buyer@maseno.ac.ke`
- **Seller**: `samson.seller@maseno.ac.ke`
- **Admin**: `admin@maseno.ac.ke`

## Using MySQL (XAMPP / Apache / MySQL 8)
1. Import `database/schema.mysql.sql` into MySQL.
2. Set environment variables (or edit `config/config.php`):
   - `MSM_DB_DRIVER=mysql`
   - `MSM_DB_HOST=127.0.0.1`
   - `MSM_DB_NAME=maseno_marketplace`
   - `MSM_DB_USER=root`
   - `MSM_DB_PASS=your_password`
3. Optionally run `database/seed.php` to populate sample data.

## Running Automated Tests
```powershell
php -c .\php.ini .\tests\run_tests.php
```
