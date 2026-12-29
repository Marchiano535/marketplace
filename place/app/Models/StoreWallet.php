<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreWallet extends Model
{
    protected $fillable = [
        'store_id',
        'available_balance',
        'pending_balance',
        'withdrawal_hold_balance',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function transactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }
}
