<?php

namespace App\Console\Commands;

use App\Actions\CreatePayoutBatch;
use Illuminate\Console\Command;

class RunInstructorPayouts extends Command
{
    protected $signature = 'payouts:run';

    protected $description = 'Create a payout batch and queue instructor payout jobs';

    public function handle(CreatePayoutBatch $createPayoutBatch): int
    {
        $batch = $createPayoutBatch->execute();

        $this->info(sprintf('Payout batch %s queued.', $batch->run_id));

        return self::SUCCESS;
    }
}
