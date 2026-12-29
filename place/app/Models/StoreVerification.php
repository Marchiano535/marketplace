<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreVerification extends Model
{
    protected $fillable = [
        'store_id',
        'ktp_number',
        'id_card_path',
        'selfie_path',
        'status',
        'reject_reason',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'ktp_number' => 'encrypted',
        'reviewed_at' => 'datetime',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }
}
