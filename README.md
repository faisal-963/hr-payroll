# HR & Payroll

People, attendance, leave and salaries in one place: fingerprint files go in, and payslips come out. Laravel REST API with a Vue.js single-page app, in English and Arabic.

Built by **Faisal Al-Atasi**, a software engineer who builds ERP and business systems that are accurate, fast and easy to use. The company, its people and all figures in the demo are fictional.

**Stack:** PHP 8.4, Laravel, Sanctum, Vue.js + Vue Router + Tailwind CSS (Vite), mPDF, PHPUnit 12, SQLite or MySQL 8, Docker, GitHub Actions.

![A month of attendance](docs/screenshots/attendance.jpg)

| Home | Payroll of a month |
|---|---|
| ![Home](docs/screenshots/home.jpg) | ![Payroll](docs/screenshots/payroll.jpg) |
| **Recruitment** | **Payslips** |
| ![Recruitment](docs/screenshots/recruitment.jpg) | ![Payslips](docs/screenshots/payslips.jpg) |
| **Missing documents** | **Applying for a job** |
| ![Missing documents](docs/screenshots/documents.jpg) | ![The public application page](docs/screenshots/careers.jpg) |
| **Equipment: who has what** | **Lateness and absence** |
| ![Equipment](docs/screenshots/equipment.jpg) | ![Lateness and absence](docs/screenshots/punctuality.jpg) |
| **What the salaries cost, by department** | **Who joined and who left** |
| ![Payroll cost](docs/screenshots/payroll-cost.jpg) | ![Team](docs/screenshots/headcount.jpg) |
| **Leave calendar** | **Salary certificate** |
| ![Leave calendar](docs/screenshots/leave-calendar.jpg) | ![Salary certificate](docs/screenshots/certificate.jpg) |

**The same month in Arabic, right to left**

![Attendance in Arabic](docs/screenshots/attendance-ar.jpg)

## Contents

