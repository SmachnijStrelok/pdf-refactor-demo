<?php

namespace App\Entity\Lease\Cancellation;

enum CancellationPolicyType: string
{
    case STANDARD = 'standard';
    case FLEXIBLE = 'flexible';
    case CUSTOM_POLICY = 'custom_policy';
}
