<?php

namespace App\Enums;

enum ProductCondition: string
{
    case BrandNew = 'brand_new';
    case LikeNew = 'like_new';
    case UsedGood = 'used_good';
    case HeavilyUsed = 'heavily_used';

    public function label(): string
    {
        return match ($this) {
            self::BrandNew => 'Brand New (Unused)',
            self::LikeNew => 'Like New',
            self::UsedGood => 'Used, Good Condition',
            self::HeavilyUsed => 'Used, Heavy',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}