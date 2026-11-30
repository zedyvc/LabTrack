# LabTrack

A web-based Equipment Inventory, Maintenance Monitoring, and Laboratory Booking System for the SHS Computer Laboratory of Doña Carmen Denia National High School.

Built with Laravel 12, Blade, Bootstrap 5, JavaScript, Chart.js, and SQLite. All front-end libraries are stored in `public/vendor`, so the system works on the school network without internet access.

## Features

| Module | What it does |
|---|---|
| Login and roles | Sign in with a username or email. Three roles: **Administrator**, **Laboratory Custodian**, and **Reporter** (student or teacher). Inactive accounts cannot sign in. Accounts created or reset by the administrator get a temporary password that must be changed at the first sign-in. |
| Colour theme | Green and gold colours taken from the school seal. **Light**, **Dark**, or **Same as device**, chosen from the top bar (or Account Settings) and remembered on each computer. |
| Equipment inventory | Add, edit, search, filter, archive, and restore equipment. Property-office details (accountable person, acquisition cost, supplier, warranty), the laboratory, and **workstation grouping** (monitor, keyboard, mouse under their PC). Archiving records the reason, date, and reference number (e.g. IIRUP). Each unit has a details page with a QR code, **Last used by**, usage, maintenance, issue, and preventive history, and (for the admin) its change history. |
| QR labels | Print a sheet of QR labels for the current list or a single unit. Scanning a label opens the unit's page. |
| Bulk import | CSV or XLSX following the downloadable template (now with optional property-office columns). A row-by-row preview flags duplicates and invalid values before anything is saved. |
| Issue reporting | Report a problem with a priority (Low to Urgent) and optional photo. Ticking **The unit cannot be used** marks it Defective so it is not assigned to students. Each report has a **conversation** between the reporter and the staff. Reporters see only their own reports. |
| Maintenance | Tasks move through Pending, Scheduled, In Progress, and Completed, with priority, outside technician, parts used, and cost. Overdue tasks are flagged. An issue cannot be marked Resolved while a linked task is still open; completing the last task resolves it automatically. |
| Preventive schedule | Recurring cleaning, update, and inspection tasks with reminders. **Done** records the date and notes in a **completion log** (on time or late). |
| Lab booking | Bookings with student names and optional PC per student, Time In/Out, overstay alerts, capacity check, Cancelled/No-show. **Weekly repeat** for regular classes (clashing weeks are skipped and listed). **Class lists** fill the student names in one click. **Lab closures** (holidays, exams) block bookings. More than one **laboratory** is supported. |
| Booking requests | Teachers request the lab from the schedule page; the custodian approves or declines with a reason. |
| Notifications | Bell icon with in-app notifications: new issues and requests for staff, status changes and replies for reporters, task assignments. |
| Downloads | Every list (Inventory, Issues, Maintenance, Preventive schedule and log, Lab booking, Activity log) has a **Download** button for **PDF** or **CSV**, using the filters on that page plus an optional date range. |
| Insights | Issues and repairs per month, units with the most issues, average repair time, repair cost, lab hours by section and teacher, preventive on-time rate. |
| Administration | Access Control (accounts and role permissions), **Activity Log** (who changed what and when), **Recycle Bin** (restore or permanently delete removed records), **Labs & Backup** (laboratories and a one-click backup ZIP). |

## Requirements

- PHP 8.2 or later with `pdo_sqlite`, `zip`, `xml`, `mbstring`, and `fileinfo` (XAMPP's PHP works)
- Composer 2
- A modern browser

> The `gd` extension is **not** required. `composer.json` declares it under `config.platform` so that Laravel Excel installs without it. Reading and writing spreadsheets does not use GD.

## Installation

```bash
composer install
copy .env.example .env          # Linux/macOS: cp .env.example .env
php artisan key:generate
# create the database file (empty): database/database.sqlite
php artisan migrate --seed --force   # demo data, or see "Production" below
php artisan serve
```

Open <http://127.0.0.1:8000>.

`APP_TIMEZONE=Asia/Manila` is set in `.env`, so Time In, Time Out, and overstay use Philippine time.

`.env.example` ships with production settings (`APP_ENV=production`, `APP_DEBUG=false`), so error pages never show code or settings. While developing, set `APP_DEBUG=true` in your own `.env`.

**Upgrading an existing installation:** run `php artisan migrate --force`. Existing data is kept; equipment and bookings are placed in the main laboratory.

To let other computers on the school network open the system, run `php artisan serve --host=0.0.0.0 --port=8000` and browse to `http://<this-PC's-IP>:8000`. Print QR labels from that network address (or set `LABTRACK_PUBLIC_URL` in `.env`) so phones can open the links.

### Demo accounts (all passwords: `password`)

| Username | Role |
|---|---|
| `admin` | Administrator (Maria Reyes) |
| `custodian` | Laboratory Custodian (Jose Dela Cruz) |
| `student` | Reporter – student (Ana Cruz) |
| `teacher` | Reporter – teacher (Liza Santos) |
| `marklee` | Inactive account (login refused) |

### Production (clean start)

```bash
php artisan migrate:fresh --force
php artisan db:seed --class=ProductionSeeder --force
```

This creates one account, **admin / ChangeMe123!**. The system asks for a new password at the first sign-in. Then import the existing inventory with **Inventory → Import**, and add class lists under **Class Lists**.

**Backup:** Administration → **Labs & Backup** → *Download backup now* gives a ZIP with the database and all issue photos (instructions for restoring are inside the ZIP). Make one at least once a week and keep it off this computer.

## Tests

```bash
php artisan test
```

65 automated feature tests cover the manuscript's test cases TC-01 to TC-29, plus: login and roles, forced password change, ownership of reports, archive rules, booking conflicts, back-to-back and cancelled slots, capacity, Working-only PC assignment, Time In and Time Out, overstay, last used by, import validation, PDF/CSV downloads, activity log, recycle bin, comments and notifications, teacher requests, lab closures, weekly series, class lists, multiple labs, QR labels, overdue tasks, and a smoke test of every page for each role.

## Where things are

| Path | What it contains |
|---|---|
| `app/Http/Requests/StoreLabBookingRequest.php` | Booking rules: end after start, overlap check, capacity, Working units only |
| `app/Models/LabBooking.php` | `scopeOverlapping` (per lab), `scopeOverstaying` (portable SQL), overstay minutes |
| `app/Http/Controllers/ExportController.php` | PDF and CSV downloads for every list |
| `app/Models/Concerns/RecordsActivity.php` | Writes the activity log for every model change |
| `app/Support/Notify.php`, `app/Notifications/LabTrackNotice.php` | In-app notifications |
| `public/css/app.css` | Theme colour tokens for light and dark mode |
| `app/Http/Controllers/LabBookingController.php` | Time In, Time Out (saves `overstay_minutes`), Cancel, No-show |
| `app/Models/Equipment.php` | `lastUse()`, `usageHistory()` |
| `app/Services/EquipmentImportService.php` | Spreadsheet parsing and per-row validation |
| `app/Support/Permissions.php` | Modules and default role permissions (Table 4) |
| `database/migrations/2026_01_01_000100_create_labtrack_tables.php` | All tables in the data dictionary |
| `database/migrations/2026_11_30_000100_labtrack_enhancements.php` | Version 2 tables and columns (labs, closures, class lists, logs, notifications…) |
