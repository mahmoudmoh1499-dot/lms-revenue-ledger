<?php

namespace App\Services\Payment;

use App\Contracts\PaymentProviderInterface;
use App\DataTransferObjects\ProviderInitiateResult;
use App\DataTransferObjects\ProviderStatusResult;
use App\Enums\ProviderOutcome;
use App\Enums\ProviderStatus;
use App\Models\ProviderTransaction;
use App\Services\Payment\Exceptions\ProviderTimeoutException;

class MockPaymentProvider implements PaymentProviderInterface
{
    /** @var array<string, ProviderOutcome> */
    private array $forcedOutcomes = [];

    public function forceOutcome(string $idempotencyKey, ProviderOutcome $outcome): void
    {
        $this->forcedOutcomes[$idempotencyKey] = $outcome;
    }

    public function clearForcedOutcomes(): void
    {
        $this->forcedOutcomes = [];
    }

    public function initiate(ProviderTransaction $transaction): ProviderInitiateResult
    {
        $outcome = $this->resolveOutcome($transaction->idempotency_key);
        $externalRef = 'ext_'.$transaction->idempotency_key;

        if ($outcome === ProviderOutcome::Success) {
            $this->rememberSuccessfulTransfer($transaction->idempotency_key, $externalRef);

            return new ProviderInitiateResult(
                outcome: ProviderOutcome::Success,
                externalRef: $externalRef,
            );
        }

        if ($outcome === ProviderOutcome::Failed) {
            return new ProviderInitiateResult(
                outcome: ProviderOutcome::Failed,
                failureReason: 'Provider rejected payout permanently.',
            );
        }

        $this->rememberSuccessfulTransfer($transaction->idempotency_key, $externalRef);

        throw new ProviderTimeoutException($externalRef);
    }

    public function checkStatus(ProviderTransaction $transaction): ProviderStatusResult
    {
        $stored = cache()->get($this->cacheKey($transaction->idempotency_key));

        if ($stored === null) {
            return new ProviderStatusResult(
                status: ProviderStatus::Failed,
                failureReason: 'Unknown provider reference.',
            );
        }

        return new ProviderStatusResult(
            status: ProviderStatus::Succeeded,
            externalRef: $stored['external_ref'],
        );
    }

    private function resolveOutcome(string $idempotencyKey): ProviderOutcome
    {
        if (isset($this->forcedOutcomes[$idempotencyKey])) {
            return $this->forcedOutcomes[$idempotencyKey];
        }

        $roll = random_int(1, 100);

        if ($roll <= 60) {
            return ProviderOutcome::Success;
        }

        if ($roll <= 80) {
            return ProviderOutcome::Failed;
        }

        return ProviderOutcome::TimeoutAfterSuccess;
    }

    private function rememberSuccessfulTransfer(string $idempotencyKey, string $externalRef): void
    {
        cache()->put($this->cacheKey($idempotencyKey), [
            'external_ref' => $externalRef,
        ], now()->addDay());
    }

    private function cacheKey(string $idempotencyKey): string
    {
        return 'mock-provider:'.$idempotencyKey;
    }
}
