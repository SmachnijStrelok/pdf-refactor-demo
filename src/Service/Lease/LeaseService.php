<?php

namespace App\Service\Lease;

// FIDELITY NOTE
// -------------
// In the real codebase this is the ~1500-line "god service" for the
// top-level Lease entity. It owns CRUD, quote pricing, agreement PDF,
// document upload, status transitions, and dozens of admin operations.
//
// What's preserved here: the getLeaseAgreementPdf method that
//   (a) builds the PDF filename,
//   (b) calls into the technical component to render the PDF, and
//   (c) builds the Symfony Response itself — the smell.
//
// What's omitted: every other method on this god service.

use App\Component\PdfGenerator\Service\LeaseAgreementPdfBuilder;
use App\Entity\LeaseAgreementConfig;
use App\Entity\LeaseQuote;
use Behat\Transliterator\Transliterator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

class LeaseService
{
    private LeaseAgreementPdfBuilder $pdfService;
    private EntityManagerInterface $em;
    // … many other injected services

    public function __construct(
        EntityManagerInterface $em,
        LeaseAgreementPdfBuilder $pdfService,
        // … many other injected services
    ) {
        $this->em = $em;
        $this->pdfService = $pdfService;
        // … many other assignments
    }

    public function getLeaseAgreementPdf(LeaseQuote $quote): Response
    {
        $fileName = sprintf(
            'FleetbaseLeaseAgreement_%s_%s.pdf',
            Transliterator::transliterate($quote->getClientName()),
            $quote->getLease()->getNumber()
        );
        $config = $this->findOrCreateLeaseAgreementConfig($quote);
        $pdf = $this->pdfService->buildLeaseAgreementPdf($quote, $config);

        return new Response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename=%s', $fileName),
        ]);
    }

    private function findOrCreateLeaseAgreementConfig(LeaseQuote $quote): LeaseAgreementConfig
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

    // … 1400+ more lines of unrelated methods on the god service
}
