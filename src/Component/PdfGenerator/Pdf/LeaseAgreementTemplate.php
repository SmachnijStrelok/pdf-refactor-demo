<?php

namespace App\Component\PdfGenerator\Pdf;

use App\Component\PdfGenerator\Object\LeaseAgreement\LeaseAgreementObject;

class LeaseAgreementTemplate implements PdfTemplateInterface
{
    private LeaseAgreementObject $report;

    public function __construct(LeaseAgreementObject $report)
    {
        $this->report = $report;
    }

    public function getConfig(): array
    {
        return [
            'report' => $this->report,
        ];
    }

    public function getTwigFileName(): string
    {
        return 'lease-agreement.html.twig';
    }

    public function getLayoutConfig(): LayoutConfig
    {
        return new LayoutConfig();
    }
}