- [Features](#features)
- [Who sees what](#who-sees-what)
- [From fingerprint to payslip](#from-fingerprint-to-payslip)
- [Fingerprint files](#fingerprint-files)
- [Requests](#requests)
- [Data model](#data-model)
- [API](#api)
- [Getting started](#getting-started)
- [Tests](#tests)
- [Design decisions](#design-decisions)
- [Roadmap](#roadmap)

## Features

- **Employees** with their salary history, bank account and login. They work at the workplace, from home, or both.
- **Documents** with their scans. A checklist shows who still has to bring which required paper, and the home page warns before one expires.
- **Structure:** departments inside departments, positions with a planned number of people, and who reports to whom.
- **Recruitment** as a board per vacancy, fed by a public page where people apply without an account. "Hired" opens the form of the new employee, already filled in.
- **Attendance** of everybody as one grid per month, and day by day for each person.
- **Fingerprint files** (.dat, .txt, .csv, .xlsx) with a preview before anything is saved, and an undo after.
- **Shifts**, including night shifts, flexible hours, steps for lateness, temporary shifts for some days, and official holidays.
- **Requests** for leave, permissions (paid or unpaid), overtime, salary advances and missing fingerprints, approved by the manager or by HR.
- **Payroll** calculated from all of the above, closed month by month and marked as paid, with PDF payslips and a CSV export.
- **A check before closing:** who gets much more or less than last month and which lines made the difference, who has no bank account or no salary, and who was never present, which is often a missing fingerprint file.
- **Leave that carries over:** unused annual leave moves into the next year, up to a limit that the company sets.
- **Leave calendar:** who is away and when, one row per person and one column per day.
- **Salary certificate** as a PDF for a bank or an embassy, in Arabic or English.
- **Equipment** of the company: who has it, since when, and everybody who had it before. The home page says what is still with people who leave.
- **Reports:** lateness and absence by person and by day of the week, payroll cost by department compared with the month before, who joined and left with the turnover of the year, leave balances and advances. Each new one can be exported to Excel.
- **Company policies** that everybody can read and HR can change.
- **Self-service:** employees see their own attendance, leave balance, requests and payslips.
- **Arabic and English**, with full right-to-left layout, light and dark themes, a phone layout and a quick finder (Ctrl+K).

## Who sees what

| | Own file and payslips | Attendance of others | Decides on | Salaries, documents, settings |
|---|---|---|---|---|
| Employee | yes | no | nothing | own only, also their equipment |
| Manager | yes | everybody below them, at any depth | their leave, permissions, overtime and missing fingerprints | own only |
| HR | yes | everybody | everything, including advances | everything |

- *Manager* is not a role that somebody has to assign. Whoever has people below them in the structure is one.
- Nobody decides on their own request, HR included.
- The vacancies and the application form are the only part that is open without signing in. Applications are limited per minute, and a hidden field stops simple robots.
- A record you may not see answers `404`, not `403`, so the API never confirms that it exists.

## From fingerprint to payslip

**A day** (`DayCalculator`): the first fingerprint is the arrival, the last one the departure.

- Within the grace time nobody is late. After it, the whole delay counts, or what the steps of the shift say ("more than 30 minutes late: one hour").
- In a flexible shift only the total time counts, not when somebody came.
- Time covered by an approved permission is neither late nor early. If the permission is unpaid, it is taken off the salary as such.
- Overtime is paid only if it was approved *and* really worked: the smaller of the two.
- Whoever works from home is not absent without a fingerprint. In a hybrid week, the days in the office count like everybody else's.
- A single fingerprint is not an absence. The day is marked for correction and paid in full until somebody corrects it.

**A month** (`PayrollCalculator`): with *day* = basic salary ÷ 30 and *minute* = day ÷ the working minutes of the shift:

| Earnings | Deductions |
|---|---|
| Basic salary and allowances, by calendar days if somebody joined or left during the month | Absence and unpaid leave × *day* |
| Approved overtime × *minute* × 1.5 | Lateness, leaving early and unpaid permissions × *minute* |
| Work on days off × *minute* × 2 | Insurance, a percentage of the basic salary |
| Bonuses, as an amount or as working hours | Deductions, likewise, and the instalment of an advance |

The 30 days, the rates and the percentage are settings. Everything is computed in integer cents, and each line is rounded once, so the lines always add up to the total.

**The check before closing** (`PayrollCheck`) compares each payslip with the one of the month before. From a difference of 10% on it names the three lines that changed most, for example *+16%: Bonus +150.00*. A net pay below zero blocks the closing; everything else is only a hint, because a bonus or an unpaid leave can be right.

**Closing a month** stores the payslips and lets employees see them. Whatever they were calculated from is locked from then on: fingerprints, requests, salaries and adjustments of that month answer `409`. Months close in order, and only the last one can be reopened, as long as it is not marked as paid.

## Fingerprint files

Every device writes its own kind of file, so the import looks at the content instead of asking for a template:

- Columns are found by their header, in English or Arabic. Without a header, the first cell is the person's number and the first date and time after it are the moment.
- `03/04/2026` can be March or April. If another date in the file settles it (`25/04`), that is used. If none does, the screen asks.
- The preview says what is new, what was already saved, which numbers belong to nobody, and which lines could not be read.
- Adding the same file twice changes nothing, and undo removes exactly what the file added.

## Requests

```mermaid
stateDiagram-v2
    [*] --> pending: sent by the employee, or by HR for them
    pending --> approved
    pending --> rejected: with an optional reason
    pending --> cancelled: by the employee
    approved --> cancelled: by HR, while the month is open
```

- A leave counts only the working days of the person's own shift, without holidays. If a holiday is added or the shift changes later, the days are counted again.
- What is left of the annual leave at the end of a year moves into the next one, up to the limit in the settings (0 = nothing moves). It is calculated, never stored, so a leave that is corrected later is right everywhere. Days that were already planned in the next year cannot be taken in this one as well.
- Annual leave cannot exceed the balance, and two leaves of one person cannot overlap.
- An approved request for a missing fingerprint adds it to the attendance. Cancelling the request takes it out again.
- An advance is paid back in instalments, one per payroll. When it does not divide evenly, no cent is lost.
- Each request in the API carries a `can` object for the current user. The UI shows its buttons from that and never repeats the rules.

## Data model

```mermaid
erDiagram
    departments ||--o{ departments : "contains"
    departments ||--o{ positions : ""
    positions ||--o{ employees : ""
    positions ||--o{ vacancies : ""
    vacancies ||--o{ candidates : ""
    candidates |o--o| employees : "hired as"
    employees ||--o{ employees : "manages"
    employees |o--o| users : "account"
    employees ||--o{ salaries : "from a month on"
    employees ||--o{ documents : ""
    document_types ||--o{ documents : ""
    employees ||--o{ punches : ""
    employees ||--o{ requests : ""
    employees ||--o{ adjustments : ""
    equipment ||--o{ handovers : ""
    employees ||--o{ handovers : "has, until returned"
    shifts ||--o{ employees : "usual"
    shifts ||--o{ shift_assignments : "for some days"
    employees ||--o{ shift_assignments : ""
    punch_imports |o--o{ punches : ""
    payrolls ||--|{ payslips : ""
    employees ||--o{ payslips : ""
```

`holidays`, `policies` and `settings` stand on their own.

## API

The map of the code is in [docs/architecture.md](docs/architecture.md). All paths start with `/api`. *HR* marks what only HR may call.

| Area | Endpoints |
|---|---|
| Without signing in | `GET /careers`, `POST /careers/{vacancy}` |
| Auth | `POST /login`, `POST /logout`, `GET /me`, `GET /dashboard` |
| Employees | `GET /employees`, `GET /employees/{id}?year=` (the year of the leave balance); HR: `POST`, `PUT`, `DELETE`, plus `/account`, `/salary`, `/salary-certificate` and `/documents` |
| Documents | `GET /documents/{id}/file`; HR: `POST`, `DELETE /documents/{id}`, `GET /documents/checklist`, `/document-types` |
| Attendance | `GET /attendance?month=`, `GET /employees/{id}/attendance?month=`; HR: `POST`, `DELETE /punches` |
| Fingerprint files (HR) | `POST /punch-imports/preview`, `GET`, `POST`, `DELETE /punch-imports` |
| Requests | `GET`, `POST /requests`, `GET /requests/count`, `POST /requests/{id}/approve`, `reject`, `cancel` |
| Schedule | `GET /holidays`; HR: `/holidays`, `/shifts`, `/shift-assignments` |
| Structure (HR) | `GET /structure`, and `POST`, `PUT`, `DELETE` on `/departments` and `/positions` |
| Recruitment (HR) | `/vacancies`, `/vacancies/{id}/candidates`, `/candidates/{id}`, plus `/stage`, `/hire` and `/cv` |
| Policies and reports | `GET /policies`, `GET /reports/leave?year=`, `GET /reports/leave-calendar?month=`, `GET /reports/punctuality?month=`; HR: `POST`, `PUT`, `DELETE /policies`, `GET /reports/advances?month=`, `/reports/payroll-cost?month=`, `/reports/headcount` |
| Equipment (HR) | `GET`, `POST`, `PUT`, `DELETE /equipment`, `POST /equipment/{id}/hand-over`, `…/take-back` |
| Payroll (HR) | `GET /payrolls`, `GET /payrolls/{month}` (with `check` when it can be closed), `POST …/close`, `…/reopen`, `PUT …/paid`, `GET …/export`, `/adjustments`, `/settings` |
| Payslips | `GET /payslips`, `GET /payslips/{id}`, `GET /payslips/{id}/pdf` |

**Language:** send `Accept-Language: ar` to get validation errors, refusals and the PDF in Arabic; anything else is answered in English. Codes and stored data are never translated.

## Getting started

### Local (SQLite)

Requirements: PHP 8.4.1+ with `pdo_sqlite`, `gd` and `zip`, Composer 2, Node 22.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Open <http://localhost:8000> and pick a person on the login page. The password is `password` for all of them:

| Account | Who |
|---|---|
| `hr@example.com` | HR: sees and manages everything |
| `manager@example.com` | Production manager with two teams below |
| `employee@example.com` | Technician: sees only their own file |

Three things to try as HR:

1. Import `storage/app/private/demo/attlog-warehouse.dat` under *Fingerprint files*. The seeder writes it with the days that two people in the warehouse are missing.
2. Open *Payroll*, see what the check says about last month, and close it.
3. Move a candidate to *Hired* under *Recruitment*.

To start again with fresh demo data at any time: `composer demo`. It empties the database first.

### Docker (MySQL 8)

```bash
npm install && npm run build   # the image has no Node.js; the project folder is mounted
docker compose up --build
```

The app runs on <http://localhost:8000> and MySQL on port 3309. Migrations and demo data are applied on the first start.

`APP_TIMEZONE` in `.env` decides when a day starts.

## Tests

```bash
php artisan test
```

The suite runs on in-memory SQLite; GitHub Actions is set up to run it on MySQL 8 as well. The calculators are tested on their own with hand-computed days and payslips. The feature tests cover access for every role, the rules of each kind of request, closed months, and files in every format the import reads. `LocalizationTest` checks the Arabic answers and that both language files match; `npm run check:i18n` does the same for the interface.

## Design decisions

- **An open month is never stored.** Its payslips are calculated from the current data whenever somebody looks, so there is no "recalculate" button to forget. Closing stores them.
- **The calculators know no database.** They take numbers and return numbers, so each rule is a small test, and a night shift is just an end time above 24 hours.
- **Closed means closed.** One class, `PayrollLock`, guards everything a payslip depends on. A payslip also keeps its own copy of the name, position and department, so an old one never changes.
- **Salaries are a history.** A raise is a new row that starts in a month. The payroll of an older month still finds the salary that applied then.
- **Nothing is guessed silently.** An ambiguous date order, an unknown number or a missing fingerprint is shown to a person, because a wrong guess here is wrong money.
- **No spreadsheet library.** An .xlsx file is a zip of XML files and the import needs the cells of one sheet, so a small reader is enough.
- **mPDF, not DomPDF,** draws the payslips: DomPDF cannot join Arabic letters or lay a page out from right to left.
- **Lazy loading is an error outside production**, so a missing eager load shows up in development and not as a slow page.

## Roadmap

- Reading fingerprints directly from the device over the network.
- An email when a request is decided and when a payslip is ready.

## License

Copyright (c) 2026 Faisal Al-Atasi. [All rights reserved](LICENSE): the code is here to read, not to reuse. The IBM Plex fonts in `resources/fonts` have their own license, in the same folder.
