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
    use \App\Models\Concerns\HasImage;

    protected $table = 'fault_reports';

    protected $fillable = ['facility_id', 'reported_by', 'assigned_to', 'description', 'priority', 'status', 'resolved_at', 'repair_note'];

    protected $casts = ['resolved_at' => 'datetime'];

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'facility_id');
    }

    /** Other students who said "Me too" on this report. */
    public function supporters(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'fault_report_supporters', 'fault_report_id', 'user_id')->withTimestamps();
    }

    /** Public address of the "after" photo staff added when fixing it, or null. */
    public function repairImageUrl(): ?string
    {
        return $this->repair_image_path ? asset('uploads/'.$this->repair_image_path) : null;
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
