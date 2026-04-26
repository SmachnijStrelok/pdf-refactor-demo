<?php

namespace App\Module\LeaseHandover\Service\Admin;

use App\Component\PdfGenerator\Service\DeliveryHandoverPdfBuilder;
use App\Entity\Lease;
use App\Exception\ContainingCode\ActionNotAllowedException;
use App\Exception\ContainingCode\ObjectNotFoundException;
use App\Module\LeaseHandover\Dto\Request\Admin\DownloadHandoverPdfForm;
use App\Module\LeaseHandover\Enum\HandoverType;
use App\Repository\DeliveryHandoverRepository;
use Symfony\Component\HttpFoundation\Response;
use Webmozart\Assert\Assert;

class DeliveryHandoverPdfService
{
    public function __construct(
        private DeliveryHandoverRepository $deliveryHandoverRepository,
        private DeliveryHandoverPdfBuilder $pdfBuilder,
        private DeliveryHandoverValidationService $validationService,
    ) {
    }

    /**
     * @throws ObjectNotFoundException
     * @throws ActionNotAllowedException
     */
    public function getResponse(Lease $lease, DownloadHandoverPdfForm $form): Response
    {
        $data = $this->generate($lease, $form);
        $fileName = $this->buildFileName($lease, $form);

        return new Response(
            content: $data,
            status: Response::HTTP_OK,
            headers: [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => sprintf('attachment; filename=%s', $fileName),
            ],
        );
    }

    /**
     * @throws ObjectNotFoundException
     * @throws ActionNotAllowedException
     */
    public function generate(Lease $lease, DownloadHandoverPdfForm $form): string
    {
        Assert::notNull($form->type);

        $adminHandover = $this->deliveryHandoverRepository->findOneBy(['lease' => $lease]);

        if ($adminHandover === null) {
            throw new ObjectNotFoundException('Delivery handover does not exist');
        }

        $this->validationService->validateRequiredFields($adminHandover, $form->type);

        return match ($form->type) {
            HandoverType::Full => $this->pdfBuilder->generateFullHandover($adminHandover),
            HandoverType::PickupOnly => $this->pdfBuilder->generatePickupOnly($adminHandover),
            HandoverType::ReturnOnly => $this->pdfBuilder->generateReturnOnly($adminHandover),
        };
    }

    public function buildFileName(Lease $lease, DownloadHandoverPdfForm $form): string
    {
        $driverName = $lease->getLeaseDetails()?->getName();
        $leaseNumber = $lease->getNumber();

        $fileName = match ($form->type) {
            HandoverType::Full => $driverName ? sprintf('Full Delivery Handover for %s_%s', $driverName, $leaseNumber) : sprintf('delivery-handover - %s', $leaseNumber),
            HandoverType::PickupOnly => $driverName ? sprintf('Pickup details for %s_%s', $driverName, $leaseNumber) : sprintf('pickup-only - %s', $leaseNumber),
            HandoverType::ReturnOnly => $driverName ? sprintf('Return details for %s_%s', $driverName, $leaseNumber) : sprintf('return-only - %s', $leaseNumber),
            null => sprintf('handover - %s', $leaseNumber),
        };

        return sprintf('%s.pdf', $fileName);
    }
}
