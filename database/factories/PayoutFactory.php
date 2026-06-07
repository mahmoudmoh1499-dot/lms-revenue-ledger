<?php

namespace Database\Factories;

use App\Enums\PayoutStatus;
use App\Models\Instructor;
use App\Models\Payout;
use App\Models\PayoutBatch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payout>
 */
class PayoutFactory extends Factory
{
    protected $model = Payout::class;

    public function definition(): array
    {
        return [
            'payout_batch_id' => PayoutBatch::factory(),
            'instructor_id' => Instructor::factory(),
            'amount_cents' => 1000,
            'status' => PayoutStatus::Pending,
            'idempotency_key' => 'payout_'.Str::uuid(),
        ];
    }
}
