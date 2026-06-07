<?php

namespace App\Models;

use App\Enums\ProviderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'payout_id',
        'idempotency_key',
        'external_ref',
        'status',
        'request_payload',
        'response_payload',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProviderStatus::class,
            'request_payload' => 'array',
            'response_payload' => 'array',
            'checked_at' => 'datetime',
        ];
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }
}
