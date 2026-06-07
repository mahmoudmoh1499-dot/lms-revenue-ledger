<?php

namespace Database\Factories;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPlan>
 */
class SubscriptionPlanFactory extends Factory
{
    protected $model = SubscriptionPlan::class;

    public function definition(): array
    {
        return [
            'type' => 'monthly',
            'price_cents' => 10000,
            'duration_days' => 30,
        ];
    }

    public function monthly(): static
    {
        return $this->state(fn () => [
            'type' => 'monthly',
            'price_cents' => 10000,
            'duration_days' => 30,
        ]);
    }

    public function quarterly(): static
    {
        return $this->state(fn () => [
            'type' => 'quarterly',
            'price_cents' => 27000,
            'duration_days' => 90,
        ]);
    }

    public function annual(): static
    {
        return $this->state(fn () => [
            'type' => 'annual',
            'price_cents' => 100000,
            'duration_days' => 365,
        ]);
    }
}
