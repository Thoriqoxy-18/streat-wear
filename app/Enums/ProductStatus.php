<?php

namespace App\Enums;

enum ProductStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Sold = 'sold';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Verifikasi',
            self::Approved => 'Aktif',
            self::Rejected => 'Ditolak',
            self::Sold => 'Terjual',
            self::Archived => 'Diarsipkan',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}