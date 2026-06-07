<?php

namespace App\Actions;

use App\Enums\AllocationType;
use App\Models\RevenueAllocation;
use App\Models\SubscriptionPayment;
use App\ValueObjects\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AllocateSubscriptionPayment
{
    /**
     * @return Collection<int, RevenueAllocation>
     */
    public function execute(SubscriptionPayment $payment): Collection
    {
        $existing = RevenueAllocation::query()
            ->where('subscription_payment_id', $payment->id)
            ->get();

        if ($existing->isNotEmpty()) {
            return $existing;
        }

        return DB::transaction(function () use ($payment) {
            $payment->loadMissing('subscription.enrollments.instructor');

            $instructors = $payment->subscription
                ->enrollments
                ->pluck('instructor_id')
                ->unique()
                ->values();

            $paymentMoney = Money::fromCents($payment->amount_cents);
            $platformSharePercent = (int) config('revenue.platform_share_percent', 30);
            $instructorPool = $paymentMoney->subtract($paymentMoney->percentage($platformSharePercent));

            if ($instructors->isEmpty() || $instructorPool->cents === 0) {
                return collect();
            }

            $split = $instructorPool->splitEqually($instructors->count());
            $allocations = collect();

            foreach ($instructors as $index => $instructorId) {
                $shareCents = $split['shares'][$index] ?? 0;

                if ($shareCents <= 0) {
                    continue;
                }

                $allocations->push(RevenueAllocation::query()->create([
                    'subscription_payment_id' => $payment->id,
                    'instructor_id' => $instructorId,
                    'amount_cents' => $shareCents,
                    'type' => AllocationType::Allocation,
                ]));
            }

            return $allocations;
        });
    }
}
