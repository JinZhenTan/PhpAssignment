<?php

/*
 * Module 6: Event Registration, Attendance and Merit
 * Author: Tang Jun Ping (Member C)
 * Writes every announcement to the application log for audit.
 */

namespace App\Patterns\Observer;

use Illuminate\Support\Facades\Log;
use SplObserver;
use SplSubject;

class ActivityLogObserver implements SplObserver
{
    public function update(SplSubject $activity): void
    {
        if ($activity instanceof EventActivity) {
            Log::info('Event activity: '.$activity->what, ['id' => $activity->subject?->id, 'outcomes' => $activity->outcomes]);
        }
    }
}
