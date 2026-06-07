<?php

namespace Database\Factories;

use App\Models\PayoutBatch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PayoutBatch>
 */
class PayoutBatchFactory extends Factory
{
    protected $model = PayoutBatch::class;

    public function definition(): array
    {
        return [
            'run_id' => (string) Str::uuid(),
            'status' => 'running',
            'started_at' => now(),
            'completed_at' => null,
        ];
    }
}
