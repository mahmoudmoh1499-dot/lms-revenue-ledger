<?php

use App\Actions\ProcessRefund;
use App\Models\Subscription;
use App\Services\InstructorBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesLedgerFixtures;

uses(RefreshDatabase::class, CreatesLedgerFixtures::class);

it('reduces outstanding balance after proportional refund clawback', function () {
    $payment = $this->createPaidSubscription(amountCents: 10000, instructorCount: [1]);
    $instructor = $payment->allocations->first()->instructor;
    $subscription = Subscription::query()->findOrFail($payment->subscription_id);

    $balance = app(InstructorBalanceService::class);
    $before = $balance->summary($instructor)['outstanding_cents'];

    app(ProcessRefund::class)->execute($subscription->fresh(), now()->addDays(15));

    $after = $balance->summary($instructor->fresh())['outstanding_cents'];

    expect($after)->toBeLessThan($before)
        ->and($after)->toBeGreaterThan(0);
});
