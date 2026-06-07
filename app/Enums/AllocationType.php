<?php

namespace App\Enums;

enum AllocationType: string
{
    case Allocation = 'allocation';
    case Clawback = 'clawback';
}
