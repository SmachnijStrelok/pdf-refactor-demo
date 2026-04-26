<?php

declare(strict_types=1);

namespace App\Module\LeaseAgreement\Infrastructure\Http\Admin\Controller;

use App\Entity\LeaseQuote;
use App\Module\LeaseAgreement\Application\GenerateLeaseAgreementPdf\GenerateLeaseAgreementPdf;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * New admin endpoint for the lease-agreement PDF download.
 *
 * Builds the Symfony `Response` inline rather than going through
 * `DocumentResponseFactory` — this is intentional debt #3
 * (see docs/refactor/refactor-plan.md § E).
 */
class LeaseAgreementPdfController extends AbstractController
{
    public function __construct(
        private readonly ManagerRegistry $doctrine,
        private readonly GenerateLeaseAgreementPdf $useCase,
    ) {
    }

    #[Route(
        path: '/admin/lease-agreement/{quoteId}/download',
        name: 'admin_lease_agreement_pdf_download',
        requirements: ['quoteId' => '\d+'],
        methods: ['GET'],
    )]
    public function download(int $quoteId): Response
    {
        $quote = $this->doctrine->getManager()->find(LeaseQuote::class, $quoteId);
        if ($quote === null) {
            return new Response('Quote not found', Response::HTTP_NOT_FOUND);
        }

        $result = $this->useCase->execute($quote);

        return new Response(
            content: $result->content,
            status: Response::HTTP_OK,
            headers: [
                'Content-Type' => $result->contentType,
                'Content-Disposition' => sprintf('attachment; filename=%s', $result->fileName),
            ],
        );
    }
}
