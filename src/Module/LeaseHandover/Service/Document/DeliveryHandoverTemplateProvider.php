<?php

declare(strict_types=1);

namespace App\Module\LeaseHandover\Service\Document;

use App\Component\Document\Dto\PageLayout;
use App\Component\Document\Dto\TemplateDefinition;
use App\Module\LeaseHandover\Enum\HandoverType;

class DeliveryHandoverTemplateProvider
{
    private const TEMPLATES = [
        'full' => 'full-delivery-handover.html.twig',
        'pickup_only' => 'pickup-handover.html.twig',
        'return_only' => 'return-handover.html.twig',
    ];

    public function __construct(
        private readonly string $kernelRootDir,
        private readonly string $pdfAssetBasePath,
    ) {
    }

    public function getTemplate(HandoverType $type): TemplateDefinition
    {
        return new TemplateDefinition(
            templateName: self::TEMPLATES[$type->value],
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
            marginTop: '2cm',
            marginRight: '3cm',
            marginBottom: '2cm',
            marginLeft: '3cm',
        );
    }
}
