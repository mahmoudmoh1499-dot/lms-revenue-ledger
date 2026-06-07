<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    public function definition(): array
    {
        $startsAt = now();

        return [
            'student_id' => Student::factory(),
            'subscription_plan_id' => SubscriptionPlan::factory(),
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addDays(30),
            'status' => 'active',
        ];
    }
}
