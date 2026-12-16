<?php

/*
 * Modules 3 and 4: Facilities, faults and booking
 * Author: Tan Jin Zhen (Member B)
 */

namespace App\Models;

use App\Support\CampusSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facility extends Model
{
    use \App\Models\Concerns\HasImage;

    protected $table = 'facilities';

    protected $fillable = ['name', 'type', 'location', 'parent_id', 'capacity', 'bookable_by', 'open_time', 'close_time', 'max_hours_per_booking', 'advance_days', 'status'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Facility::class, 'parent_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'facility_id');
    }

    public function faultReports(): HasMany
    {
        return $this->hasMany(FaultReport::class, 'facility_id');
    }

    public function closures(): HasMany
    {
        return $this->hasMany(FacilityClosure::class, 'facility_id');
    }

    /** The planned maintenance window running now on this facility or its hall, if any. */
    public function currentClosure(): ?FacilityClosure
    {
        return FacilityClosure::overlapping(array_filter([$this->id, $this->parent_id]), now(), now()->addSecond())->orderBy('ends_at', 'desc')->first();
    }

    /** Venue name from the official Penang map list, e.g. "Dewan Tan Sri Loh Boon Siew". */
    public function venueName(): string
    {
        return CampusSettings::get("venues.{$this->location}.name", 'Venue '.$this->location);
    }

    public function typeLabel(): string
    {
        return CampusSettings::get("facility_types.{$this->type}", ucfirst(str_replace('_', ' ', $this->type)));
    }

    /** Available itself, and not inside a hall that is closed. */
    public function isOpen(): bool
    {
        return $this->status === 'available' && (! $this->parent_id || $this->parent?->status === 'available');
    }

    /** This facility plus the hall it sits in and the courts inside it: booking one blocks the others. */
    public function linkedIds(): array
    {
        return array_values(array_unique(array_filter(array_merge(
            [$this->id, $this->parent_id],
            $this->children()->pluck('id')->all()
        ))));
    }
}
