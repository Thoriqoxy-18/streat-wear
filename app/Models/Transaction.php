<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Transaction extends Model
{
    use SoftDeletes;

    public const REASON_LABELS = [
        'not_as_described' => 'Barang tidak sesuai deskripsi',
        'damaged' => 'Barang rusak',
        'not_received' => 'Barang tidak sampai',
        'other' => 'Lainnya',
    ];

    protected $fillable = [
        'code',
        'product_id',
        'offer_id',
        'buyer_id',
        'seller_id',
        'amount',
        'shipping_fee',
        'status',
        'payment_proof',
        'buyer_address',
        'notes',
        'shipping_tracking',
        'cancelled_reason',
        'snap_token',
        'snap_redirect_url',
        'payment_method',
        'dispute_reason_code',
        'dispute_reason',
        'dispute_evidence',
        'dispute_decision',
        'dispute_decided_by',
        'dispute_decided_at',
        'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TransactionStatus::class,
            'amount' => 'integer',
            'shipping_fee' => 'integer',
            'payment_proof' => 'array',
            'dispute_evidence' => 'array',
            'dispute_decided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Transaction $transaction) {
            if (empty($transaction->code)) {
                $transaction->code = 'CULTURE-'.strtoupper(Str::random(8));
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function timeline(): HasMany
    {
        return $this->hasMany(TransactionTimeline::class)->orderBy('created_at');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function getTotalAttribute(): int
    {
        return $this->amount + $this->shipping_fee;
    }

    public function getAmountFormattedAttribute(): string
    {
        return 'Rp '.number_format($this->amount, 0, ',', '.');
    }

    public function getTotalFormattedAttribute(): string
    {
        return 'Rp '.number_format($this->total, 0, ',', '.');
    }

    public function getPaymentProofUrlsAttribute(): array
    {
        return array_map(fn ($path) => url('storage/'.$path), $this->payment_proof ?? []);
    }

    public function getDisputeEvidenceUrlsAttribute(): array
    {
        return array_map(fn ($path) => url('storage/'.$path), $this->dispute_evidence ?? []);
    }

    public function getDisputeReasonLabelAttribute(): ?string
    {
        return self::REASON_LABELS[$this->dispute_reason_code] ?? null;
    }

    public function addTimeline(string $status, ?string $description = null, ?int $actorId = null): TransactionTimeline
    {
        return $this->timeline()->create([
            'status' => $status,
            'description' => $description,
            'actor_id' => $actorId,
        ]);
    }

    public function isParticipant(User $user): bool
    {
        return $this->buyer_id === $user->id || $this->seller_id === $user->id || $user->isAdmin();
    }
}
