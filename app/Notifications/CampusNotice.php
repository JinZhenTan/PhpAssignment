<?php

/*
 * Notifications (shared by all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * One message for a user's bell: a title, a sentence of detail, and the page it is about.
 */

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class CampusNotice extends Notification
{
    /**
     * @param string|null $route  name of the page it is about; the link is built when it is opened,
     *                            so it stays right wherever the site is installed
     * @param string      $tone   info, good or bad: colours the dot in the list
     */
    public function __construct(
        public string $title,
        public string $body,
        public ?string $route = null,
        public array $params = [],
        public string $tone = 'info',
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'route' => $this->route, 'params' => $this->params, 'tone' => $this->tone];
    }
}
