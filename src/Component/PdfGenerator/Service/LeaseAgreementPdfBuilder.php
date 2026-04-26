<?php

namespace App\Component\PdfGenerator\Service;

use App\Component\PdfGenerator\Object\LeaseAgreement\LeaseAgreementObject;
use App\Component\PdfGenerator\Pdf\LeaseAgreementTemplate;
use App\Component\PdfGenerator\PdfGenerator;
use App\Entity\Lease\LeaseProperty\LeaseQuoteInterface;
use App\Entity\LeaseAgreementConfig;

readonly class LeaseAgreementPdfBuilder
{
    public function __construct(private PdfGenerator $pdfGenerator)
    {
    }

    public function buildLeaseAgreementPdf(
        LeaseQuoteInterface $quote,
        ?LeaseAgreementConfig $config,
    ): string {
        $report = new LeaseAgreementTemplate(new LeaseAgreementObject($quote, $config));

        return $this->pdfGenerator->generate($report);
    }
}
