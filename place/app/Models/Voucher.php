<?php

namespace App\Models;

use App\Enums\VoucherDiscountType;
use App\Enums\VoucherOwnerType;
use App\Enums\VoucherTarget;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = [
        'owner_type',
        'store_id',
        'code',
        'target',
        'discount_type',
        'value',
        'max_discount',
        'min_spend',
        'quota',
        'used_count',
        'per_user_limit',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected $casts = [
        'owner_type' => VoucherOwnerType::class,
        'target' => VoucherTarget::class,
        'discount_type' => VoucherDiscountType::class,
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function usages()
    {
        return $this->hasMany(VoucherUsage::class);
    }
}
