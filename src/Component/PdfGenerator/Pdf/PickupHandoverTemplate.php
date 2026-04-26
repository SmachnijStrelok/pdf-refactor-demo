<?php

namespace App\Component\PdfGenerator\Pdf;

use App\Component\PdfGenerator\Object\DeliveryHandover\DeliveryHandoverObject;

class PickupHandoverTemplate implements PdfTemplateInterface
{
    private DeliveryHandoverObject $object;

    public function __construct(DeliveryHandoverObject $object)
    {
        $this->object = $object;
    }

    public function getConfig(): array
    {
        return [
            'object' => $this->object,
        ];
    }

    public function getTwigFileName(): string
    {
        return 'pickup-handover.html.twig';
    }

    public function getLayoutConfig(): LayoutConfig
    {
        return new LayoutConfig(
            marginTop: '2cm',
            marginRight: '3cm',
            marginBottom: '2cm',
            marginLeft: '3cm',
        );
    }
}
