<?php

/*
 * Notifications (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * One place every module uses to tell a person that something changed for them.
 */

namespace App\Support;

use App\Models\Club;
use App\Models\User;
use App\Notifications\CampusNotice;
use Illuminate\Database\Eloquent\Model;

final class Notify
{
    /** Sends a notice to one user. A missing user is skipped, never an error. */
    public static function user(User|int|null $user, string $title, string $body, ?string $route = null, array $params = [], string $tone = 'info'): void
    {
        $user = $user instanceof User ? $user : ($user ? User::find($user) : null);
        $user?->notify(new CampusNotice($title, $body, $route, array_values(array_map(fn ($p) => $p instanceof Model ? $p->getKey() : $p, $params)), $tone));
    }

    /** The same notice to several users, each once. */
    public static function users(iterable $users, string $title, string $body, ?string $route = null, array $params = [], string $tone = 'info'): void
    {
        $seen = [];
        foreach ($users as $user) {
            $id = $user instanceof User ? $user->id : (int) $user;
            if ($id && ! isset($seen[$id])) {
                $seen[$id] = true;
                self::user($user, $title, $body, $route, $params, $tone);
            }
        }
    }

    /** A club's committee (president, secretary, treasurer). */
    public static function committee(Club $club, string $title, string $body, ?string $route = null, array $params = [], string $tone = 'info'): void
    {
        self::users($club->memberships()->where('status', 'approved')->where('position', '!=', 'member')->pluck('student_id'), $title, $body, $route, $params, $tone);
    }
}
