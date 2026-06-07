<?php

namespace App\DataTransferObjects;

use App\Enums\ProviderOutcome;

final readonly class ProviderInitiateResult
{
    public function __construct(
        public ProviderOutcome $outcome,
        public ?string $externalRef = null,
        public ?string $failureReason = null,
    ) {}
}
