<?php

namespace App\Jobs;

use App\Actions\SettleInstructorPayout;
use App\Models\ProviderTransaction;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckProviderTransactionStatusJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(
        public readonly int $providerTransactionId,
    ) {}

    public function uniqueId(): string
    {
        return 'provider-status:'.$this->providerTransactionId;
    }

    public function handle(SettleInstructorPayout $settleInstructorPayout): void
    {
        $transaction = ProviderTransaction::query()->findOrFail($this->providerTransactionId);

        $settleInstructorPayout->finalizeFromStatusCheck($transaction);
    }
}
