<?php

namespace App\Models;

use App\Enums\CheckoutPaymentStatus;
use Illuminate\Database\Eloquent\Model;

class Checkout extends Model
{
    protected $fillable = [
        'uuid',
        'invoice_number',
        'user_id',
        'idempotency_key',
        'subtotal',
        'shipping_total',
        'store_discount_total',
        'platform_discount',
        'platform_fee',
        'grand_total',
        'payment_status',
        'expires_at',
        'paid_at',
    ];

    protected $casts = [
        'payment_status' => CheckoutPaymentStatus::class,
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function voucherUsages()
    {
        return $this->hasMany(VoucherUsage::class);
    }
}
