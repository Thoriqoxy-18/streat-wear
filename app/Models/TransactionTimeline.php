<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionTimeline extends Model
{
    protected $table = 'transaction_timeline';

    public $timestamps = true;

    protected $fillable = ['transaction_id', 'status', 'description', 'actor_id'];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return TransactionStatus::tryFrom($this->status)?->label() ?? $this->status;
    }
}
