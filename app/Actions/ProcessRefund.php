<?php

namespace App\Actions;

use App\Enums\AllocationType;
use App\Models\RevenueAllocation;
use App\Models\Subscription;
use App\ValueObjects\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProcessRefund
{
    /**
     * @return Collection<int, RevenueAllocation>
     */
    public function execute(Subscription $subscription, Carbon $refundedAt): Collection
    {
        return DB::transaction(function () use ($subscription, $refundedAt) {
            $subscription->loadMissing('payments.allocations');

            $clawbacks = collect();

            foreach ($subscription->payments as $payment) {
                $unusedRatio = $this->unusedRatio($subscription, $refundedAt);

                if ($unusedRatio <= 0) {
                    continue;
                }

                foreach ($payment->allocations as $allocation) {
                    if ($allocation->type !== AllocationType::Allocation) {
                        continue;
                    }

                    if (RevenueAllocation::query()
                        ->where('claws_back_allocation_id', $allocation->id)
                        ->exists()) {
                        continue;
                    }

                    $clawbackAmount = intdiv($allocation->amount_cents * $unusedRatio, 10000);

                    if ($clawbackAmount <= 0) {
                        continue;
                    }

                    $clawbacks->push(RevenueAllocation::query()->create([
                        'subscription_payment_id' => $payment->id,
                        'instructor_id' => $allocation->instructor_id,
                        'amount_cents' => -$clawbackAmount,
                        'type' => AllocationType::Clawback,
                        'claws_back_allocation_id' => $allocation->id,
                    ]));
                }
            }

            $subscription->update(['status' => 'cancelled']);

            return $clawbacks;
        });
    }

    private function unusedRatio(Subscription $subscription, Carbon $refundedAt): int
    {
        $totalSeconds = max(1, $subscription->starts_at->diffInSeconds($subscription->ends_at));
        $remainingSeconds = max(0, $refundedAt->diffInSeconds($subscription->ends_at, false));

        return (int) round(($remainingSeconds / $totalSeconds) * 10000);
    }
}
