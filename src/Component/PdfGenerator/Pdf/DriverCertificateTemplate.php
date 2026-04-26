<?php

namespace App\Component\PdfGenerator\Pdf;

use App\Component\PdfGenerator\Object\DriverCertificate\DriverCertificateObject;

class DriverCertificateTemplate implements PdfTemplateInterface
{
    private DriverCertificateObject $object;

    public function __construct(DriverCertificateObject $object)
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
        return 'driver-certificate.html.twig';
    }

    public function getLayoutConfig(): LayoutConfig
    {
        return new LayoutConfig(
            marginTop: '1.5cm',
            marginRight: '2cm',
            marginBottom: '1.5cm',
            marginLeft: '2cm',
        );
    }
}
