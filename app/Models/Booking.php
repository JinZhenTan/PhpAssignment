<?php

/*
 * Modules 3 and 4: Facilities, faults and booking
 * Author: Tan Jin Zhen (Member B)
 */

namespace App\Models;

use App\Patterns\State\BookingState;
use App\Patterns\State\CancelledState;
use App\Patterns\State\CheckedInState;
use App\Patterns\State\ConfirmedState;
use App\Patterns\State\NoShowState;
use App\Patterns\State\PendingState;
use App\Patterns\State\RejectedState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $table = 'bookings';

    protected $fillable = ['facility_id', 'student_id', 'event_id', 'booking_type', 'start_datetime', 'end_datetime', 'status', 'approved_by', 'checked_in_at', 'qr_token'];

    protected $casts = ['start_datetime' => 'datetime', 'end_datetime' => 'datetime', 'checked_in_at' => 'datetime'];

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'facility_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'approved_by');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(EquipmentLoan::class, 'booking_id');
    }

    /** Statuses that hold the time slot, used by the single clash check. */
    public const HOLDS_SLOT = ['pending', 'confirmed', 'checked_in'];

    /** State pattern: the object for the current status decides what may happen next. */
    public function state(): BookingState
    {
        return match ($this->status) {
            'pending'    => new PendingState(),
            'confirmed'  => new ConfirmedState(),
            'checked_in' => new CheckedInState(),
            'no_show'    => new NoShowState(),
            'cancelled'  => new CancelledState(),
            'rejected'   => new RejectedState(),
        };
    }

    public function approve(int $staffId): void { $this->state()->approve($this, $staffId); }

    public function reject(int $staffId): void { $this->state()->reject($this, $staffId); }

    public function cancel(): void { $this->state()->cancel($this); $this->dropUncollectedLoans(); }

    public function cancelByStaff(): void { $this->state()->cancelByStaff($this); $this->dropUncollectedLoans(); }

    /** Equipment requested for this booking and not yet collected goes back on the shelf. */
    private function dropUncollectedLoans(): void
    {
        $service = app(\App\Services\LoanService::class);
        $this->loans()->with('lines.equipment', 'lines.item')->where('status', 'requested')->get()->each(fn ($loan) => $service->cancel($loan));
    }

    public function checkIn(): void { $this->state()->checkIn($this); }

    public function markNoShow(): void { $this->state()->markNoShow($this); }

    public function can(string $action): bool
    {
        return in_array($action, $this->state()->allowedActions(), true);
    }

    public function reference(): string
    {
        return 'BK-'.$this->start_datetime->format('Ymd').'-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    public function timeRange(): string
    {
        return $this->start_datetime->format('H:i').' to '.$this->end_datetime->format('H:i');
    }
}
