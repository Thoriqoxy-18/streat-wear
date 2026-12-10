<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case AwaitingPayment = 'awaiting_payment';
    case EscrowHeld = 'escrow_held';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Disputed = 'disputed';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Menunggu Pembayaran',
            self::EscrowHeld => 'Dana Ditahan (Escrow)',
            self::Shipped => 'Barang Dikirim',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::Disputed => 'Dalam Sengketa',
        };
    }

    public function step(): int
    {
        return match ($this) {
            self::AwaitingPayment => 1,
            self::EscrowHeld => 2,
            self::Shipped => 3,
            self::Completed => 4,
            default => 0,
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
