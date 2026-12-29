<?php

namespace App\Models;

use App\Enums\StoreStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Store extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'user_id',
        'name',
        'slug',
        'description',
        'logo_path',
        'banner_path',
        'origin_area_id',
        'city',
        'status',
        'is_holiday',
        'rating_avg',
        'commission_override',
    ];

    protected $casts = [
        'status' => StoreStatus::class,
        'is_holiday' => 'boolean',
        'rating_avg' => 'decimal:2',
        'commission_override' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Store $store) {
            $store->uuid ??= (string) Str::uuid();
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function verification()
    {
        return $this->hasOne(StoreVerification::class);
    }

    public function couriers()
    {
        return $this->hasMany(StoreCourier::class);
    }

    public function followers()
    {
        return $this->hasMany(StoreFollower::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function wallet()
    {
        return $this->hasOne(StoreWallet::class);
    }

    public function bankAccounts()
    {
        return $this->hasMany(BankAccount::class);
    }

    public function withdrawals()
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function vouchers()
    {
        return $this->hasMany(Voucher::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }
}
