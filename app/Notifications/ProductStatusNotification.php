<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ProductStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Product $product,
        public string $status, // 'approved' | 'rejected'
        public ?string $reason = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $approved = $this->status === 'approved';

        return [
            'type' => 'product_status',
            'title' => 'Verifikasi listing',
            'message' => $approved
                ? 'Listing "'.$this->product->name.'" disetujui dan sekarang tayang di katalog.'
                : 'Listing "'.$this->product->name.'" ditolak. Alasan: '.($this->reason ?? '-'),
            'related_type' => 'product',
            'related_id' => $this->product->id,
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'status' => $this->status,
            'reason' => $this->reason,
        ];
    }
}
