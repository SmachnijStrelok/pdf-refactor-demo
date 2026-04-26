<?php

declare(strict_types=1);

namespace App\Module\LeaseHandover\Service\Document;

use App\Component\PdfGenerator\Object\DeliveryHandover\DeliveryHandoverObject;
use App\Entity\DeliveryHandover;
use App\Module\LeaseHandover\Dto\Document\DeliveryHandoverPayload;

final class DeliveryHandoverPayloadBuilder
{
    public function build(DeliveryHandover $handover): DeliveryHandoverPayload
    {
        return new DeliveryHandoverPayload(new DeliveryHandoverObject($handover));
    }
}
