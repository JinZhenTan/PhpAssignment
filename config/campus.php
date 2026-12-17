<?php

/*
 * Campus Hub system settings: TAR UMT Penang Branch.
 * Admin edits these in System settings; saved values in storage/app/campus-settings.json
 * override the defaults below (see App\Support\CampusSettings).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 */

return [

    'campus' => 'TAR UMT Penang Branch',

    // Official 14 numbered venues of the Penang campus map, positions in % of the map image.
    'venues' => [
        '1'  => ['name' => 'Main Building, Division of Facilities Management', 'short' => 'Main Building', 'left' => 52,   'top' => 80],
        '2'  => ['name' => 'Main Building, Head Office',                        'short' => 'Head Office',   'left' => 62,   'top' => 80.5],
        '3'  => ['name' => 'Main Building, Admission Office',                   'short' => 'Admission',     'left' => 52,   'top' => 65.5],
        '4'  => ['name' => 'Main Building, Division of Student Affairs',        'short' => 'Student Affairs', 'left' => 62, 'top' => 65.5],
        '5'  => ['name' => 'Main Foyer and I-Sparks',                           'short' => 'I-Sparks',      'left' => 56.5, 'top' => 72.5],
        '6'  => ['name' => 'Dewan Tan Sri Loh Boon Siew',                       'short' => 'Dewan',         'left' => 56.5, 'top' => 50],
        '7'  => ['name' => 'Block B',                                           'short' => 'Block B',       'left' => 77,   'top' => 66],
        '8'  => ['name' => 'DK A and DK B',                                     'short' => 'DK A and DK B', 'left' => 72,   'top' => 46],
        '9'  => ['name' => 'New Foyer, DK G, DK H and M Block',                 'short' => 'New Foyer',     'left' => 65,   'top' => 14],
        '10' => ['name' => 'Library',                                           'short' => 'Library',       'left' => 45,   'top' => 22],
        '11' => ['name' => 'Club House and Olympic Size Swimming Pool',         'short' => 'Club House',    'left' => 14,   'top' => 26],
        '12' => ['name' => 'Multipurpose Court',                                'short' => 'Multipurpose Court', 'left' => 11.5, 'top' => 48],
        '13' => ['name' => 'Canteen',                                           'short' => 'Canteen',       'left' => 9.8,  'top' => 64],
        '14' => ['name' => 'Block A',                                           'short' => 'Block A',       'left' => 36.5, 'top' => 66],
    ],

    // Editable list of facility types (replaces the brief's fixed five).
    'facility_types' => [
        'badminton_court'  => 'Badminton court',
        'basketball_court' => 'Basketball court',
        'netball_court'    => 'Netball court',
        'ping_pong'        => 'Table tennis',
        'gym'              => 'Gym',
        'hall'             => 'Hall',
        'room'             => 'Room',
    ],

    // Editable list of equipment categories.
    'equipment_categories' => [
        'badminton'  => 'Badminton',
        'ping_pong'  => 'Table tennis',
        'basketball' => 'Basketball',
        'netball'    => 'Netball',
        'gym'        => 'Gym',
        'events_av'  => 'Events and AV',
    ],

    'equipment_counter' => 'Dewan equipment counter',

    'rules' => [
        'booking_max_hours'        => 2,
        'booking_advance_days'     => 7,
        'bookings_per_type_per_day'=> 1,
        'checkin_window_minutes'   => 15,
        'cancel_before_minutes'    => 60,
        'noshow_limit'             => 3,
        'noshow_period_days'       => 30,
        'booking_ban_days'         => 7,
        'loan_max_tracked_items'   => 2,
        'loan_return_time'         => '22:00',
        'loan_incident_limit'      => 3,
        'borrowing_ban_days'       => 7,
        'default_merit'            => 3,
        'committee_bonus'          => 2,
        'join_retry_days'          => 30,
        'founding_members_min'     => 5,
    ],

    'api_key' => env('API_KEY'),
    // Our own services run in this same app, so by default they follow APP_URL.
    'service_base_url' => env('SERVICE_BASE_URL', env('APP_URL', 'http://localhost/CampusHub/public')),
];
