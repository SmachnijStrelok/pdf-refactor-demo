<?php

declare(strict_types=1);

namespace App\Module\LeaseAgreement\Document\Dto;

use App\Component\PdfGenerator\Object\LeaseAgreement\LeaseAgreementObject;

/**
 * Module-local DTO at the boundary between the LeaseAgreement domain
 * and the shared Component\Document subsystem.
 *
 * The legacy LeaseAgreementObject is still wrapped here on purpose —
 * its role as the template's "report" variable is preserved verbatim.
 * See intentional debt #1 in docs/refactor/refactor-plan.md § E.
 */
final readonly class LeaseAgreementPayload
{
    public function __construct(
        private LeaseAgreementObject $report,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toTemplateVariables(): array
    {
        return [
            'report' => $this->report,
        ];
    }
}
