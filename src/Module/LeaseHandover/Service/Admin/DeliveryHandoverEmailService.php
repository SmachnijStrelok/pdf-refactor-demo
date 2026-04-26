<?php

namespace App\Module\LeaseHandover\Service\Admin;

// FIDELITY NOTE
// -------------
// In the real codebase this class is ~250 lines. It composes the
// "send handover by email" use case end-to-end: fetches the handover,
// builds attachments, builds the email DTO, sends it, marks the
// handover as sent, and updates downstream tasks/notifications.
//
// What's preserved here: the prepareAttachments() method that calls
// pdfService->generate() and pdfService->buildFileName() — exactly
// the seam that the refactor had to keep stable.
// What's omitted: the buildEmail() switch over HandoverType, the
// EntityManager flush, the notification dispatch.

use App\Component\Email\ValueObject\EmailAttachmentByteString;
use App\Entity\Lease;
use App\Module\LeaseHandover\Dto\Request\Admin\DownloadHandoverPdfForm;
use App\Module\LeaseHandover\Dto\Request\Admin\SendEmailForm;

readonly class DeliveryHandoverEmailService
{
    public function __construct(
        // … other dependencies omitted
        private DeliveryHandoverPdfService $pdfService,
        // …
    ) {
    }

    /**
     * @return EmailAttachmentByteString[]
     */
    public function prepareAttachments(Lease $lease, SendEmailForm $form): array
    {
        $attachments = [];
        if ($form->attachPdf) {
            $downloadForm = new DownloadHandoverPdfForm();
            $downloadForm->type = $form->type;
            $attachments[] = new EmailAttachmentByteString(
                body: $this->pdfService->generate($lease, $downloadForm),
                name: $this->pdfService->buildFileName($lease, $downloadForm),
                mimeType: 'application/pdf',
            );
        }

        return $attachments;
    }
}
