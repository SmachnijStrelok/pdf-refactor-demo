<?php

declare(strict_types=1);

namespace App\Module\LeaseAgreement\Document\Template;

use App\Component\Document\Dto\PageLayout;
use App\Component\Document\Dto\TemplateDefinition;

class LeaseAgreementTemplateProvider
{
    public function __construct(
        private readonly string $kernelRootDir,
        private readonly string $pdfAssetBasePath,
    ) {
    }

    public function getTemplate(): TemplateDefinition
    {
        return new TemplateDefinition(
            templateName: 'lease-agreement.html.twig',
            templateDirectory: sprintf('%s/src/Resources/pdf-template/', $this->kernelRootDir),
        );
    }

    public function getAssetBasePath(): string
    {
        return $this->pdfAssetBasePath;
    }

    public function getPageLayout(): PageLayout
    {
        return PageLayout::default();
    }
}
