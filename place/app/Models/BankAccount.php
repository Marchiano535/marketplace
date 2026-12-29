<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    protected $fillable = [
        'store_id',
        'bank_code',
        'account_number',
        'account_holder_name',
        'is_primary',
    ];

    protected $casts = [
        'account_number' => 'encrypted',
        'is_primary' => 'boolean',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function withdrawals()
    {
        return $this->hasMany(Withdrawal::class);
    }
}
