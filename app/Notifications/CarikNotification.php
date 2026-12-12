<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi lonceng milik aplikasi, menggantikan Filament\Notifications\Notification.
 *
 * Payload dijaga rata (title/body/color/url/icon) supaya Blade hanya perlu membaca
 * kunci yang selalu ada.
 */
class CarikNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $title,
        public ?string $body = null,
        public string $color = 'primary',
        public ?string $url = null,
        public string $icon = 'bell',
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'color' => $this->color,
            'url' => $this->url,
            'icon' => $this->icon,
        ];
    }
}
