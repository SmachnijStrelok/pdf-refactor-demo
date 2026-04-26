<?php

namespace App\Module\LeaseHandover\Enum;

enum KeyCollectionMethod: string
{
    case AT_PICKUP_LOCATION = 'at_pickup_location';
    case AT_A_DIFFERENT_LOCATION = 'at_a_different_location';
    case PRE_DELIVERED = 'pre_delivered';
}
