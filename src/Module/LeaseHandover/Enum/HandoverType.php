<?php

namespace App\Module\LeaseHandover\Enum;

enum HandoverType: string
{
    case Full = 'full';
    case PickupOnly = 'pickup_only';
    case ReturnOnly = 'return_only';
}
