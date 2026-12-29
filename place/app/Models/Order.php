<?php

namespace App\Models;

use App\Enums\EscrowStatus;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'order_number',
        'checkout_id',
        'store_id',
        'user_id',
        'shipping_address_snapshot',
        'subtotal',
        'shipping_cost',
        'store_discount',
        'platform_discount_share',
        'commission_rate_snapshot',
        'commission_amount',
        'seller_net_amount',
        'status',
        'escrow_status',
        'paid_at',
        'shipped_at',
        'delivered_at',
        'completed_at',
    ];

    protected $casts = [
        'shipping_address_snapshot' => 'array',
        'commission_rate_snapshot' => 'decimal:2',
        'status' => OrderStatus::class,
        'escrow_status' => EscrowStatus::class,
        'paid_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function checkout()
    {
        return $this->belongsTo(Checkout::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusLogs()
    {
        return $this->hasMany(OrderStatusLog::class);
    }

    public function shipment()
    {
        return $this->hasOne(Shipment::class);
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function dispute()
    {
        return $this->hasOne(Dispute::class);
    }
}
