<?php

namespace App\DataTransferObjects;

use App\Enums\ProviderStatus;

final readonly class ProviderStatusResult
{
    public function __construct(
        public ProviderStatus $status,
        public ?string $externalRef = null,
        public ?string $failureReason = null,
    ) {}
}
