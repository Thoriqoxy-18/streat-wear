<?php

namespace App\Notifications;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DisputeNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Transaction $transaction,
        public string $event,
        public string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Dispute',
            'related_type' => 'transaction',
            'related_id' => $this->transaction->id,
            'type' => 'dispute',
            'transaction_code' => $this->transaction->code,
            'event' => $this->event,
            'message' => $this->message,
        ];
    }
}
