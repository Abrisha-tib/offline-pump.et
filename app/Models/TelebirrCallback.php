<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelebirrCallback extends Model
{
    use HasFactory;

    protected $fillable = [
        'telebirr_txn_id',
        'status',
        'processing_status',
        'payload',
        'raw_payload',
        'headers',
        'signature',
        'error_message',
        'processed_at',
    ];

    protected $casts = [
        'payload' => 'encrypted:array',
        'signature' => 'encrypted',
        'processed_at' => 'datetime',
    ];

    public function biller(): BelongsTo
    {
        return $this->belongsTo(Biller::class);
    }
}
