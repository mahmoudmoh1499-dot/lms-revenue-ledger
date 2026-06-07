<?php

namespace App\Enums;

enum ProviderOutcome: string
{
    case Success = 'success';
    case Failed = 'failed';
    case TimeoutAfterSuccess = 'timeout_after_success';
}
