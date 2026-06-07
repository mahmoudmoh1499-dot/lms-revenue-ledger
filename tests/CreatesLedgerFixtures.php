<?php

namespace Tests;

use App\Actions\AllocateSubscriptionPayment;
use App\Models\Instructor;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\SubscriptionEnrollment;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Str;

trait CreatesLedgerFixtures
{
    protected function createPaidSubscription(
        int $amountCents = 10000,
        array $instructorCount = [3],
        ?string $idempotencyKey = null,
    ): SubscriptionPayment {
        $plan = SubscriptionPlan::factory()->monthly()->create([
            'price_cents' => $amountCents,
        ]);

        $subscription = Subscription::factory()->create([
            'student_id' => Student::factory(),
            'subscription_plan_id' => $plan->id,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        $instructors = Instructor::factory()->count($instructorCount[0] ?? 3)->create();

        foreach ($instructors as $instructor) {
            SubscriptionEnrollment::factory()->create([
                'subscription_id' => $subscription->id,
                'instructor_id' => $instructor->id,
            ]);
        }

        $payment = SubscriptionPayment::factory()->create([
            'subscription_id' => $subscription->id,
            'amount_cents' => $amountCents,
            'paid_at' => now(),
            'idempotency_key' => $idempotencyKey ?? 'pay_'.Str::uuid(),
        ]);

        app(AllocateSubscriptionPayment::class)->execute($payment);

        return $payment->fresh(['allocations']);
    }
}
