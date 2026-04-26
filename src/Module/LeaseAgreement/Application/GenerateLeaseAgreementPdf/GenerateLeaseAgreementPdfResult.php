<?php

declare(strict_types=1);

namespace App\Module\LeaseAgreement\Application\GenerateLeaseAgreementPdf;

/**
 * HTTP-ready result of the GenerateLeaseAgreementPdf use case.
 *
 * Application-layer code returns this DTO; the controller wraps it in
 * a Symfony Response. The "controller builds Response inline" pattern
 * is intentional debt #3 — see docs/refactor/refactor-plan.md § E.
 */
final readonly class GenerateLeaseAgreementPdfResult
{
    public function __construct(
        public string $content,
        public string $fileName,
        public string $contentType = 'application/pdf',
    ) {
    }
}
