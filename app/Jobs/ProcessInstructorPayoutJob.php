<?php

namespace App\Jobs;

use App\Actions\SettleInstructorPayout;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessInstructorPayoutJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $batchId,
        public readonly int $instructorId,
    ) {}

    public function uniqueId(): string
    {
        return sprintf('payout-batch:%d:instructor:%d', $this->batchId, $this->instructorId);
    }

    public function handle(SettleInstructorPayout $settleInstructorPayout): void
    {
        $settleInstructorPayout->execute($this->batchId, $this->instructorId);
    }
}
