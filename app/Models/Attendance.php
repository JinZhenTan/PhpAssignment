<?php

/*
 * Modules 5 and 6: Events, registration, attendance and merit
 * Author: Tang Jun Ping (Member C)
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Attendance extends Model
{
    protected $table = 'attendances';

    protected $fillable = ['registration_id', 'check_in_time', 'scanned_by'];

    protected $casts = ['check_in_time' => 'datetime'];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class, 'registration_id');
    }

    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }

    public function meritRecord(): HasOne
    {
        return $this->hasOne(MeritRecord::class, 'attendance_id');
    }
}
