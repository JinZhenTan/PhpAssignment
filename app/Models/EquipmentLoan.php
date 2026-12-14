<?php

/*
 * Modules 7 and 8: Equipment and loans
 * Author: Ng Wei Hong (Member D)
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentLoan extends Model
{
    protected $table = 'equipment_loans';

    protected $fillable = ['student_id', 'booking_id', 'status', 'requested_at', 'collected_at', 'due_at', 'returned_at', 'handled_by'];

    protected $casts = ['requested_at' => 'datetime', 'collected_at' => 'datetime', 'due_at' => 'datetime', 'returned_at' => 'datetime'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'handled_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(LoanLine::class, 'loan_id');
    }
}
