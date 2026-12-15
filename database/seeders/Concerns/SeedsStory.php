<?php

/*
 * Demo data helpers (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 */

namespace Database\Seeders\Concerns;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/** Small helpers shared by the story seeders. */
trait SeedsStory
{
    protected function user(string $emailStart): User
    {
        return User::where('email', 'like', $emailStart.'@%')->firstOrFail();
    }

    /** Stamp created_at/updated_at so rows read as happening on that day. */
    protected function at(Model $model, Carbon $when): Model
    {
        $model->timestamps = false;
        $model->forceFill(['created_at' => $when, 'updated_at' => $when])->save();
        $model->timestamps = true;

        return $model;
    }

    protected function daysAgo(int $days, string $time = '09:00'): Carbon
    {
        return now()->subDays($days)->setTimeFromTimeString($time);
    }

    protected function daysAhead(int $days, string $time = '09:00'): Carbon
    {
        return now()->addDays($days)->setTimeFromTimeString($time);
    }
}
