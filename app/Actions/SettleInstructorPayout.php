<?php

namespace App\Actions;

use App\Contracts\PaymentProviderInterface;
use App\Enums\PayoutStatus;
use App\Enums\ProviderOutcome;
use App\Enums\ProviderStatus;
use App\Jobs\CheckProviderTransactionStatusJob;
use App\Models\Instructor;
use App\Models\Payout;
use App\Models\PayoutBatch;
use App\Models\PayoutLine;
use App\Models\ProviderTransaction;
use App\Models\RevenueAllocation;
use App\Services\InstructorBalanceService;
use App\Services\Payment\Exceptions\ProviderTimeoutException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SettleInstructorPayout
{
    public function __construct(
        private readonly InstructorBalanceService $balanceService,
        private readonly PaymentProviderInterface $paymentProvider,
    ) {}

    public function execute(int $batchId, int $instructorId): ?Payout
    {
        $batch = PayoutBatch::query()->findOrFail($batchId);
        $instructor = Instructor::query()->findOrFail($instructorId);

        $idempotencyKey = sprintf('batch:%d:instructor:%d', $batch->id, $instructor->id);

        $existing = Payout::query()->where('idempotency_key', $idempotencyKey)->first();

        if ($existing !== null) {
            if ($existing->status === PayoutStatus::Pending || $existing->status === PayoutStatus::Processing) {
                $this->processProviderPayment($existing);
            }

            return $existing;
        }

        return DB::transaction(function () use ($batch, $instructor, $idempotencyKey) {
            $allocationIds = $this->balanceService->payableAllocationIds($instructor);

            if ($allocationIds === []) {
                return null;
            }

            $allocations = RevenueAllocation::query()
                ->whereIn('id', $allocationIds)
                ->lockForUpdate()
                ->get();

            $amountCents = (int) $allocations->sum('amount_cents');

            if ($amountCents <= 0) {
                return null;
            }

            $payout = Payout::query()->create([
                'payout_batch_id' => $batch->id,
                'instructor_id' => $instructor->id,
                'amount_cents' => $amountCents,
                'status' => PayoutStatus::Pending,
                'idempotency_key' => $idempotencyKey,
            ]);

            foreach ($allocations as $allocation) {
                PayoutLine::query()->create([
                    'payout_id' => $payout->id,
                    'revenue_allocation_id' => $allocation->id,
                    'amount_cents' => $allocation->amount_cents,
                ]);
            }

            return $this->processProviderPayment($payout->fresh(['lines', 'instructor']));
        });
    }

    private function processProviderPayment(Payout $payout): Payout
    {
        if ($payout->status === PayoutStatus::Succeeded) {
            return $payout;
        }

        $payout->update(['status' => PayoutStatus::Processing]);

        $attempt = $payout->providerTransactions()->count() + 1;
        $providerKey = sprintf('payout:%d:attempt:%d', $payout->id, $attempt);

        $transaction = ProviderTransaction::query()->firstOrCreate(
            ['idempotency_key' => $providerKey],
            [
                'payout_id' => $payout->id,
                'status' => ProviderStatus::Pending,
                'request_payload' => [
                    'amount_cents' => $payout->amount_cents,
                    'account_id' => $payout->instructor->external_payout_account_id,
                ],
            ]
        );

        if ($transaction->status === ProviderStatus::Succeeded) {
            $payout->update(['status' => PayoutStatus::Succeeded]);

            return $payout->fresh();
        }

        if ($transaction->status === ProviderStatus::Failed) {
            $this->releaseFailedPayout($payout);

            return $payout->fresh();
        }

        try {
            $result = $this->paymentProvider->initiate($transaction);

            if ($result->outcome === ProviderOutcome::Success) {
                $this->markProviderSucceeded($transaction, $result->externalRef);
                $payout->update(['status' => PayoutStatus::Succeeded]);
            } elseif ($result->outcome === ProviderOutcome::Failed) {
                $this->markProviderFailed($transaction, $result->failureReason);
                $this->releaseFailedPayout($payout);
            }
        } catch (ProviderTimeoutException $exception) {
            $transaction->update([
                'response_payload' => [
                    'timeout' => true,
                    'probable_external_ref' => $exception->probableExternalRef,
                ],
            ]);

            CheckProviderTransactionStatusJob::dispatch($transaction->id);
        }

        return $payout->fresh();
    }

    public function finalizeFromStatusCheck(ProviderTransaction $transaction): void
    {
        if ($transaction->status !== ProviderStatus::Pending) {
            return;
        }

        $status = $this->paymentProvider->checkStatus($transaction);

        if ($status->status === ProviderStatus::Succeeded) {
            $this->markProviderSucceeded($transaction, $status->externalRef);
            $transaction->payout->update(['status' => PayoutStatus::Succeeded]);

            return;
        }

        if ($status->status === ProviderStatus::Failed) {
            $this->markProviderFailed($transaction, $status->failureReason);
            $this->releaseFailedPayout($transaction->payout);
        }
    }

    private function markProviderSucceeded(ProviderTransaction $transaction, ?string $externalRef): void
    {
        $transaction->update([
            'status' => ProviderStatus::Succeeded,
            'external_ref' => $externalRef ?? $transaction->external_ref ?? 'ext_'.Str::uuid(),
            'checked_at' => now(),
        ]);
    }

    private function markProviderFailed(ProviderTransaction $transaction, ?string $reason): void
    {
        $transaction->update([
            'status' => ProviderStatus::Failed,
            'response_payload' => array_merge($transaction->response_payload ?? [], [
                'failure_reason' => $reason,
            ]),
            'checked_at' => now(),
        ]);
    }

    private function releaseFailedPayout(Payout $payout): void
    {
        DB::transaction(function () use ($payout) {
            $payout->lines()->delete();
            $payout->update(['status' => PayoutStatus::Failed]);
        });
    }
}
