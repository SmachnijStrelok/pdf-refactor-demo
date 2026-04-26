<?php

namespace App\Entity\Lease\Termination;

enum ETNType: string
{
    case STANDARD = 'standard';
    case CUSTOM_POLICY = 'custom_policy';
    case NON_REFUNDABLE = 'Non refundable';
}
