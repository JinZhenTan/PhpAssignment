<?php

/*
 * Module 3: Facility Management
 * Author: Tan Jin Zhen (Member B)
 * A planned maintenance window: the facility (and anything linked to it) cannot be
 * booked between starts_at and ends_at. It opens again by itself when the window ends.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacilityClosure extends Model
{
    protected $table = 'facility_closures';

    protected $fillable = ['facility_id', 'starts_at', 'ends_at', 'reason', 'created_by'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'facility_id');
    }

    /** The staff member who planned it. */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Closures that overlap the time on these facilities. */
    public function scopeOverlapping(Builder $q, array $facilityIds, $start, $end): Builder
    {
        return $q->whereIn('facility_id', $facilityIds)->where('starts_at', '<', $end)->where('ends_at', '>', $start);
    }

    /** "20 Dec 08:00 to 22 Dec 18:00", or "20 Dec, 08:00 to 12:00" within one day. */
    public function window(): string
    {
        return $this->starts_at->isSameDay($this->ends_at)
            ? $this->starts_at->format('j M, H:i').' to '.$this->ends_at->format('H:i')
            : $this->starts_at->format('j M H:i').' to '.$this->ends_at->format('j M H:i');
    }
}
