<?php

/*
 * Modules 1 and 2: Users, roles and clubs
 * Author: Ng Shao Kang (Member A)
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Club extends Model
{
    protected $table = 'clubs';

    protected $fillable = ['name', 'description', 'advisor_id', 'status'];

    public function advisor(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'advisor_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(ClubMembership::class, 'club_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'club_id');
    }

    public function members()
    {
        return $this->memberships()->where('status', 'approved');
    }

    public function president(): ?ClubMembership
    {
        return $this->memberships()->where('status', 'approved')->where('position', 'president')->first();
    }
}
