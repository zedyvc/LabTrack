<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * In-app notification shown under the bell icon. Stored in the "notifications" table.
 * (Email can be added later by returning 'mail' from via() once SMTP is configured.)
 */
class LabTrackNotice extends Notification
{
    public function __construct(
        public string $title,
        public string $body,
        public ?string $url = null,
        public string $icon = 'bi-bell',
        public string $variant = 'primary',
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'icon' => $this->icon,
            'variant' => $this->variant,
        ];
    }
}
