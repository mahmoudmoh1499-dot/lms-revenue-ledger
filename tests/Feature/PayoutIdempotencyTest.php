<?php

use App\Actions\CreatePayoutBatch;
use App\Enums\PayoutStatus;
use App\Enums\ProviderOutcome;
use App\Jobs\ProcessInstructorPayoutJob;
use App\Models\Payout;
use App\Models\PayoutLine;
use App\Services\Payment\MockPaymentProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesLedgerFixtures;

uses(RefreshDatabase::class, CreatesLedgerFixtures::class);

beforeEach(function () {
    $this->provider = app(MockPaymentProvider::class);
    $this->provider->clearForcedOutcomes();
});

it('does not double pay when payout command runs twice', function () {
    $payment = $this->createPaidSubscription(amountCents: 10000, instructorCount: [1]);
    $instructor = $payment->allocations->first()->instructor;

    $this->provider->forceOutcome('payout:1:attempt:1', ProviderOutcome::Success);
    $this->provider->forceOutcome('payout:2:attempt:1', ProviderOutcome::Success);

    $batchOne = app(CreatePayoutBatch::class)->execute();
    ProcessInstructorPayoutJob::dispatchSync($batchOne->id, $instructor->id);

    $batchTwo = app(CreatePayoutBatch::class)->execute();
    ProcessInstructorPayoutJob::dispatchSync($batchTwo->id, $instructor->id);

    expect(Payout::query()->where('status', PayoutStatus::Succeeded)->count())->toBe(1)
        ->and(PayoutLine::query()->count())->toBe(1);
});

it('does not double pay when the same payout job is retried', function () {
    $payment = $this->createPaidSubscription(amountCents: 10000, instructorCount: [1]);
    $instructor = $payment->allocations->first()->instructor;

    $this->provider->forceOutcome('payout:1:attempt:1', ProviderOutcome::Success);

    $batch = app(CreatePayoutBatch::class)->execute();

    ProcessInstructorPayoutJob::dispatchSync($batch->id, $instructor->id);
    ProcessInstructorPayoutJob::dispatchSync($batch->id, $instructor->id);

    expect(Payout::query()->count())->toBe(1)
        ->and(PayoutLine::query()->count())->toBe(1)
        ->and(Payout::query()->first()->status)->toBe(PayoutStatus::Succeeded);
});
