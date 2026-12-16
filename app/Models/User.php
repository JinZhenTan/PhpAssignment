<?php

/*
 * Module 1: User and Role Management
 * Author: Ng Shao Kang (Member A)
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use \App\Models\Concerns\HasImage;

    use HasFactory, Notifiable;

    public const FACILITIES_DEPARTMENT = 'Division of Facilities Management';

    protected $fillable = ['name', 'email', 'password', 'phone', 'role', 'status'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class, 'user_id');
    }

    public function staff(): HasOne
    {
        return $this->hasOne(Staff::class, 'user_id');
    }

    public function restrictions(): HasMany
    {
        return $this->hasMany(Restriction::class, 'user_id');
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));

        return strtoupper(substr($parts[0] ?? '', 0, 1).substr(end($parts) ?: '', 0, 1));
    }

    /** The approved committee position this student holds, if any (one club at a time). */
    public function committeeMembership(): ?ClubMembership
    {
        if ($this->role !== 'student') {
            return null;
        }

        return once(fn () => ClubMembership::with('club')
            ->where('student_id', $this->id)
            ->where('status', 'approved')
            ->where('position', '!=', 'member')
            ->whereHas('club', fn ($q) => $q->where('status', 'approved'))
            ->orderByRaw("FIELD(position, 'president', 'secretary', 'treasurer')")
            ->first());
    }

    public function isCommittee(): bool
    {
        return $this->committeeMembership() !== null;
    }

    /** Staff lecturer named as advisor of at least one approved club. */
    public function isAdvisor(): bool
    {
        return in_array($this->role, ['staff', 'admin'], true)
            && Club::where('advisor_id', $this->id)->where('status', 'approved')->exists();
    }

    /** Facility staff work in the Division of Facilities Management; admin sees the same screens. */
    public function isFacilityStaff(): bool
    {
        return $this->role === 'admin'
            || ($this->role === 'staff' && $this->staff?->department === self::FACILITIES_DEPARTMENT);
    }

    public function hasActiveBan(string $type): bool
    {
        return $this->restrictions()->current()->where('type', $type)->exists();
    }
}
