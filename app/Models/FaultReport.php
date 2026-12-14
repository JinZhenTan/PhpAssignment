<?php

/*
 * Modules 3 and 4: Facilities, faults and booking
 * Author: Tan Jin Zhen (Member B)
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaultReport extends Model
{
    protected $table = 'fault_reports';

    protected $fillable = ['facility_id', 'reported_by', 'assigned_to', 'description', 'priority', 'status', 'resolved_at'];

    protected $casts = ['resolved_at' => 'datetime'];

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'facility_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'assigned_to');
    }
}
