<?php

declare(strict_types=1);

namespace App\Tests\Unit\Module\LeaseAgreement;

use App\Component\Document\Contract\DocumentRendererInterface;
use App\Component\Document\Dto\GeneratedDocument;
use App\Component\Document\Dto\PageLayout;
use App\Component\Document\Dto\RenderDocumentRequest;
use App\Component\Document\Dto\TemplateDefinition;
use App\Entity\Lease;
use App\Entity\LeaseAgreementConfig;
use App\Entity\LeaseQuote;
use App\Module\LeaseAgreement\Application\GenerateLeaseAgreementPdf\GenerateLeaseAgreementPdf;
use App\Module\LeaseAgreement\Document\Builder\LeaseAgreementPayloadBuilder;
use App\Module\LeaseAgreement\Document\Dto\LeaseAgreementPayload;
use App\Module\LeaseAgreement\Document\Template\LeaseAgreementTemplateProvider;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;

final class GenerateLeaseAgreementPdfTest extends TestCase
{
    public function testExecuteRendersDocumentAndReturnsResultWithFileName(): void
    {
        $lease = $this->createMock(Lease::class);
        $lease->method('getId')->willReturn(42);
        $lease->method('getNumber')->willReturn('L-2026-0001');

        $quote = $this->createMock(LeaseQuote::class);
        $quote->method('getLease')->willReturn($lease);
        $quote->method('getClientName')->willReturn('Acme Corp');

        $config = $this->createMock(LeaseAgreementConfig::class);

        $repo = $this->createMock(EntityRepository::class);
        $repo->method('findOneBy')->with(['leaseId' => 42])->willReturn($config);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->with(LeaseAgreementConfig::class)->willReturn($repo);
        $em->expects(self::never())->method('persist');
        $em->expects(self::never())->method('flush');

        $payload = $this->createMock(LeaseAgreementPayload::class);
        $payload->method('toTemplateVariables')->willReturn(['report' => 'mock']);

        $payloadBuilder = $this->createMock(LeaseAgreementPayloadBuilder::class);
        $payloadBuilder->expects(self::once())
            ->method('build')
            ->with($quote, $config)
            ->willReturn($payload);

        $template = new TemplateDefinition('lease-agreement.html.twig', '/tmp/pdf');
        $layout = PageLayout::default();
        $templateProvider = $this->createMock(LeaseAgreementTemplateProvider::class);
        $templateProvider->method('getTemplate')->willReturn($template);
        $templateProvider->method('getPageLayout')->willReturn($layout);

        $documentRenderer = $this->createMock(DocumentRendererInterface::class);
        $documentRenderer->expects(self::once())
            ->method('render')
            ->with(self::callback(function (RenderDocumentRequest $request) use ($template, $layout) {
                return $request->template === $template
                    && $request->pageLayout === $layout
                    && $request->templateVariables === ['report' => 'mock'];
            }))
            ->willReturn(new GeneratedDocument('PDF-bytes'));

        $useCase = new GenerateLeaseAgreementPdf(
            $em,
            $documentRenderer,
            $payloadBuilder,
            $templateProvider,
        );

        $result = $useCase->execute($quote);

        self::assertSame('PDF-bytes', $result->content);
        self::assertSame('FleetbaseLeaseAgreement_Acme Corp_L-2026-0001.pdf', $result->fileName);
        self::assertSame('application/pdf', $result->contentType);
    }

    public function testExecutePersistsConfigWhenMissing(): void
    {
        $lease = $this->createMock(Lease::class);
        $lease->method('getId')->willReturn(7);
        $lease->method('getNumber')->willReturn('L-2026-0002');

        $quote = $this->createMock(LeaseQuote::class);
        $quote->method('getLease')->willReturn($lease);
        $quote->method('getClientName')->willReturn('Beta Inc');

        $repo = $this->createMock(EntityRepository::class);
        $repo->method('findOneBy')->with(['leaseId' => 7])->willReturn(null);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repo);
        $em->expects(self::once())->method('persist');
        $em->expects(self::once())->method('flush');

        $payloadBuilder = $this->createMock(LeaseAgreementPayloadBuilder::class);
        $payloadBuilder->method('build')->willReturn(
            new LeaseAgreementPayload(
                $this->createMock(\App\Component\PdfGenerator\Object\LeaseAgreement\LeaseAgreementObject::class)
            )
        );

        $templateProvider = $this->createMock(LeaseAgreementTemplateProvider::class);
        $templateProvider->method('getTemplate')->willReturn(new TemplateDefinition('x', '/tmp'));
        $templateProvider->method('getPageLayout')->willReturn(PageLayout::default());

        $documentRenderer = $this->createMock(DocumentRendererInterface::class);
        $documentRenderer->method('render')->willReturn(new GeneratedDocument('bytes'));

        $useCase = new GenerateLeaseAgreementPdf(
            $em,
            $documentRenderer,
            $payloadBuilder,
            $templateProvider,
        );

        $useCase->execute($quote);
    }
}
