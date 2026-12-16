<?php

/*
 * Notifications (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * The bell: a person's notices, newest first. Opening one marks it read and goes to its page.
 */

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $unreadOnly = $request->query('tab') === 'unread';
        $oldest = $request->query('sort') === 'date-asc';
        $list = ($unreadOnly ? $request->user()->unreadNotifications() : $request->user()->notifications())
            ->reorder('created_at', $oldest ? 'asc' : 'desc')->paginate(20)->withQueryString();

        return view('notifications.index', [
            'list'       => $list,
            'unreadOnly' => $unreadOnly,
            'oldest'     => $oldest,
            'unread'     => $request->user()->unreadNotifications()->count(),
        ]);
    }

    /** Only the owner's own notices can be found here, so another user's ID gives 404. */
    public function open(Request $request, string $id): RedirectResponse
    {
        $notice = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notice->markAsRead();
        $route = $notice->data['route'] ?? null;
        // Only a named route of this site, never a stored address, so a notice cannot send anyone elsewhere.
        if ($route && Route::has($route)) {
            try {
                return redirect()->route($route, $notice->data['params'] ?? []);
            } catch (UrlGenerationException) {
                // The page needs parameters the notice does not have: fall back to the list.
            }
        }

        return redirect()->route('notifications.index');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }
}
