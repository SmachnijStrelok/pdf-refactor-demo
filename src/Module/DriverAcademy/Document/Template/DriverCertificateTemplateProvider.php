<?php

declare(strict_types=1);

namespace App\Module\DriverAcademy\Document\Template;

use App\Component\Document\Dto\PageLayout;
use App\Component\Document\Dto\TemplateDefinition;

class DriverCertificateTemplateProvider
{
    public function __construct(
        private readonly string $kernelRootDir,
        private readonly string $pdfAssetBasePath,
    ) {
    }

    public function getTemplate(): TemplateDefinition
    {
        return new TemplateDefinition(
            templateName: 'driver-certificate.html.twig',
            templateDirectory: sprintf('%s/src/Resources/pdf-template/', $this->kernelRootDir),
        );
    }

    public function getAssetBasePath(): string
    {
        return $this->pdfAssetBasePath;
    }

    public function getPageLayout(): PageLayout
    {
        return new PageLayout(
            marginTop: '1.5cm',
            marginRight: '2cm',
            marginBottom: '1.5cm',
            marginLeft: '2cm',
        );
    }
}
