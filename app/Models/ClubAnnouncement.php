<?php

/*
 * Module 2: Club Management
 * Author: Ng Shao Kang (Member A)
 * A message the club committee sends to the club's members, with an optional picture.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClubAnnouncement extends Model
{
    use \App\Models\Concerns\HasImage;

    protected $table = 'club_announcements';

    protected $fillable = ['club_id', 'author_id', 'title', 'body'];

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'club_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
