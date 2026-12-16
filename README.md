# Campus Hub: TAR UMT Campus Event, Club and Facility Management System

BMIT3173 Integrative Programming assignment, for TAR UMT Penang Branch.

Campus Hub brings club management, event proposals and registration, facility booking, fault reporting and equipment loans into one system. Each of these runs on paper forms and messages today. Students book courts and rooms, join clubs, register for events and borrow equipment. Committees propose events, advisors and Student Affairs approve them, and the Division of Facilities Management handles venues, faults and the equipment counter.

- **Stack:** Laravel 12, PHP 8.2, MySQL (XAMPP MariaDB 10.4 or MySQL 8), plain PHP views (`resources/views/*.php`, every value escaped with `e()`), Eloquent ORM, MVC. Page styling is split by owner: `public/css/base.css` holds the shared design system (tokens, app shell, shared parts, utilities), and each member has a module stylesheet (`users-clubs.css` for A, `facilities.css` for B, `events.css` for C, `equipment.css` for D); shared view helpers are in `app/helpers.php`.
- **Size:** 8 modules, 17 tables, 11 REST web services in the IFA format, 4 design patterns.

## Team and modules

| Member | Modules | Design pattern | Threats and secure coding practices | Services exposed | Services consumed |
|---|---|---|---|---|---|
| Ng Shao Kang (A) | 1. User and Role Management<br>2. Club Management | Factory Method: `UserProfileFactory` creates the student, staff or admin profile | Brute-force login → rate limiting and lockout (`RateLimiter`)<br>Password theft from a database leak → bcrypt hashing (`Hash::make`) | getUserInfo, checkUserRestriction, createRestriction, getClubMembers | getMeritSummary (C), getActiveLoans (D) |
| Tan Jin Zhen (B) | 3. Facility Management and Fault Reporting<br>4. Facility Booking | State: `Booking` hands approve, cancel, check-in and no-show to its `BookingState` | Double booking by two requests at once → database transaction with `lockForUpdate()`<br>IDOR (opening another student's booking by changing the ID) → ownership check on every booking route | checkAvailability, createBooking, getBookingDetails | checkUserRestriction, createRestriction (A), getEventDetails (C), getEquipmentAvailability (D) |
| Tang Jun Ping (C) | 5. Event Proposal and Approval<br>6. Event Registration, Attendance and Merit | Observer: `EventActivity` notifies merit, waitlist and activity-log observers | CSRF on registration and proposal forms → CSRF tokens and SameSite cookies<br>Forged or reused QR tickets → random 40-character tokens, checked on the server and accepted once | getEventDetails, getMeritSummary | getClubMembers (A), checkAvailability, createBooking, getBookingDetails (B) |
| Ng Wei Hong (D) | 7. Equipment Inventory and Status<br>8. Equipment Loan and Return | Strategy: `LoanPolicy` picks `TrackedItemStrategy` or `ConsumableStrategy` | SQL injection in equipment search → parameterised queries through Eloquent<br>Stored XSS in notes and descriptions → output encoding with `e()` (htmlspecialchars) on every value and a Content-Security-Policy header | getEquipmentAvailability, getActiveLoans | checkUserRestriction, createRestriction (A), getBookingDetails (B) |

Server-side validation runs on every form and service for all members. It is not counted as one of the practices above.

## Set up on XAMPP

You need XAMPP with PHP 8.2, Composer, and Git.

1. Clone the project into `C:\xampp\htdocs\CampusHub`.

   ```powershell
   git clone https://github.com/JinZhenTan/PhpAssignment.git C:\xampp\htdocs\CampusHub
   ```

2. Install the PHP packages.

   ```powershell
   cd C:\xampp\htdocs\CampusHub; composer install
   ```

3. Create the settings file and the app key.

   ```powershell
   copy .env.example .env; php artisan key:generate
   ```

4. In `.env`, set `API_KEY` to any long random text. Every member's copy must use the same value.
5. Start Apache and MySQL in the XAMPP Control Panel. In phpMyAdmin, create a database named `campus_hub` with collation `utf8mb4_unicode_ci`.
6. Create the tables and the demo data.

   ```powershell
   php artisan migrate:fresh --seed
   ```

   Instead of this step you can import `database/sql/01_create_tables.sql` and then `database/sql/02_seed_data.sql` in phpMyAdmin. The seeder is better for a demo: its dates are relative to the day you run it, so the calendar always shows a live week.

7. Open http://localhost/CampusHub/public/
8. Optional: in a second terminal, keep the clean-up jobs running. They mark no-shows, close finished events and mark overdue loans.

   ```powershell
   php artisan schedule:work
   ```

The pages also run these clean-ups when they open, so the demo works without step 8.

**NetBeans:** open the folder as a PHP Application with Existing Sources. The project files in `nbproject/` already set the web root to `public` and the run URL to http://localhost/CampusHub/public/

## Demo accounts

Every demo account uses the password in `DEMO_PASSWORD` in `database/seeders/DatabaseSeeder.php`. Staff emails end in `@tarc.edu.my`; student emails end in `@student.tarc.edu.my`.

| Role | Account | What to show with it |
|---|---|---|
| Student Affairs (admin) | rachel.ooi | Users and roles, bans, clubs, event approvals, System settings |
| Facilities officer | siti.nurhaliza | Venue requests, fault reports, check-in scanner, loan counter |
| Facilities assistant | muhammad.faris | A second facility staff account |
| Club advisor | lee.chonghao | Advises Badminton Club and Ping Pong Club; reviews their proposals |
| Advisor of other clubs | yeoh.siewlan | Refused on Badminton Club proposals |
| Club president | tan.meiling | President of Badminton Club: members, positions, proposals |
| Club secretary | arjun.nair | Committee member of Badminton Club |
| Student | aiman.rahman | Bookings, event tickets, equipment on loan, merit |
| Student with a booking ban | wong.jiahui | Three no-shows, so booking is refused |
| Student with a borrowing ban | hafiz.ismail | Overdue equipment, so borrowing is refused |

`docs/TEST_CHECKLIST.md` lists a test for every feature, with the account to use for each.

## Automated tests

209 PHPUnit tests in `tests/` cover every module, the 11 web services, the four design patterns, who may open each page, and output safety. They run on their own database, so the demo data in `campus_hub` is never touched.

1. Create an empty database named `campus_hub_test` in phpMyAdmin (utf8mb4_unicode_ci).
2. Run `php artisan test`. The first run builds and seeds the test database; every test is rolled back afterwards.

| File | What it covers |
|---|---|
| `tests/Feature/UserAccountsTest.php` | Module 1: sign in, sign up, profile and password, password reset, staff accounts, deactivation, bans |
| `tests/Feature/ClubsTest.php` | Module 2: club applications, joining and leaving, committee requests, positions, handover, removals |
| `tests/Feature/FacilityBookingTest.php` | Modules 3 and 4: facilities, halls and courts, faults, venue requests, every booking rule, check-in, no-shows |
| `tests/Feature/EventsTest.php` | Modules 5 and 6: proposals, decisions, registration and waitlist, door scanning, merit, cancelling |
| `tests/Feature/EquipmentLoansTest.php` | Modules 7 and 8: inventory, loan limits, the counter, returns, incidents, overdue loans |
| `tests/Feature/WebServicesTest.php` | The 11 services: S, F and E answers, the API key, requestID and timeStamp, logging |
| `tests/Feature/AccessControlTest.php` | Every page for every role, guests, other students' records, security headers, menus |
| `tests/Feature/SharedFeaturesTest.php` | Dashboards, notifications, search, error pages, the calendar, reports, the services monitor, settings, hostile input |
| `tests/Unit/DesignPatternsTest.php` | Factory Method, State, Observer and Strategy on their own |

## Where each member's code is

Every file has an `Author:` line in its header comment. Shared files name all four members.

| Member | Controllers | Models | Pattern | Services and views |
|---|---|---|---|---|
| A | `Auth/*`, `Users/*`, `Clubs/*`, `HomeController`, `SettingsController`, `Api/UserServiceController` | `User`, `Student`, `Staff`, `Restriction`, `Club`, `ClubMembership` | `app/Patterns/FactoryMethod/` | Middleware `EnsureRole`, `SignOutInactive`; views `auth/`, `users/`, `clubs/`, `committee/`, `admin/`, `home/`, `settings/` |
| B | `Facilities/*`, `CalendarController`, `Api/BookingServiceController` | `Facility`, `Booking`, `FaultReport` | `app/Patterns/State/` | `Services/BookingService`, `Support/CalendarFeed`; views `facilities/`, `calendar/` |
| C | `Events/*`, `Api/EventServiceController` | `Event`, `Registration`, `Attendance`, `MeritRecord` | `app/Patterns/Observer/` | `Services/EventService`; views `events/` |
| D | `Equipment/*`, `Api/LoanServiceController` | `Equipment`, `EquipmentItem`, `EquipmentLoan`, `LoanLine` | `app/Patterns/Strategy/` | `Services/LoanService`, middleware `SecurityHeaders`; views `equipment/` |

Shared by everyone: `routes/`, `bootstrap/app.php`, `config/campus.php`, `app/Support/ApiResponse.php`, `app/Support/ServiceClient.php`, `app/Http/Middleware/VerifyApiKey.php`, layouts and UI components, and the features below.

## Shared features

| Feature | Who uses it | Code |
|---|---|---|
| Search: the box in the top bar finds facilities, clubs and events, plus equipment tags for Facilities staff and people for Student Affairs; each result opens the page that role can use | Everyone | `SearchController`, `Support/Like`, view `search` |
| Error pages: a plain page with a way back for 403, 404, 419, 429 and 500; a form sent after the session timed out returns to the form with what was typed | Everyone | `resources/views/errors/`, `bootstrap/app.php` |
| Notifications: the bell in the top bar counts unread notices about bookings, events, clubs, loans and bans | Everyone | `NotificationController`, `Support/Notify`, `Notifications/CampusNotice`, views `notifications/` |
| Reports: facility use and no-shows, events and attendance, equipment loans, fault fixing and clubs, for any period, each with a CSV download | Student Affairs, Facilities staff | `ReportController`, views `reports/` |
| Web services monitor: calls, S/F/E answers and recent requestIDs for the 11 services, and a live check | Student Affairs | `Admin/ServiceMonitorController`, views `admin/services/` |
| CSV exports of users and event attendees, with spreadsheet formula injection blocked | Student Affairs, club committees | `Support/Csv` |

The Observer pattern (Member C) also tells students what an event change means for them: `ParticipantNoticeObserver` sends the merit earned at check-in, a place freed from the waitlist, and a cancelled event to everyone who had a place. Every cancellation, whoever makes it, goes through `EventService::cancelEvent()`.

## Web services

The 11 services are listed in [docs/ifa/README.md](docs/ifa/README.md). There is one file per service with its Interface Agreement table, request and response fields, a real example and the code that calls it.

Each call goes over real HTTP through Apache to `SERVICE_BASE_URL`, carries the `X-API-KEY` header, `requestID` and `timeStamp`, and gets back `status` (S, F or E), `timeStamp` and the same `requestID`. Both sides log every call to `storage/logs/services-<date>.log`. Student Affairs can read the traffic under System, Web services.

## Design patterns

Class diagrams of the four patterns, drawn from the code as it is, are in [docs/patterns/](docs/patterns/README.md).

## Database

17 application tables: `users`, `students`, `staff`, `restrictions`, `clubs`, `club_memberships`, `facilities`, `bookings`, `fault_reports`, `events`, `registrations`, `attendances`, `merit_records`, `equipment`, `equipment_items`, `equipment_loans`, `loan_lines`. Laravel also keeps `sessions`, `cache`, `jobs`, `password_reset_tokens` and `notifications`.

- Migrations: `database/migrations/`, one file per member.
- Seeders: `database/seeders/`, which replay real lifecycles in date order.
- SQL scripts: `database/sql/`, for import into MySQL 8 or MariaDB. `01_create_tables.sql` creates all 26 tables (the 17 above and Laravel's own), and `02_seed_data.sql` fills them and records the migrations as run.
