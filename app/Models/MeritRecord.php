<?php

/*
 * Modules 5 and 6: Events, registration, attendance and merit
 * Author: Tang Jun Ping (Member C)
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeritRecord extends Model
{
    protected $table = 'merit_records';

    protected $fillable = ['attendance_id', 'student_id', 'points', 'awarded_at'];

    protected $casts = ['awarded_at' => 'datetime'];

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class, 'attendance_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
