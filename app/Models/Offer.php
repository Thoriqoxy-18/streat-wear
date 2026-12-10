<?php

namespace App\Models;

use App\Enums\OfferStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Offer extends Model
{
    protected $fillable = [
        'product_id',
        'buyer_id',
        'seller_id',
        'parent_offer_id',
        'offered_price',
        'counter_price',
        'status',
        'message',
    ];

    protected function casts(): array
    {
        return [
            'status' => OfferStatus::class,
            'offered_price' => 'integer',
            'counter_price' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_offer_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_offer_id');
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class);
    }

    public function getEffectivePriceAttribute(): int
    {
        return $this->counter_price ?? $this->offered_price;
    }

    public function getOfferedPriceFormattedAttribute(): string
    {
        return 'Rp '.number_format($this->offered_price, 0, ',', '.');
    }

    public function getCounterPriceFormattedAttribute(): ?string
    {
        return $this->counter_price ? 'Rp '.number_format($this->counter_price, 0, ',', '.') : null;
    }

    public function isActive(): bool
    {
        return in_array($this->status, [OfferStatus::Pending, OfferStatus::Countered], true);
    }
}