<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreCourier extends Model
{
    protected $fillable = [
        'store_id',
        'courier_code',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}
