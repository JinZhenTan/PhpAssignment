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
    use \App\Models\Concerns\HasImage;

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

    public function announcements(): HasMany
    {
        return $this->hasMany(ClubAnnouncement::class, 'club_id');
    }

    /** Members, the club's advisor and Student Affairs can read the club's announcements. */
    public function canReadAnnouncements(User $user): bool
    {
        return $user->role === 'admin'
            || ($this->advisor_id !== null && $this->advisor_id === $user->id)
            || $this->members()->where('student_id', $user->id)->exists();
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
