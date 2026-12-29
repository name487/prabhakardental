# Testing report

Date: 29 December 2026. All testing used invented records in throwaway databases. No patient records ship with the application.

## Results

| What | How | Result |
|---|---|---|
| Automated tests on SQLite | 57 PHPUnit tests, final code | 57 passed |
| Automated tests on MariaDB 10.11 | Same suite | 57 passed |
| Automated tests on PostgreSQL 16 | Same suite | 57 passed |
| Whole clinic day in a real browser | Playwright, Chromium, 1366 px and tablet width, on MariaDB | Passed, no console errors |
| 12 simultaneous bookings of one slot | 12 separate processes, MariaDB and PostgreSQL | 1 booked, 11 refused, on each |
| 12 simultaneous patient numbers | Same | 12 different numbers, no gaps |
| Backup from MariaDB restored into PostgreSQL | Command line | All 306 records restored, encrypted fields readable |
| Damaged backup file | One byte changed | Refused, nothing altered |
| Administrator creation and reset | Real terminal session | Works; weak password refused |
| Docker stack | Built and started; HTTPS, redirect, sign-in, admin pages, backup, scheduler, rebuild with data kept | Passed, with the exception below |
| Known vulnerabilities | `composer audit`, `npm audit` (production packages) | None found |

After the MariaDB and PostgreSQL runs, the Excel library was replaced with a patched version. The full SQLite suite and an exported file were checked again after that.

## The browser run

Reception registers a patient, sees the duplicate warning, checks them in, records vitals, and books an appointment. The doctor sees the queue update, charts two teeth, diagnoses, plans treatment, records a session, is stopped by an allergy warning, prescribes, completes the visit, prints, and revises the prescription. Reception bills with part payment and a second payment, then contacts a follow-up. The administrator opens reports, backs up, edits a library entry and settings, and reads the audit log.

## Problems found by testing and fixed

- **Double booking on MySQL/MariaDB.** Twelve simultaneous requests all got the same slot. Fixed with READ COMMITTED isolation and re-tested.
- **Backups page failed on servers without the PHP `intl` extension.** The dependency was removed.
- **Trusted proxy setting ignored in production** once configuration was cached. Moved into configuration, with a test.
- **Re-running the seeder** could bring back library entries that had been renamed. It now loads only into a new installation.
- **Duplicate check while typing** did not run. Fixed.
- **Lists could change order on PostgreSQL** after an update. Order is now explicit.
- **Excel library** had a published advisory, in a part this application does not use. Replaced.

## Not tested

- **The Docker image exactly as shipped.** The test network blocked Debian's package server, so the image was built without the `gd`, `zip` and `pdo_pgsql` extensions. Excel export and logo printing were therefore tested outside Docker only. Export one Excel report and print one prescription with the logo after the first deployment.
- **A public HTTPS certificate.** Local certificates were used.
- **WhatsApp.** Checked against a simulated service, never Meta's real one.
- Oracle MySQL 8 (MariaDB was used), Safari, Firefox, physical tablets and printers.
- Heavy load, and an independent security test. Have one done before storing real patient data.

## Before going live

Let each person work through the [user manual](USER_MANUAL.md) with an invented patient, on the real server and printer. Then restore a backup once.

To clear the practice data afterwards, and only then, run this. It erases **everything**, including users and settings:

```bash
docker compose exec app php artisan migrate:fresh --seed --force
```
