<?php

/*
 * Demo data (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Demo data built by replaying the real lifecycles in date order, so every row
 * has an origin (see the system design doc, "Seed data story").
 * Dates are relative to the import day, so the demo always shows a live week.
 *
 * Every demo account uses the password in DEMO_PASSWORD (test value for local demo only).
 */
class DatabaseSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'Campus#2026';

    public function run(): void
    {
        $this->call([
            AccountsAndClubsSeeder::class,   // Member A: install, staff, students, clubs, handovers
            FacilitiesAndBookingsSeeder::class, // Member B: facilities, personal bookings, no-shows, faults
            EventsAndMeritSeeder::class,     // Member C: proposals, venue bookings, registrations, attendance, merit
            EquipmentAndLoansSeeder::class,  // Member D: inventory, loans, late returns
            CampusActivitySeeder::class,     // All members: a semester of everyday activity around the story
        ]);
    }
}
