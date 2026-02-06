<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $fillable = [
        'type',
        'amount',
        'terminal',
        'card_last_four',
        'transaction_date',
        'balance_after',
        'category_id',
        'raw_message',
        'telegram_message_id',
        'categorized_by_ai',
    ];

    protected $casts = [
        'transaction_date' => 'datetime',
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'categorized_by_ai' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
