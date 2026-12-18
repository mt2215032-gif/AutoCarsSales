# AutoCarsSales
A car rental management system built with PHP and MySQL — customers search the fleet by any specification and reserve a car from any office worldwide, while staff manage vehicles, bookings, payments and reports from an admin desk.

## Features

**Customers**
- Search the fleet by keyword, make, category, transmission, fuel, seats, doors, year, price, colour, mileage, country or office
- Filter by pickup/return dates — only cars free for the whole period are shown, with the total price
- Reserve a car from its office and return it to **any** office worldwide (one-way fee applies)
- Live price estimate, double-booking protection, and "My bookings" with online cancellation

**Admin desk** (`/admin`, staff and admin roles)
- Dashboard: fleet size, pending bookings, cars out today, monthly revenue, outstanding balance, upcoming pickups and returns
- Vehicles: add, edit, filter, retire or delete cars
- Bookings: filter/search, confirm → hand over → complete (the car moves to its return office and the odometer is updated), cancel, notes
- Payments: record card/cash/bank-transfer payments per booking, filter by period and method, export CSV
- Reports: revenue by month and office, fleet utilisation by category, bookings by status, top cars, outstanding balances
- Offices and customers / user roles (admin only)

Security: PDO prepared statements everywhere, `password_hash` passwords, CSRF tokens on every form, escaped output, role checks on every admin page.

## Quick start with Docker

```bash
docker compose up --build
```

Open http://localhost:8080. The database is created and seeded automatically.

## Manual setup (PHP 8.1+ and MySQL 8 / MariaDB 10.5+)

```bash
mysql -u root -p < database/schema.sql
mysql -u root -p autocarssales < database/seed.sql
DB_USER=root DB_PASS=yourpassword php -S localhost:8000
```

On Apache/XAMPP/WAMP, copy the folder into your web root and set the database credentials in `config.php` (or as environment variables). The app works from the web root or from a subfolder.

## Demo accounts

| Role     | Email                      | Password      |
|----------|----------------------------|---------------|
| Admin    | admin@autocarssales.test   | `admin123`    |
| Staff    | staff@autocarssales.test   | `staff123`    |
| Customer | jane@example.com           | `customer123` |

Change these passwords before using the system for real.

## Configuration

All settings live in `config.php` and can be overridden with environment variables:

| Variable | Default | Purpose |
|----------|---------|---------|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | `127.0.0.1`, `3306`, `autocarssales`, `root`, *(empty)* | MySQL connection |
| `DB_DSN` | built from the above | Full PDO DSN override |
| `CURRENCY` | `$` | Currency symbol |
| `ONE_WAY_FEE` | `75` | Fee when returning to a different office |
| `BASE_URL` | auto-detected | URL path if served from a subfolder |

## Project structure

```
index.php          Search the fleet
car.php            Car details and reservation form
reserve.php        Creates a reservation (with availability check)
bookings.php       Customer's bookings and cancellation
locations.php      Office list
login.php / register.php / logout.php
admin/             Dashboard, cars, bookings, payments, reports, offices, customers
includes/          Bootstrap (DB, auth, CSRF, helpers), header, footer
assets/css/        Stylesheet
database/          schema.sql and seed.sql
```
