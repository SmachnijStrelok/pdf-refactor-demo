<?php

declare(strict_types=1);

namespace App\Module\LeaseAgreement\Document\Builder;

use App\Component\PdfGenerator\Object\LeaseAgreement\LeaseAgreementObject;
use App\Entity\Lease\LeaseProperty\LeaseQuoteInterface;
use App\Entity\LeaseAgreementConfig;
use App\Module\LeaseAgreement\Document\Dto\LeaseAgreementPayload;

/**
 * Builds the template payload for a lease agreement PDF.
 *
 * Entity-graph traversal stays inside the LeaseAgreement module (not in
 * the shared Document component). The legacy LeaseAgreementObject is
 * still used internally for template compatibility — see intentional
 * debt #1.
 */
final class LeaseAgreementPayloadBuilder
{
    public function build(
        LeaseQuoteInterface $quote,
        ?LeaseAgreementConfig $config,
    ): LeaseAgreementPayload {
        return new LeaseAgreementPayload(new LeaseAgreementObject($quote, $config));
    }
}
