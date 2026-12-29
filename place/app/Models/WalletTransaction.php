<?php

namespace App\Models;

use App\Enums\WalletDirection;
use App\Enums\WalletTransactionType;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class WalletTransaction extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'store_wallet_id',
        'direction',
        'type',
        'amount',
        'balance_before',
        'balance_after',
        'reference_type',
        'reference_id',
        'description',
        'created_at',
    ];

    protected $casts = [
        'direction' => WalletDirection::class,
        'type' => WalletTransactionType::class,
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Wallet ledger bersifat immutable.'));
        static::deleting(fn () => throw new LogicException('Wallet ledger bersifat immutable.'));
    }

    public function wallet()
    {
        return $this->belongsTo(StoreWallet::class, 'store_wallet_id');
    }

    public function reference()
    {
        return $this->morphTo();
    }
}
