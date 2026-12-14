<?php

/*
 * Modules 1 and 2: Users, roles and clubs
 * Author: Ng Shao Kang (Member A)
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClubMembership extends Model
{
    protected $table = 'club_memberships';

    protected $fillable = ['club_id', 'student_id', 'position', 'status', 'joined_at'];

    protected $casts = ['joined_at' => 'datetime'];

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'club_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function isCommittee(): bool
    {
        return $this->status === 'approved' && $this->position !== 'member';
    }
}
