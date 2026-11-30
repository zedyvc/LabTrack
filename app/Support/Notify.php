<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\LabTrackNotice;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/** Small helper for sending in-app notifications. The acting user is never notified of their own action. */
class Notify
{
    /** Active administrators and custodians. */
    public static function staff(string $title, string $body, ?string $url = null, string $icon = 'bi-bell', string $variant = 'primary'): void
    {
        self::send(User::active()->staff()->get(), $title, $body, $url, $icon, $variant);
    }

    public static function user(?User $user, string $title, string $body, ?string $url = null, string $icon = 'bi-bell', string $variant = 'primary'): void
    {
        if ($user) {
            self::send(collect([$user]), $title, $body, $url, $icon, $variant);
        }
    }

    public static function users(iterable $users, string $title, string $body, ?string $url = null, string $icon = 'bi-bell', string $variant = 'primary'): void
    {
        self::send(collect($users), $title, $body, $url, $icon, $variant);
    }

    private static function send(Collection $users, string $title, string $body, ?string $url, string $icon, string $variant): void
    {
        $me = auth()->id();
        $targets = $users->filter(fn ($u) => $u && $u->is_active && $u->id !== $me)->unique('id');
        if ($targets->isNotEmpty()) {
            Notification::send($targets, new LabTrackNotice($title, $body, $url ? self::relative($url) : null, $icon, $variant));
        }
    }

    /** Store links as paths so they keep working when the server address changes. */
    private static function relative(string $url): string
    {
        $parts = parse_url($url);

        return ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
    }
}
