<?php

/*
 * System settings for Student Affairs (shared by all members).
 * Author: Ng Shao Kang (Member A)
 * Booking, loan and club rules, facility types and equipment categories.
 * Saved to storage/app/private/campus-settings.json; secrets stay in .env.
 */

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Facility;
use App\Support\CampusSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /** Rule name => [label, min, max, unit]. */
    public const RULES = [
        'booking_max_hours'         => ['Longest booking by default', 1, 12, 'hours'],
        'booking_advance_days'      => ['Book ahead by default', 1, 60, 'days'],
        'checkin_window_minutes'    => ['Check-in window around the start', 5, 60, 'minutes'],
        'cancel_before_minutes'     => ['Cancel at least', 0, 1440, 'minutes before'],
        'noshow_limit'              => ['No-shows before a booking ban', 1, 10, 'no-shows'],
        'noshow_period_days'        => ['Counting period for no-shows and incidents', 7, 180, 'days'],
        'booking_ban_days'          => ['Booking ban length', 1, 90, 'days'],
        'loan_max_tracked_items'    => ['Tagged items a student can hold', 1, 10, 'items'],
        'loan_incident_limit'       => ['Late or damaged returns before a borrowing ban', 1, 10, 'incidents'],
        'borrowing_ban_days'        => ['Borrowing ban length', 1, 90, 'days'],
        'default_merit'             => ['Default merit for an event', 0, 10, 'points'],
        'committee_bonus'           => ['Committee bonus', 0, 10, 'points'],
        'join_retry_days'           => ['Wait after a rejected join request', 0, 365, 'days'],
        'founding_members_min'      => ['Founding members for a new club', 2, 50, 'students'],
    ];

    public function edit(): View
    {
        return view('settings.edit', [
            'rules' => CampusSettings::get('rules'),
            'types' => CampusSettings::get('facility_types'),
            'categories' => CampusSettings::get('equipment_categories'),
            'counter' => CampusSettings::get('equipment_counter'),
            'venues' => CampusSettings::get('venues'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = ['equipment_counter' => ['required', 'string', 'max:100'], 'loan_return_time' => ['required', 'date_format:H:i'],
            'facility_types' => ['required', 'string'], 'equipment_categories' => ['required', 'string']];
        foreach (self::RULES as $key => [$label, $min, $max]) {
            $rules["rules.$key"] = ['required', 'integer', "between:$min,$max"];
        }
        $data = $request->validate($rules, [], collect(self::RULES)->mapWithKeys(fn ($r, $k) => ["rules.$k" => strtolower($r[0])])->all());

        $types = $this->parseList($data['facility_types']);
        $categories = $this->parseList($data['equipment_categories']);
        if ($inUse = Facility::whereNotIn('type', array_keys($types))->distinct()->pluck('type')->implode(', ')) {
            return back()->withInput()->withErrors(['facility_types' => "Facilities still use: {$inUse}. Change those facilities first."]);
        }
        if ($inUse = Equipment::whereNotIn('category', array_keys($categories))->distinct()->pluck('category')->implode(', ')) {
            return back()->withInput()->withErrors(['equipment_categories' => "Equipment still uses: {$inUse}. Change that equipment first."]);
        }

        CampusSettings::save([
            'rules' => array_map('intval', $data['rules']) + ['loan_return_time' => $data['loan_return_time']],
            'facility_types' => $types, 'equipment_categories' => $categories,
            'equipment_counter' => $data['equipment_counter'], 'venues' => CampusSettings::get('venues'),
        ]);
        Log::info('System settings changed', ['by' => $request->user()->id]);

        return back()->with('status', 'Settings saved. They apply from the next booking, loan or proposal.');
    }

    /** "Badminton court" per line; existing labels keep their key. */
    private function parseList(string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            [$key, $label] = str_contains($line, '=') ? array_map('trim', explode('=', $line, 2)) : [Str::snake(Str::lower($line)), $line];
            $out[Str::snake($key)] = Str::limit($label, 60, '');
        }

        return $out;
    }
}
