<?php

namespace Database\Factories;

use App\Enums\AllocationType;
use App\Models\Instructor;
use App\Models\RevenueAllocation;
use App\Models\SubscriptionPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RevenueAllocation>
 */
class RevenueAllocationFactory extends Factory
{
    protected $model = RevenueAllocation::class;

    public function definition(): array
    {
        return [
            'subscription_payment_id' => SubscriptionPayment::factory(),
            'instructor_id' => Instructor::factory(),
            'amount_cents' => 1000,
            'type' => AllocationType::Allocation,
            'claws_back_allocation_id' => null,
        ];
    }
}
