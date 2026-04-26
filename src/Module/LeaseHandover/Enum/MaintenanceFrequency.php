<?php

namespace App\Module\LeaseHandover\Enum;

enum MaintenanceFrequency: string
{
    case WEEKLY = 'weekly';
    case BIWEEKLY = 'biweekly';
    case MONTHLY = 'monthly';
    case ON_DEMAND = 'on_demand';
}
