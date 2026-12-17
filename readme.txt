CAMPUS HUB
TAR UMT Campus Event, Club and Facility Management System (Penang Branch)
BMIT3173 Integrative Programming assignment

Authors:
  Ng Shao Kang (Member A)  - Module 1 User and Role Management, Module 2 Club Management
  Tan Jin Zhen (Member B)  - Module 3 Facility Management and Fault Reporting, Module 4 Facility Booking
  Tang Jun Ping (Member C) - Module 5 Event Proposal and Approval, Module 6 Event Registration, Attendance and Merit
  Ng Wei Hong (Member D)   - Module 7 Equipment Inventory and Status, Module 8 Equipment Loan and Return

Every source file names its author in its header comment.


1. WHAT YOU NEED
----------------
- XAMPP with PHP 8.2 (Apache and MySQL/MariaDB 10.4, or MySQL 8)
- Composer
- NetBeans (optional, to open the project)


2. INSTALL
----------
1. Unzip the project to C:\xampp\htdocs\CampusHub
   (the folder name must be CampusHub, or change APP_URL in step 4 to match).

2. Open a terminal in that folder and install the PHP packages:
       composer install

3. Create the settings file and the app key:
       copy .env.example .env
       php artisan key:generate

4. Open .env and check these lines:
       APP_URL=http://localhost/CampusHub/public
       DB_DATABASE=campus_hub
       DB_USERNAME=root
       DB_PASSWORD=
       API_KEY=<any long random text>
   The web services call this same app at APP_URL, so APP_URL must match the folder.

5. Start Apache and MySQL in the XAMPP Control Panel.

6. Create the database and its data. Choose ONE way:

   a) SQL scripts (phpMyAdmin): open the Import tab and import, in this order,
          database/sql/01_create_tables.sql   (creates the campus_hub database and all 30 tables)
          database/sql/02_seed_data.sql       (fills the tables with the demo data)

   b) Laravel: create an empty database named campus_hub (collation utf8mb4_unicode_ci), then run
          php artisan migrate:fresh --seed
      The seeder's dates are relative to the day it runs, so the calendar always shows a live week.

7. Open http://localhost/CampusHub/public/ in a browser.

8. Optional: keep the clean-up jobs running in a second terminal. They mark no-shows,
   close finished events and mark overdue loans. The pages also run them when they open,
   so the system works without this step.
       php artisan schedule:work


3. NETBEANS
-----------
File > Open Project, and choose the CampusHub folder. The project files in nbproject/
already set the web root to public and the run URL to http://localhost/CampusHub/public/


4. DEMO ACCOUNTS
----------------
Every demo account uses the password in DEMO_PASSWORD in database/seeders/DatabaseSeeder.php.
Staff emails end in @tarc.edu.my and student emails end in @student.tarc.edu.my.

  rachel.ooi       Student Affairs (admin): users, bans, clubs, event approvals, settings
  siti.nurhaliza   Facilities officer: venue requests, fault reports, scanner, loan counter
  muhammad.faris   Facilities assistant
  lee.chonghao     Club advisor of Badminton Club and Ping Pong Club
  yeoh.siewlan     Advisor of other clubs
  tan.meiling      President of Badminton Club
  arjun.nair       Committee member of Badminton Club
  aiman.rahman     Student: bookings, event tickets, equipment loans, merit
  wong.jiahui      Student with a booking ban
  hafiz.ismail     Student with a borrowing ban


5. WEB SERVICES
---------------
11 REST services, routes in routes/api.php, controllers in app/Http/Controllers/Api/.
Each call carries the X-API-KEY header, requestID and timeStamp, and answers with
status S, F or E. Calls are logged to storage/logs/services-<date>.log.

  Member A: getUserInfo, checkUserRestriction, createRestriction, getClubMembers
  Member B: checkAvailability, createBooking, getBookingDetails
  Member C: getEventDetails, getMeritSummary
  Member D: getEquipmentAvailability, getActiveLoans


6. DESIGN PATTERNS (app/Patterns/)
----------------------------------
  Member A: Factory Method  - FactoryMethod/
  Member B: State           - State/
  Member C: Observer        - Observer/
  Member D: Strategy        - Strategy/


7. AUTOMATED TESTS
------------------
1. Create an empty database named campus_hub_test (utf8mb4_unicode_ci).
2. Run:
       php artisan test
The tests use their own database, so the demo data in campus_hub is never changed.


8. WHERE THE CODE IS
--------------------
  app/Http/Controllers   controllers, one folder per module
  app/Models             Eloquent models
  app/Services           booking, event and loan rules
  app/Patterns           the four design patterns
  resources/views        pages (plain PHP views)
  public/css, public/js  styles and scripts
  routes                 web.php (pages), api.php (web services)
  database/migrations    tables, one file per member
  database/seeders       demo data
  database/sql           SQL scripts for creating and filling the database
  tests                  PHPUnit tests
