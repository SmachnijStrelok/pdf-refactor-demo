<?php

declare(strict_types=1);

namespace App\Module\LeaseHandover\Service\Document;

use App\Entity\Lease;
use App\Module\LeaseHandover\Enum\HandoverType;

final class DeliveryHandoverFilenameBuilder
{
    public function build(Lease $lease, HandoverType $type): string
    {
        $driverName = $lease->getLeaseDetails()?->getName();
        $leaseNumber = $lease->getNumber();

        $name = match ($type) {
            HandoverType::Full => $driverName !== null
                ? sprintf('Full Delivery Handover for %s_%s', $driverName, $leaseNumber)
                : sprintf('delivery-handover - %s', $leaseNumber),
            HandoverType::PickupOnly => $driverName !== null
                ? sprintf('Pickup details for %s_%s', $driverName, $leaseNumber)
                : sprintf('pickup-only - %s', $leaseNumber),
            HandoverType::ReturnOnly => $driverName !== null
                ? sprintf('Return details for %s_%s', $driverName, $leaseNumber)
                : sprintf('return-only - %s', $leaseNumber),
        };

        return sprintf('%s.pdf', $name);
    }
}
