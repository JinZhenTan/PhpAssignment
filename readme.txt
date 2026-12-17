CAMPUS HUB - TAR UMT Penang Branch
BMIT3173 Integrative Programming Assignment

Team:
  Ng Shao Kang   - Module 1 and 2
  Tan Jin Zhen   - Module 3 and 4
  Tang Jun Ping  - Module 5 and 6
  Ng Wei Hong    - Module 7 and 8


HOW TO RUN
==========

1. Put the CampusHub folder in C:\xampp\htdocs\

2. Start Apache and MySQL in XAMPP.

3. Open phpMyAdmin (http://localhost/phpmyadmin):
   - Create a new database named:  campus_hub
   - Open it, go to Import, and import the file:  campus_hub.sql

4. Open a terminal in the CampusHub folder and run:
       copy .env.example .env
       php artisan key:generate

5. Open in the browser:
       http://localhost/CampusHub/public/


LOGIN
=====

Password for every account: see DEMO_PASSWORD in
database/seeders/DatabaseSeeder.php

  Admin             rachel.ooi@tarc.edu.my
  Facility staff    siti.nurhaliza@tarc.edu.my
  Club advisor      lee.chonghao@tarc.edu.my
  Club president    tan.meiling@student.tarc.edu.my
  Student           aiman.rahman@student.tarc.edu.my


OPEN IN NETBEANS
================

File > Open Project, then choose the CampusHub folder.


RUN THE TESTS (optional)
========================

1. In phpMyAdmin, create an empty database named:  campus_hub_test
2. In the terminal, run:
       php artisan test
