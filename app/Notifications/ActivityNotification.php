<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ActivityNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $message,
        public ?string $relatedType = null,
        public ?int $relatedId = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => $this->relatedType ?: 'activity',
            'title' => $this->title,
            'message' => $this->message,
            'related_type' => $this->relatedType,
            'related_id' => $this->relatedId,
        ];
    }
}
