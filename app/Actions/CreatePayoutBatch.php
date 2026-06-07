<?php

namespace App\Actions;

use App\Models\Instructor;
use App\Models\PayoutBatch;
use App\Services\InstructorBalanceService;
use App\Jobs\ProcessInstructorPayoutJob;
use Illuminate\Support\Str;

class CreatePayoutBatch
{
    public function __construct(
        private readonly InstructorBalanceService $balanceService,
    ) {}

    public function execute(): PayoutBatch
    {
        $batch = PayoutBatch::query()->create([
            'run_id' => (string) Str::uuid(),
            'status' => 'running',
            'started_at' => now(),
        ]);

        $instructorIds = Instructor::query()
            ->pluck('id')
            ->filter(function (int $instructorId) {
                return count($this->balanceService->payableAllocationIds(
                    Instructor::query()->findOrFail($instructorId)
                )) > 0;
            });

        foreach ($instructorIds as $instructorId) {
            ProcessInstructorPayoutJob::dispatch($batch->id, $instructorId);
        }

        return $batch;
    }
}
