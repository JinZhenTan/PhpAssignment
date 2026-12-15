<?php

/*
 * Housekeeping on page loads (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * No-shows, overdue loans and finished events are brought up to date when someone opens a page.
 * Only one request does each job at a time, and a job that collides with another request's
 * writes is left for the next page load, so a visitor never sees an error because of it.
 */

namespace App\Support;

use Closure;
use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class Housekeeping
{
    use DetectsConcurrencyErrors;

    /** Runs the job and returns its result, or $skipped when another request is already running it or it had to stop. */
    public static function run(string $job, Closure $work, mixed $skipped = 0): mixed
    {
        $lock = Cache::lock('housekeeping:'.$job, 60);
        if (! $lock->get()) {
            return $skipped;
        }
        try {
            return $work();
        } catch (Throwable $e) {
            if (! (new self())->causedByConcurrencyError($e)) {
                throw $e;
            }
            Log::warning('Housekeeping postponed to the next page load', ['job' => $job, 'reason' => $e->getMessage()]);

            return $skipped;
        } finally {
            $lock->release();
        }
    }
}
