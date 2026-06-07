<?php

namespace App\Contracts;

use App\DataTransferObjects\ProviderInitiateResult;
use App\DataTransferObjects\ProviderStatusResult;
use App\Models\ProviderTransaction;

interface PaymentProviderInterface
{
    public function initiate(ProviderTransaction $transaction): ProviderInitiateResult;

    public function checkStatus(ProviderTransaction $transaction): ProviderStatusResult;
}
