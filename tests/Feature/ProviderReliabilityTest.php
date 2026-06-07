<?php

use App\Actions\CreatePayoutBatch;
use App\Actions\SettleInstructorPayout;
use App\Enums\PayoutStatus;
use App\Enums\ProviderOutcome;
use App\Enums\ProviderStatus;
use App\Jobs\CheckProviderTransactionStatusJob;
use App\Jobs\ProcessInstructorPayoutJob;
use App\Models\Payout;
use App\Models\ProviderTransaction;
use App\Services\Payment\MockPaymentProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesLedgerFixtures;

uses(RefreshDatabase::class, CreatesLedgerFixtures::class);

beforeEach(function () {
    $this->provider = app(MockPaymentProvider::class);
    $this->provider->clearForcedOutcomes();
});

it('resolves timeout via status check without duplicate payout', function () {
    $payment = $this->createPaidSubscription(amountCents: 10000, instructorCount: [1]);
    $instructor = $payment->allocations->first()->instructor;

    $this->provider->forceOutcome('payout:1:attempt:1', ProviderOutcome::TimeoutAfterSuccess);

    $batch = app(CreatePayoutBatch::class)->execute();
    ProcessInstructorPayoutJob::dispatchSync($batch->id, $instructor->id);

    $payout = Payout::query()->first();
    expect($payout->status)->toBe(PayoutStatus::Processing);

    $transaction = ProviderTransaction::query()->first();
    CheckProviderTransactionStatusJob::dispatchSync($transaction->id);
    CheckProviderTransactionStatusJob::dispatchSync($transaction->id);

    expect(Payout::query()->count())->toBe(1)
        ->and($payout->fresh()->status)->toBe(PayoutStatus::Succeeded)
        ->and(ProviderTransaction::query()->where('status', ProviderStatus::Succeeded)->count())->toBe(1);
});

it('handles duplicate success confirmations safely', function () {
    $payment = $this->createPaidSubscription(amountCents: 10000, instructorCount: [1]);
    $instructor = $payment->allocations->first()->instructor;

    $this->provider->forceOutcome('payout:1:attempt:1', ProviderOutcome::Success);

    $batch = app(CreatePayoutBatch::class)->execute();
    ProcessInstructorPayoutJob::dispatchSync($batch->id, $instructor->id);

    $transaction = ProviderTransaction::query()->first();
    app(SettleInstructorPayout::class)->finalizeFromStatusCheck($transaction);
    app(SettleInstructorPayout::class)->finalizeFromStatusCheck($transaction->fresh());

    expect(Payout::query()->where('status', PayoutStatus::Succeeded)->count())->toBe(1);
});
