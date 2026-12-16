<?php

/*
 * Module 4: Facility Booking
 * Author: Tan Jin Zhen (Member B)
 * Booking rules in one place: the single clash check used by personal bookings
 * and club venue requests, planned maintenance closures, the personal booking rules,
 * telling students who wait for a taken slot, and the no-show sweep.
 * Bans are checked and created through Member A's web services, not directly.
 */

namespace App\Services;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityClosure;
use App\Models\SlotWatch;
use App\Models\User;
use App\Support\CampusSettings;
use App\Support\Housekeeping;
use App\Support\Notify;
use App\Support\ServiceClient;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    /** Bookings that overlap the time on this facility, its hall or its courts. */
    public function clashes(Facility $facility, Carbon $start, Carbon $end, ?int $ignoreId = null): Collection
    {
        return Booking::with('facility')->whereIn('facility_id', $facility->linkedIds())
            ->whereIn('status', Booking::HOLDS_SLOT)
            ->where('start_datetime', '<', $end)->where('end_datetime', '>', $start)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->orderBy('start_datetime')->get();
    }

    /** Planned maintenance windows that overlap the time on this facility, its hall or its courts. */
    public function closures(Facility $facility, Carbon $start, Carbon $end): Collection
    {
        return FacilityClosure::overlapping($facility->linkedIds(), $start, $end)->orderBy('starts_at')->get();
    }

    /** Checks every personal booking rule. Returns [rule label => passed?, ...] and a list of failures. */
    public function checkPersonal(User $user, Facility $facility, Carbon $start, Carbon $end): array
    {
        $hours = $start->diffInMinutes($end) / 60;
        $open = $start->copy()->setTimeFromTimeString($facility->open_time);
        $close = $start->copy()->setTimeFromTimeString($facility->close_time);
        $sameType = Booking::where('student_id', $user->id)->whereIn('status', Booking::HOLDS_SLOT)
            ->whereDate('start_datetime', $start->toDateString())
            ->whereHas('facility', fn ($q) => $q->where('type', $facility->type))->exists();

        // A student cannot be in two places at once, whatever the facility.
        $overlap = Booking::where('student_id', $user->id)->where('booking_type', 'personal')->whereIn('status', Booking::HOLDS_SLOT)
            ->where('start_datetime', '<', $end)->where('end_datetime', '>', $start)->exists();
        $ban = ServiceClient::get("users/{$user->id}/restrictions", ['type' => 'booking_ban']);
        $banned = ! ServiceClient::ok($ban) || ($ban['restricted'] ?? false);

        $checks = [
            'Students can book this facility'                   => in_array($facility->bookable_by, ['student', 'both'], true),
            'The facility is open for bookings'                 => $facility->isOpen(),
            'Starts in the future'                              => $start->isFuture(),
            "Within {$facility->advance_days} days ahead"       => $start->lte(now()->addDays($facility->advance_days)->endOfDay()),
            'Within opening hours ('.substr($facility->open_time, 0, 5).' to '.substr($facility->close_time, 0, 5).')' => $start->gte($open) && $end->lte($close),
            "Up to {$facility->max_hours_per_booking} hours"    => $hours > 0 && $hours <= $facility->max_hours_per_booking,
            'Your only '.strtolower($facility->typeLabel()).' booking that day' => ! $sameType,
            'No booking restriction on your account'            => ! $banned,
            'The time is free'                                  => $this->clashes($facility, $start, $end)->isEmpty(),
            'No other booking of yours at that time'            => ! $overlap,
        ];
        // Planned maintenance: say when and why, so the student can pick another time.
        foreach ($this->closures($facility, $start, $end) as $closure) {
            $checks['Closed for maintenance '.$closure->window().': '.$closure->reason] = false;
        }
        if (! ServiceClient::ok($ban)) {
            unset($checks['No booking restriction on your account']);
            $checks['Ban check service is not answering, try again'] = false;
        } elseif ($banned) {
            unset($checks['No booking restriction on your account']);
            $checks['Booking ban until '.Carbon::parse($ban['endDate'])->format('j M').': '.$ban['reason']] = false;
        }

        return $checks;
    }

    public function createPersonal(User $user, Facility $facility, Carbon $start, Carbon $end): Booking
    {
        // Lock the facility rows so two students cannot take the same slot at the same moment.
        return DB::transaction(function () use ($user, $facility, $start, $end) {
            Facility::whereIn('id', $facility->linkedIds())->lockForUpdate()->get();
            if ($this->clashes($facility, $start, $end)->isNotEmpty()) {
                throw new \RuntimeException('Someone booked this time a moment ago. Choose another slot.');
            }

            return Booking::create([
                'facility_id' => $facility->id, 'student_id' => $user->id, 'booking_type' => 'personal',
                'start_datetime' => $start, 'end_datetime' => $end, 'status' => 'confirmed', 'qr_token' => Str::random(40),
            ]);
        });
    }

    /**
     * Facility closed (fault, or set inactive or under maintenance by staff): cancel its future bookings
     * and those of the courts inside it. Events that lose their venue are cancelled with the reason.
     * None of this counts against the students. Returns how many bookings were cancelled.
     */
    public function closeFacility(Facility $facility, string $reason): int
    {
        $ids = array_merge([$facility->id], $facility->children()->pluck('id')->all());
        // Student bookings not used yet are cancelled even if they started a few minutes ago, so nobody
        // becomes a no-show for a closed facility. Club events are only called off if they have not started.
        $future = Booking::with('event.club', 'facility')->whereIn('facility_id', $ids)->whereIn('status', ['pending', 'confirmed'])
            ->where(fn ($q) => $q->where(fn ($p) => $p->where('booking_type', 'personal')->where('end_datetime', '>', now()))
                ->orWhere(fn ($c) => $c->where('booking_type', 'club')->where('start_datetime', '>', now())))->get();
        $future->each(fn ($b) => $b->cancelByStaff());
        $future->where('booking_type', 'personal')->each(fn ($b) => self::tellBumped($b, $reason));
        $events = app(EventService::class);
        $future->pluck('event')->filter()->each(fn ($e) => $events->cancelEvent($e, $reason));

        return $future->count();
    }

    /**
     * Plans a maintenance window. Bookings and club events inside it are cancelled through the booking
     * State objects (so a booking already checked in or used is never touched) and their students are told.
     * The facility is never switched off: it opens again by itself when the window ends.
     * Returns the closure and how many bookings were cancelled.
     */
    public function scheduleClosure(Facility $facility, Carbon $start, Carbon $end, string $reason, ?int $staffId): array
    {
        return DB::transaction(function () use ($facility, $start, $end, $reason, $staffId) {
            $closure = FacilityClosure::create(['facility_id' => $facility->id, 'starts_at' => $start, 'ends_at' => $end, 'reason' => $reason, 'created_by' => $staffId]);
            $hit = Booking::with('event.club', 'facility')->whereIn('facility_id', $facility->linkedIds())->whereIn('status', ['pending', 'confirmed'])
                ->where('start_datetime', '<', $end)->where('end_datetime', '>', $start)
                ->where(fn ($q) => $q->where(fn ($p) => $p->where('booking_type', 'personal')->where('end_datetime', '>', now()))
                    ->orWhere(fn ($c) => $c->where('booking_type', 'club')->where('start_datetime', '>', now())))->get();
            $why = "planned maintenance on {$facility->name} ({$closure->window()}): {$reason}";
            $hit->each(fn ($b) => $b->cancelByStaff());
            $hit->where('booking_type', 'personal')->each(fn ($b) => self::tellBumped($b, $why));
            $events = app(EventService::class);
            $hit->pluck('event')->filter()->each(fn ($e) => $events->cancelEvent($e, 'The venue is closed for '.$why));
            // Nobody waits for a slot that is now closed anyway.
            SlotWatch::whereIn('facility_id', $facility->linkedIds())->whereNull('notified_at')
                ->where('start_datetime', '<', $end)->where('end_datetime', '>', $start)->delete();

            return [$closure, $hit->count()];
        });
    }

    /**
     * A booking was cancelled, so its time is free again: everyone still waiting for an overlapping slot
     * on the same facility is told once, and the first to book it gets it.
     * Returns how many students were told.
     */
    public function tellWatchers(Booking $booking): int
    {
        if ($booking->booking_type !== 'personal' || $booking->end_datetime->isPast()) {
            return 0;
        }
        // Only hours that have not finished yet: a no-show frees the rest of its booking.
        $watches = SlotWatch::with('facility')->where('facility_id', $booking->facility_id)->whereNull('notified_at')
            ->where('student_id', '!=', $booking->student_id)->where('end_datetime', '>', now())
            ->where('start_datetime', '<', $booking->end_datetime)->where('end_datetime', '>', $booking->start_datetime)
            ->orderBy('created_at')->get();
        foreach ($watches as $watch) {
            $watch->update(['notified_at' => now()]);
            Notify::user($watch->student_id, 'A slot you wanted is free',
                "{$watch->facility->name} on {$watch->start_datetime->format('D j M, H:i')} is free again. Book it before someone else does.",
                'facilities.slot', [$watch->facility_id], 'good');
        }

        return $watches->count();
    }

    /** A student whose booking staff had to cancel hears why, and that it is not held against them. */
    public static function tellBumped(Booking $booking, string $reason): void
    {
        Notify::user($booking->student_id, 'Booking cancelled',
            "{$booking->facility->name} on {$booking->start_datetime->format('j M H:i')} was cancelled: ".rtrim($reason, '.').'. It does not count as a no-show.',
            'bookings.mine', [], 'bad');
    }

    /**
     * Confirmed bookings whose check-in window closed become no-shows. A student who
     * reaches the limit in the period gets a booking ban through Member A's createRestriction.
     */
    public function sweepNoShows(): int
    {
        return Housekeeping::run('no-shows', function (): int {
            $window = CampusSettings::rule('checkin_window_minutes');
            $late = Booking::with('facility')->where('status', 'confirmed')->where('booking_type', 'personal')
                ->where('start_datetime', '<', now()->subMinutes($window))->get();

            foreach ($late as $booking) {
                $booking->markNoShow();
                $this->tellWatchers($booking);
                Notify::user($booking->student_id, 'Marked as no-show',
                    "You did not check in at {$booking->facility->name} on {$booking->start_datetime->format('j M H:i')}. Repeated no-shows stop booking for a while.",
                    'bookings.mine', [], 'bad');
                $count = Booking::where('student_id', $booking->student_id)->where('status', 'no_show')
                    ->where('start_datetime', '>=', now()->subDays(CampusSettings::rule('noshow_period_days')))->count();
                if ($count >= CampusSettings::rule('noshow_limit')) {
                    ServiceClient::post('restrictions', [
                        'userId' => $booking->student_id, 'type' => 'booking_ban',
                        'reason' => "Automatic: {$count} no-shows within ".CampusSettings::rule('noshow_period_days').' days',
                    ]); // F "already has an active ban" is expected and harmless.
                }
            }

            return $late->count();
        });
    }
}
