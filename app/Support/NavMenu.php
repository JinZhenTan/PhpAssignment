<?php

/*
 * Shared navigation (all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 */

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Builds the left menu for the signed-in user's role, as in the approved design.
 * Items whose route is not built yet render as disabled links.
 * Each item: [label, icon, route name] or ['group' => heading].
 */
class NavMenu
{
    public static function for(User $user): array
    {
        $items = match ($user->role) {
            'student' => self::student($user),
            'admin'   => array_merge(self::facilityStaff(), self::admin()),
            'staff'   => $user->isAdvisor() && ! $user->isFacilityStaff()
                ? array_merge([['Overview', 'home', 'home']], self::advisor($user))
                : array_merge(self::facilityStaff(), $user->isAdvisor() ? self::advisor($user) : []),
            default   => [],
        };
        if ($items) {
            array_splice($items, 1, 0, [['Calendar', 'cal', 'calendar']]);
        }

        return array_map(function ($item) {
            if (isset($item['group'])) {
                return $item;
            }
            [$label, $icon, $route] = $item;
            $exists = Route::has($route);

            return [
                'label'  => $label,
                'icon'   => $icon,
                'href'   => $exists ? route($route) : null,
                'active' => $exists && request()->routeIs($route.'*'),
            ];
        }, $items);
    }

    private static function student(User $user): array
    {
        $items = [
            ['Overview', 'home', 'home'],
            ['group' => 'Facilities'],
            ['Campus map', 'map', 'facilities.map'],
            ['My bookings', 'clock', 'bookings.mine'],
            ['Report a fault', 'alert', 'faults.create'],
            ['group' => 'Clubs and events'],
            ['Events', 'event', 'events.index'],
            ['My clubs', 'club', 'clubs.mine'],
            ['Merit record', 'award', 'merit.mine'],
            ['group' => 'Equipment'],
            ['Borrow equipment', 'box', 'loans.create'],
            ['My loans', 'refresh', 'loans.mine'],
        ];

        if ($membership = $user->committeeMembership()) {
            $items = array_merge($items, [
                ['group' => $membership->club->name.' (committee)'],
                ['Members', 'users', 'committee.members'],
                ['Join requests', 'inbox', 'committee.requests'],
                ['Positions and handover', 'award', 'committee.positions'],
                ['Event proposals', 'event', 'proposals.index'],
                ['Ticket scanner', 'scan', 'attendance.scanner'],
            ]);
        }

        return $items;
    }

    private static function advisor(User $user): array
    {
        return [
            ['group' => 'Clubs I advise'],
            ['Proposals to review', 'inbox', 'advisor.proposals'],
        ];
    }

    private static function facilityStaff(): array
    {
        return [
            ['Dashboard', 'dash', 'home'],
            ['group' => 'Facilities'],
            ['Venue requests', 'inbox', 'venue-requests.index'],
            ['Facilities', 'building', 'facilities.index'],
            ['Fault reports', 'wrench', 'faults.index'],
            ['Check-in scanner', 'scan', 'bookings.scanner'],
            ['group' => 'Equipment'],
            ['Inventory', 'box', 'equipment.index'],
            ['Loan counter', 'cal', 'loans.counter'],
            ['group' => 'Insight'],
            ['Reports', 'chart', 'reports.index'],
        ];
    }

    private static function admin(): array
    {
        return [
            ['group' => 'Student Affairs'],
            ['Club applications', 'inbox', 'club-applications.index'],
            ['Clubs', 'club', 'admin.clubs.index'],
            ['Event approvals', 'event', 'admin.events.index'],
            ['Users and roles', 'users', 'users.index'],
            ['Bans', 'alert', 'restrictions.index'],
            ['group' => 'System'],
            ['Web services', 'plug', 'services.index'],
            ['System settings', 'filter', 'settings.edit'],
        ];
    }
}
