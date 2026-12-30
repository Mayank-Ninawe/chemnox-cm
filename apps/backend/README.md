# Chemnox backend

Laravel 12 / Bagisto 2.4, PHP 8.3, MySQL 8.

One application serves everything: the storefront (`/`), admin panel (`/admin`), dealer portal (`/dealer`) and mobile API (`/api/v1`). The same code also runs the queue worker and the scheduler.

- `packages/Webkul/`: all features. Chemnox additions are Attendance, Dealer, Expense, FieldForceReports, MobileApi, OrderApproval, PaymentCollection, ProductTraceability, ShopManagement and TaskManagement.
- `app/`: catalogue import from chemnox.in and the Dollar Connect stock sync.
- `public/`: web root.
- `AGENTS.md`, `CLAUDE.md`: architecture and coding rules.

Run it with Docker from the [repository root](../../README.md), or directly from this folder:

```bash
composer install
cp .env.example .env      # then set the DB_ values
php artisan bagisto:install   # new databases only: this wipes the database
php artisan serve
```

`bagisto:install` creates a public default login or asks for one, and sends the admin name, email and domain to updates.bagisto.com. The Docker setup does neither.

Tests: `vendor/bin/pest`. Use a separate test database.
