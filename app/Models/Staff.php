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

class Staff extends Model implements UserProfile
{
    protected $table = 'staff';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = ['user_id', 'staff_no', 'department', 'position'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function advisedClubs(): HasMany
    {
        return $this->hasMany(Club::class, 'advisor_id');
    }

    public function identityLine(): string
    {
        return trim(($this->position ? $this->position.', ' : '').$this->department);
    }
}
