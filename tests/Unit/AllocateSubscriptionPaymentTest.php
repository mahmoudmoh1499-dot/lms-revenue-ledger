<?php

use App\Actions\AllocateSubscriptionPayment;
use App\Models\Instructor;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\Subscription;
use App\Models\Student;
use App\Models\SubscriptionEnrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesLedgerFixtures;

uses(RefreshDatabase::class, CreatesLedgerFixtures::class);

it('allocates platform cut and splits instructor pool equally', function () {
    $payment = $this->createPaidSubscription(amountCents: 10000, instructorCount: [3]);

    expect($payment->allocations)->toHaveCount(3)
        ->and($payment->allocations->sum('amount_cents'))->toBe(6999);
});

it('is idempotent when allocation runs twice for the same payment', function () {
    $payment = $this->createPaidSubscription(amountCents: 10000, instructorCount: [2]);

    $secondRun = app(AllocateSubscriptionPayment::class)->execute($payment->fresh());

    expect($secondRun)->toHaveCount(2)
        ->and(SubscriptionPayment::query()->count())->toBe(1)
        ->and($payment->allocations()->count())->toBe(2);
});

it('assigns remainder cents to the platform by not allocating them', function () {
    $plan = SubscriptionPlan::factory()->create(['price_cents' => 100]);
    $subscription = Subscription::factory()->create([
        'subscription_plan_id' => $plan->id,
    ]);

    $instructors = Instructor::factory()->count(3)->create();

    foreach ($instructors as $instructor) {
        SubscriptionEnrollment::factory()->create([
            'subscription_id' => $subscription->id,
            'instructor_id' => $instructor->id,
        ]);
    }

    $payment = SubscriptionPayment::factory()->create([
        'subscription_id' => $subscription->id,
        'amount_cents' => 100,
    ]);

    app(AllocateSubscriptionPayment::class)->execute($payment);

    expect($payment->allocations()->sum('amount_cents'))->toBe(69);
});
