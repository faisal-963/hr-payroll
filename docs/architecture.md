# Map of the code

Where everything is, and the few rules that hold it together. What the app does and how a payslip is calculated is in the [README](../README.md).

## A request, from top to bottom

`routes/api.php` (everything in the `can:hr` group is only for HR) → a thin controller in `app/Http/Controllers/Api` → a Form Request that checks the input → a service that does the work → JSON.

## Feature by feature

| Feature | Server (`app`) | Screen (`resources/js`) | Tests (`tests/Feature`) |
|---|---|---|---|
| Who sees whom | `Models/Employee::scopeVisibleTo`, the `see` gate | `auth.js`, `router.js` | `AccessTest` |
| Employees, salaries, accounts | `Services/EmployeeService` | `pages/EmployeesPage`, `EmployeePage`, `components/employee/` | `EmployeeTest` |
| Documents | `Services/DocumentService` | `pages/DocumentsPage` | `EmployeeTest` |
| Equipment | `Services/EquipmentService`, `Models/Handover` | `pages/EquipmentPage`, `components/employee/EmployeeEquipment` | `EquipmentTest` |
| One day of attendance | `Services/Attendance/DayCalculator` | `components/employee/EmployeeAttendance` | `Unit/DayCalculatorTest` |
| Attendance of many people | `Services/Attendance/AttendanceService` (gives an `AttendanceSheet` per person) | `pages/AttendancePage` | `AttendanceTest` |
| Fingerprint files | `Services/Imports/` | `pages/ImportsPage` | `Unit/PunchFileParserTest`, `AttendanceTest` |
| Requests, leave balance | `Services/Requests/` | `pages/RequestsPage`, `requests.js` | `StaffRequestTest` |
| Payroll | `Services/Payroll/` | `pages/PayrollPage`, `components/payroll/` | `Unit/PayrollCalculatorTest`, `PayrollTest` |
| Check before closing | `Services/Payroll/PayrollCheck` | `components/payroll/PayrollCheck` | `Unit/PayrollCheckTest`, `PayrollTest` |
| Payslip and certificate as PDF | `Support/Pdf`, `resources/views/pdf/` | `pages/PayslipsPage`, `components/employee/SalaryCertificate` | `PayrollTest`, `SalaryCertificateTest` |
| Lateness and absence, payroll cost, team | `Services/Reports/`, one class each | `components/reports/` | `CompanyReportsTest` |
| Leave calendar | `LeaveCalendarController` | `components/reports/LeaveCalendar` | `LeaveCalendarTest` |
| Recruitment | `Services/Recruitment/` | `pages/RecruitmentPage`, `VacancyPage`, `CareersPage` | `EmployeeTest` |

## Rules

- **The calculators know no database.** `DayCalculator` and `PayrollCalculator` take numbers and return numbers, `PayrollCheck` takes payslips and returns findings.
- **The leave balance is never stored.** `LeaveBalance` works out the years one after the other, starting with the year of the first payroll. A new leave is checked against `free()`, which also keeps the days that next year has already used.
- **An open month is never stored.** `PayrollService::preview()` works it out each time, and closing stores the payslips.
- **Closed means closed.** Whatever a payslip depends on asks `PayrollLock` before it changes.
- **Every list of people starts with `visibleTo($user)`.** A new route that is not only for HR has to be added to the list in `AccessTest`, on purpose.
- **Money** is an integer in cents (`Support/Money`), a month is `"2026-12"` (`Support/Month`), a day is cast with `Casts/Day`, a time is minutes after midnight (`Support/Clock`).
- **Equipment is with one person at a time.** The handover without a `returned_on` says who has it. An employee with handovers cannot be deleted.
- The cost of a month is what the company pays: the net salaries plus the insurance and the advances that were held back.

## How to add a report

1. A class in `Services/Reports/`, a method in `ReportController`, a route: in the `can:hr` group if it is about money or the whole company.
2. A component in `resources/js/components/reports/` that uses `useResource` and `ReportPanel` (`ColumnBars` draws upright bars), and one line in `pages/ReportsPage.vue`.
3. Texts in `resources/js/messages/en.js` and `ar.js`.
4. A test with figures worked out by hand. `HrTestCase` has a small company to work with.

## Screen

`api.js` talks to the server, `auth.js` holds the token and the user, `labels.js` turns codes into words and colours, `format.js` writes dates, months and durations, `csv.js` makes the Excel files. `composables/` has the repeated work: `useList` for tables, `useResource` for one record or report, `useForm` for forms, `useNewForm` for dialogs that open with `?new=1`. `kit/` and `resources/css/kit.css` are shared with my other projects.
