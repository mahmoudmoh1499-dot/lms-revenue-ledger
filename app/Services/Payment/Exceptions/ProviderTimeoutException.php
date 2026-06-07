<?php

namespace App\Services\Payment\Exceptions;

use RuntimeException;

class ProviderTimeoutException extends RuntimeException
{
    public function __construct(public readonly string $probableExternalRef)
    {
        parent::__construct('Payment provider timed out after probable success.');
    }
}
