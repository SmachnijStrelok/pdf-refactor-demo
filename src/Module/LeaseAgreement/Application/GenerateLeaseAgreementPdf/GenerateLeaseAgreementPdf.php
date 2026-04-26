<?php

declare(strict_types=1);

namespace App\Module\LeaseAgreement\Application\GenerateLeaseAgreementPdf;

use App\Component\Document\Contract\DocumentRendererInterface;
use App\Component\Document\Dto\RenderDocumentRequest;
use App\Entity\LeaseAgreementConfig;
use App\Entity\LeaseQuote;
use App\Module\LeaseAgreement\Document\Builder\LeaseAgreementPayloadBuilder;
use App\Module\LeaseAgreement\Document\Template\LeaseAgreementTemplateProvider;
use Behat\Transliterator\Transliterator;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Application-layer use case for the admin lease-agreement PDF download.
 *
 * Replaces the legacy `App\Service\Lease\LeaseService::getLeaseAgreementPdf`
 * for the new module-internal admin endpoint. The legacy entry point
 * still exists at the legacy URL (commit 7 deletes it).
 *
 * The fidelity of the synthetic baseline differs from the after-snapshot:
 * the synthetic project does not have a `LeaseAgreement` entity, so this
 * use case takes a `LeaseQuote` directly and looks up / creates the
 * `LeaseAgreementConfig` (preserving the legacy "find or create" shape).
 */
final class GenerateLeaseAgreementPdf
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly DocumentRendererInterface $documentRenderer,
        private readonly LeaseAgreementPayloadBuilder $payloadBuilder,
        private readonly LeaseAgreementTemplateProvider $templateProvider,
    ) {
    }

    public function execute(LeaseQuote $quote): GenerateLeaseAgreementPdfResult
    {
        $config = $this->findOrCreateConfig($quote);
        $payload = $this->payloadBuilder->build($quote, $config);

        $document = $this->documentRenderer->render(new RenderDocumentRequest(
            template: $this->templateProvider->getTemplate(),
            templateVariables: array_merge($payload->toTemplateVariables(), [
                'assetBasePath' => $this->templateProvider->getAssetBasePath(),
            ]),
            pageLayout: $this->templateProvider->getPageLayout(),
        ));

        $fileName = sprintf(
            'FleetbaseLeaseAgreement_%s_%s.pdf',
            Transliterator::transliterate($quote->getClientName()),
            $quote->getLease()->getNumber(),
        );

        return new GenerateLeaseAgreementPdfResult($document->content, $fileName);
    }

    private function findOrCreateConfig(LeaseQuote $quote): LeaseAgreementConfig
    {
        $config = $this->em->getRepository(LeaseAgreementConfig::class)
            ->findOneBy(['leaseId' => $quote->getLease()->getId()]);
        if ($config === null) {
            $config = new LeaseAgreementConfig($quote->getLease());
            $this->em->persist($config);
            $this->em->flush();
        }

        return $config;
    }
}
