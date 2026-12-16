<?php

/*
 * Modules 5 and 6: Events, registration, attendance and merit
 * Author: Tang Jun Ping (Member C)
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use \App\Models\Concerns\HasImage;

    protected $table = 'events';

    protected $fillable = ['club_id', 'title', 'description', 'category', 'start_datetime', 'end_datetime', 'quota', 'budget', 'merit_points', 'status', 'approved_by', 'rejection_reason', 'venue_booking_id'];

    protected $casts = ['start_datetime' => 'datetime', 'end_datetime' => 'datetime', 'budget' => 'decimal:2'];

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'club_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'approved_by');
    }

    public function venueBooking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'venue_booking_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'event_id');
    }
}
