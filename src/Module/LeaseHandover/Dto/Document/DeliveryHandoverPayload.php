<?php

declare(strict_types=1);

namespace App\Module\LeaseHandover\Dto\Document;

use App\Component\PdfGenerator\Object\DeliveryHandover\DeliveryHandoverObject;

/**
 * Module-local DTO at the boundary between the LeaseHandover domain
 * and the shared Component\Document subsystem.
 *
 * The legacy DeliveryHandoverObject is still wrapped here on purpose —
 * see intentional debt #1.
 */
final readonly class DeliveryHandoverPayload
{
    public function __construct(
        private DeliveryHandoverObject $object,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toTemplateVariables(): array
    {
        return [
            'object' => $this->object,
        ];
    }
}
