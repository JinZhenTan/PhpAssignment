<?php

/*
 * Modules 5 and 6: Events, registration, attendance and merit
 * Author: Tang Jun Ping (Member C)
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Registration extends Model
{
    protected $table = 'registrations';

    protected $fillable = ['event_id', 'student_id', 'qr_token', 'status', 'registered_at'];

    protected $casts = ['registered_at' => 'datetime'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function attendance(): HasOne
    {
        return $this->hasOne(Attendance::class, 'registration_id');
    }
}
