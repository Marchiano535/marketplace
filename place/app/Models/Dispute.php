<?php

namespace App\Models;

use App\Enums\DisputeStatus;
use Illuminate\Database\Eloquent\Model;

class Dispute extends Model
{
    protected $fillable = [
        'uuid',
        'order_id',
        'user_id',
        'store_id',
        'reason',
        'status',
        'resolution',
        'refund_amount',
        'resolved_by_admin_id',
        'resolved_at',
    ];

    protected $casts = [
        'status' => DisputeStatus::class,
        'resolved_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function resolvedBy()
    {
        return $this->belongsTo(Admin::class, 'resolved_by_admin_id');
    }

    public function messages()
    {
        return $this->hasMany(DisputeMessage::class);
    }
}
