<?php

/*
 * Module 4: Facility Booking
 * Author: Tan Jin Zhen (Member B)
 * A student waiting for a taken slot. When the booking holding it is cancelled or
 * released, the first student still waiting is told once (notified_at).
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlotWatch extends Model
{
    protected $table = 'slot_watches';

    protected $fillable = ['facility_id', 'student_id', 'start_datetime', 'end_datetime', 'notified_at'];

    protected function casts(): array
    {
        return ['start_datetime' => 'datetime', 'end_datetime' => 'datetime', 'notified_at' => 'datetime'];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'facility_id');
    }

    /** The student waiting for the slot. */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
