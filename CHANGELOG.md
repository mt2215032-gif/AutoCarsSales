# Changelog

## Backup

The project as it was before these changes is commit `2cdb145` on `main`. To get it back:

    git checkout 2cdb145

## December 2026 — match the assignment and simplify

### Files merged

None. Every remaining file has its own job (one page per file, plus the shared `includes/` files). Merging pages would make them longer, not simpler.

### Files simplified

| File | Change | Why |
|------|--------|-----|
| `admin/reports.php` | Rewritten. It now has exactly the four reports from the assignment: reservations in a period (with all car and customer information), the status of all cars on a given day, all reservations of one customer (with customer information, car model and plate), and daily payments in a period. | The old page had six reports the assignment does not ask for (revenue by month and by office, fleet utilisation, bookings by status, top cars, outstanding balances), and it was missing "status of all cars on a specific day". The utilisation report also needed the most complicated PHP in the project. The new page is about the same length, but each report is one plain SQL query. |
| `assets/css/style.css` | Removed the eight unused `.cat-*` classes and added `.badge-rented`. | The `.cat-*` classes were not used anywhere. The car status report needs a colour for "rented". |

All other files were already rewritten in plain style in the previous round (no comments, plain loops, simple SQL), so they were left alone.

### Removed

| File or code | Why |
|--------------|-----|
| Old reports: revenue by month, revenue by office, fleet utilisation, bookings by status, top 10 cars, outstanding balances | Not required by the assignment. The dashboard still shows this month's revenue and the total outstanding balance. |
| `.cat-economy`, `.cat-compact`, `.cat-sedan`, `.cat-suv`, `.cat-luxury`, `.cat-sports`, `.cat-van`, `.cat-electric` in the CSS | Never used |
| `docs/AutoCarsSales-Documentation.pdf` | Replaced by `docs/AutoCarsSales-Technical-Report.pdf` |

### Added

- `.badge-rented` in the CSS
- `CarRental_COMPLETE_SOURCE_CODE.txt`, the complete source code of every file in one text document
- The technical report now describes the four required reports and has a new screenshot of them

### Was any functionality affected?

- **Customer site:** no change.
- **Admin desk:** only the Reports page changed (see above). Dashboard, vehicles, bookings, payments, CSV export, offices and customers work exactly as before.
- **Database:** no change to tables, keys or constraints.
- **Security:** no change. Prepared statements, password hashing, CSRF tokens and role checks are all still in place.

### Verified

Everything below was run twice: on PHP 8.3 with a SQLite copy of the schema, and again on MariaDB 10.11 (MySQL-compatible) using the real `database/schema.sql` and `database/seed.sql`.

- `php -l` on all 19 PHP files: no errors
- The database connection works and every page loads; the server log has no warnings
- Registration, then sign-in for customer, staff and admin, and sign-out
- Search filters (category, fuel, country) and date availability
- Reservation (correct total with the one-way fee) and refusal of a double booking
- Booking workflow, pick-up and return: pending → confirmed → active → completed. A skipped step is refused. On return the car moves to the return office and its mileage is updated.
- Recording a payment and exporting the CSV
- Adding a car (a duplicate plate is refused) and adding an office
- Access control: a customer gets 403 on the admin desk; staff get 403 when deleting a payment
- All four reports return the expected rows for the demo data
- Two customers booking the same car and dates at the same moment (MariaDB, 5 rounds): exactly one booking is saved each time

### Still needs manual testing

- Clicking through the site in a browser on your own XAMPP or Docker setup
- Oracle MySQL 8 itself. The tests ran on MariaDB 10.11, which uses the same SQL for everything in this project.
