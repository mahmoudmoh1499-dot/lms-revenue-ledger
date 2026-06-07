<?php

namespace App\Models;

use App\Enums\AllocationType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RevenueAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'subscription_payment_id',
        'instructor_id',
        'amount_cents',
        'type',
        'claws_back_allocation_id',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'type' => AllocationType::class,
        ];
    }

    public function subscriptionPayment(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPayment::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    public function clawsBackAllocation(): BelongsTo
    {
        return $this->belongsTo(self::class, 'claws_back_allocation_id');
    }

    public function payoutLine(): HasOne
    {
        return $this->hasOne(PayoutLine::class);
    }
}
