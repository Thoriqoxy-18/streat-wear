<?php

namespace App\Models;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'seller_id',
        'category_id',
        'name',
        'slug',
        'description',
        'brand',
        'size',
        'condition',
        'price',
        'original_price',
        'is_negotiable',
        'status',
        'rejection_reason',
        'images',
        'verified_by',
        'verified_at',
        'view_count',
    ];

    protected function casts(): array
    {
        return [
            'condition' => ProductCondition::class,
            'status' => ProductStatus::class,
            'images' => 'array',
            'price' => 'integer',
            'original_price' => 'integer',
            'is_negotiable' => 'boolean',
            'view_count' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            if (empty($product->slug) && $product->name) {
                $product->slug = Str::slug($product->name).'-'.Str::lower(Str::random(6));
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /* Relationships */
    /* ------------------------------------------------------------------ */

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /* ------------------------------------------------------------------ */
    /* Accessors */
    /* ------------------------------------------------------------------ */

    public function getImageUrlsAttribute(): array
    {
        return array_map(fn ($path) => url('storage/'.$path), $this->images ?? []);
    }

    public function getCoverImageAttribute(): ?string
    {
        return empty($this->images) ? null : url('storage/'.$this->images[0]);
    }

    public function getPriceFormattedAttribute(): string
    {
        return 'Rp '.number_format($this->price, 0, ',', '.');
    }

    public function getDiscountPercentAttribute(): ?int
    {
        if (! $this->original_price || $this->original_price <= $this->price) {
            return null;
        }

        return (int) round((($this->original_price - $this->price) / $this->original_price) * 100);
    }

    /* ------------------------------------------------------------------ */
    /* Scopes / filters */
    /* ------------------------------------------------------------------ */

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Approved);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $term
            ? $query->where(function (Builder $q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('brand', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            })
            : $query;
    }

    public function scopeFilters(Builder $query, array $filters): Builder
    {
        $in = fn ($value) => array_values(array_filter(array_map('trim', explode(',', (string) $value))));

        return $query
            ->when($filters['category'] ?? null, fn (Builder $q, $v) => $q->whereIn('category_id', $in($v)))
            ->when($filters['brand'] ?? null, fn (Builder $q, $v) => $q->whereIn('brand', $in($v)))
            ->when($filters['size'] ?? null, fn (Builder $q, $v) => $q->whereIn('size', $in($v)))
            ->when($filters['condition'] ?? null, fn (Builder $q, $v) => $q->whereIn('condition', $in($v)))
            ->when($filters['min_price'] ?? null, fn (Builder $q, $v) => $q->where('price', '>=', (int) $v))
            ->when($filters['max_price'] ?? null, fn (Builder $q, $v) => $q->where('price', '<=', (int) $v))
            ->when($filters['negotiable'] ?? null, fn (Builder $q, $v) => $q->where('is_negotiable', filter_var($v, FILTER_VALIDATE_BOOLEAN)))
            ->when($filters['sort'] ?? null, fn (Builder $q, $v) => match ($v) {
                'newest' => $q->orderByDesc('created_at'),
                'oldest' => $q->orderBy('created_at'),
                'price_asc' => $q->orderBy('price'),
                'price_desc' => $q->orderByDesc('price'),
                'most_viewed' => $q->orderByDesc('view_count'),
                default => $q->orderByDesc('created_at'),
            });
    }

    public function rating(): array
    {
        $avg = $this->reviews()->avg('rating');
        $count = $this->reviews()->count();

        return [
            'average' => $avg ? round((float) $avg, 1) : 0.0,
            'count' => (int) $count,
        ];
    }

    public function getRatingAttribute(): array
    {
        return $this->rating();
    }
}
