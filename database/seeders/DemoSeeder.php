<?php

namespace Database\Seeders;

use App\Actions\AllocateSubscriptionPayment;
use App\Models\Instructor;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\SubscriptionEnrollment;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $plan = SubscriptionPlan::factory()->monthly()->create([
            'price_cents' => 10000,
        ]);

        $student = Student::factory()->create(['name' => 'Demo Student']);
        $instructors = Instructor::factory()->count(3)->create();

        $subscription = Subscription::factory()->create([
            'student_id' => $student->id,
            'subscription_plan_id' => $plan->id,
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->addDays(28),
        ]);

        foreach ($instructors as $instructor) {
            SubscriptionEnrollment::factory()->create([
                'subscription_id' => $subscription->id,
                'instructor_id' => $instructor->id,
            ]);
        }

        $payment = SubscriptionPayment::factory()->create([
            'subscription_id' => $subscription->id,
            'amount_cents' => 10000,
            'paid_at' => now()->subDay(),
            'idempotency_key' => 'demo-payment-'.Str::uuid(),
        ]);

        app(AllocateSubscriptionPayment::class)->execute($payment);
    }
}
