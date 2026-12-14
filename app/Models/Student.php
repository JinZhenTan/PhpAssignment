<?php

/*
 * Modules 1 and 2: Users, roles and clubs
 * Author: Ng Shao Kang (Member A)
 */

namespace App\Models;

use App\Patterns\FactoryMethod\UserProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model implements UserProfile
{
    protected $table = 'students';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = ['user_id', 'student_no', 'programme', 'tutorial_group', 'year_of_study'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(ClubMembership::class, 'student_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'student_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'student_id');
    }

    public function meritRecords(): HasMany
    {
        return $this->hasMany(MeritRecord::class, 'student_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(EquipmentLoan::class, 'student_id');
    }

    public function identityLine(): string
    {
        return "{$this->student_no}, {$this->programme} Year {$this->year_of_study}";
    }
}
