<?php

namespace App\Component\PdfGenerator\Service;

use App\Component\PdfGenerator\Object\DeliveryHandover\DeliveryHandoverObject;
use App\Component\PdfGenerator\Pdf\FullDeliveryHandoverTemplate;
use App\Component\PdfGenerator\Pdf\PickupHandoverTemplate;
use App\Component\PdfGenerator\Pdf\ReturnHandoverTemplate;
use App\Component\PdfGenerator\PdfGenerator;
use App\Entity\DeliveryHandover;

readonly class DeliveryHandoverPdfBuilder
{
    public function __construct(private PdfGenerator $pdfGenerator)
    {
    }

    public function generateFullHandover(DeliveryHandover $handover): string
    {
        $report = new FullDeliveryHandoverTemplate(new DeliveryHandoverObject($handover));

        return $this->pdfGenerator->generate($report);
    }

    public function generatePickupOnly(DeliveryHandover $handover): string
    {
        $report = new PickupHandoverTemplate(new DeliveryHandoverObject($handover));

        return $this->pdfGenerator->generate($report);
    }

    public function generateReturnOnly(DeliveryHandover $handover): string
    {
        $report = new ReturnHandoverTemplate(new DeliveryHandoverObject($handover));

        return $this->pdfGenerator->generate($report);
    }
}
