<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = [
        'order_item_id',
        'product_id',
        'store_id',
        'user_id',
        'rating',
        'comment',
        'is_anonymous',
        'seller_reply',
        'seller_replied_at',
    ];

    protected $casts = [
        'is_anonymous' => 'boolean',
        'seller_replied_at' => 'datetime',
    ];

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function images()
    {
        return $this->hasMany(ReviewImage::class);
    }
}
