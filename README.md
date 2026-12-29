# Dental Clinic Management System

A web application for a single-doctor dental clinic: patient registration, queue, appointments, dental chart, diagnosis, treatment plans, prescriptions, follow-ups, billing, reports, audit log and encrypted backups. Built with Laravel 13, Blade, Alpine.js and Tailwind.

| Document | For |
|---|---|
| [Deployment](docs/DEPLOYMENT.md) | Putting it on a server, first administrator, upgrades |
| [Backup and restore](docs/BACKUP_AND_RESTORE.md) | Nightly backups, restoring, moving server |
| [User manual](docs/USER_MANUAL.md) | Reception, doctor and administrator |
| [Database schema](docs/DATABASE_SCHEMA.md) | Every table and column |
| [Assumptions, security and privacy](docs/ASSUMPTIONS_AND_PRIVACY.md) | Decisions made, and what the clinic must still do |
| [Testing report](docs/TESTING_REPORT.md) | What was tested, and what was not |

## Run it on a development machine

Needs PHP 8.3 (with sqlite, gd, zip and sodium), Composer and Node 22.

```bash
touch database/database.sqlite && composer setup
```

```bash
php artisan db:seed && php artisan clinic:create-admin
```

```bash
composer dev
```

SQLite is for development only. Run a real clinic on MariaDB, MySQL or PostgreSQL.

## Tests

```bash
php artisan test
```

## Where things are

- `app/Services`: the rules (booking, consultation, prescription, billing, backup, reports)
- `app/Http/Controllers`: thin request handling; `Admin/` holds administrator screens
- `app/Enums/Role.php`: what each role may do
- `config/clinic.php`: first-run values; administrators change them on screen afterwards
- `database/seeders/LibrarySeeder.php`: starter lists of diagnoses, treatments and medicines. It contains no patients or users.
