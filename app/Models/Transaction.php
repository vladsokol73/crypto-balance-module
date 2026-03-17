<?php
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\TransactionType;
use App\Enums\TransactionStatus;

class Transaction extends Model
{
    protected $table = 'transactions';

    protected $fillable = [
        'user_id',
        'currency',
        'amount',
        'type',
        'status',
        'tx_hash',
    ];

    protected $casts = [
        'amount' => 'decimal:8',
        'currency' => 'string',
        'type' => TransactionType::class,
        'status' => TransactionStatus::class,
        'tx_hash' => 'string',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
