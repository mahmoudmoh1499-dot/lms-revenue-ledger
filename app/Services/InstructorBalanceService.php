<?php

namespace App\Services;

use App\Enums\AllocationType;
use App\Enums\PayoutStatus;
use App\Models\Instructor;
use App\Models\PayoutLine;
use App\Models\RevenueAllocation;
use Illuminate\Support\Facades\DB;

class InstructorBalanceService
{
    /**
     * @return array{owed_cents: int, paid_cents: int, outstanding_cents: int, pending_cents: int}
     */
    public function summary(Instructor $instructor): array
    {
        $owedCents = RevenueAllocation::query()
            ->where('instructor_id', $instructor->id)
            ->sum('amount_cents');

        $paidCents = PayoutLine::query()
            ->whereHas('payout', fn ($query) => $query
                ->where('instructor_id', $instructor->id)
                ->where('status', PayoutStatus::Succeeded))
            ->sum('amount_cents');

        $pendingCents = PayoutLine::query()
            ->whereHas('payout', fn ($query) => $query
                ->where('instructor_id', $instructor->id)
                ->whereIn('status', [PayoutStatus::Pending, PayoutStatus::Processing]))
            ->sum('amount_cents');

        $outstandingCents = max(0, $owedCents - $paidCents - $pendingCents);

        return [
            'owed_cents' => (int) $owedCents,
            'paid_cents' => (int) $paidCents,
            'outstanding_cents' => (int) $outstandingCents,
            'pending_cents' => (int) $pendingCents,
        ];
    }

    public function payableAllocationIds(Instructor $instructor): array
    {
        return RevenueAllocation::query()
            ->select('revenue_allocations.id')
            ->where('revenue_allocations.instructor_id', $instructor->id)
            ->where('revenue_allocations.amount_cents', '>', 0)
            ->where('revenue_allocations.type', AllocationType::Allocation)
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('payout_lines')
                    ->join('payouts', 'payouts.id', '=', 'payout_lines.payout_id')
                    ->whereColumn('payout_lines.revenue_allocation_id', 'revenue_allocations.id')
                    ->whereIn('payouts.status', [
                        PayoutStatus::Succeeded->value,
                        PayoutStatus::Pending->value,
                        PayoutStatus::Processing->value,
                    ]);
            })
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('revenue_allocations as clawbacks')
                    ->whereColumn('clawbacks.claws_back_allocation_id', 'revenue_allocations.id')
                    ->where('clawbacks.type', AllocationType::Clawback->value);
            })
            ->orderBy('revenue_allocations.id')
            ->pluck('revenue_allocations.id')
            ->all();
    }
}
