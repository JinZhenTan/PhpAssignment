<?php

/*
 * Modules 1 and 2: Users, roles and clubs
 * Author: Ng Shao Kang (Member A)
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Restriction extends Model
{
    protected $table = 'restrictions';

    protected $fillable = ['user_id', 'type', 'reason', 'start_date', 'end_date', 'status'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Active and not yet past its end date. */
    public function scopeCurrent($query)
    {
        return $query->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString()));
    }
}
