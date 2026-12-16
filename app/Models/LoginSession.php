<?php

/*
 * Module 1: User and Role Management
 * Author: Ng Shao Kang (Member A)
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A signed-in browser session (Laravel's database session store).
 * Used to sign a user out of their other devices after a password change.
 */
class LoginSession extends Model
{
    protected $table = 'sessions';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
