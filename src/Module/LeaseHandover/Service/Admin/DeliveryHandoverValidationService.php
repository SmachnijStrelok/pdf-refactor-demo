<?php

namespace App\Module\LeaseHandover\Service\Admin;

use App\Entity\DeliveryHandover;
use App\Exception\ContainingCode\ActionNotAllowedException;
use App\Module\LeaseHandover\Enum\HandoverType;

class DeliveryHandoverValidationService
{
    /**
     * @throws ActionNotAllowedException
     */
    public function validateRequiredFields(DeliveryHandover $handover, HandoverType $type): void
    {
        if ($handover->getStreet() === null || $handover->getCity() === null) {
            throw new ActionNotAllowedException('Delivery address must be set before downloading the handover PDF.');
        }

        if ($type !== HandoverType::ReturnOnly && $handover->getPickupTime() === null) {
            throw new ActionNotAllowedException('Pickup time must be set for full or pickup-only handover PDFs.');
        }

        if ($type !== HandoverType::PickupOnly && $handover->getDropoffTime() === null) {
            throw new ActionNotAllowedException('Dropoff time must be set for full or return-only handover PDFs.');
        }
    }
}
