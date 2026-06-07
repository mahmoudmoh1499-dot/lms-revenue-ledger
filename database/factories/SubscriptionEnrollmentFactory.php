<?php

namespace Database\Factories;

use App\Models\Instructor;
use App\Models\Subscription;
use App\Models\SubscriptionEnrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionEnrollment>
 */
class SubscriptionEnrollmentFactory extends Factory
{
    protected $model = SubscriptionEnrollment::class;

    public function definition(): array
    {
        return [
            'subscription_id' => Subscription::factory(),
            'instructor_id' => Instructor::factory(),
        ];
    }
}
