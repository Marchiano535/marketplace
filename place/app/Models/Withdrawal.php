<?php

namespace App\Models;

use App\Enums\WithdrawalStatus;
use Illuminate\Database\Eloquent\Model;

class Withdrawal extends Model
{
    protected $fillable = [
        'uuid',
        'store_id',
        'bank_account_id',
        'amount',
        'status',
        'proof_path',
        'rejection_reason',
        'processed_by_admin_id',
        'processed_at',
    ];

    protected $casts = [
        'status' => WithdrawalStatus::class,
        'processed_at' => 'datetime',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function bankAccount()
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function processedBy()
    {
        return $this->belongsTo(Admin::class, 'processed_by_admin_id');
    }
}
