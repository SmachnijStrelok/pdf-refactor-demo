<?php

namespace App\Module\LeaseHandover\Service\Admin;

use App\Component\Document\Contract\DocumentRendererInterface;
use App\Component\Document\Dto\GeneratedDocument;
use App\Component\Document\Dto\RenderDocumentRequest;
use App\Component\Document\Service\DocumentResponseFactory;
use App\Entity\Lease;
use App\Exception\ContainingCode\ActionNotAllowedException;
use App\Exception\ContainingCode\ObjectNotFoundException;
use App\Module\LeaseHandover\Dto\Request\Admin\DownloadHandoverPdfForm;
use App\Module\LeaseHandover\Service\Document\DeliveryHandoverFilenameBuilder;
use App\Module\LeaseHandover\Service\Document\DeliveryHandoverPayloadBuilder;
use App\Module\LeaseHandover\Service\Document\DeliveryHandoverTemplateProvider;
use App\Repository\DeliveryHandoverRepository;
use Symfony\Component\HttpFoundation\Response;
use Webmozart\Assert\Assert;

class DeliveryHandoverPdfService
{
    public function __construct(
        private DeliveryHandoverRepository $deliveryHandoverRepository,
        private DeliveryHandoverValidationService $validationService,
        private DeliveryHandoverPayloadBuilder $payloadBuilder,
        private DeliveryHandoverTemplateProvider $templateProvider,
        private DeliveryHandoverFilenameBuilder $filenameBuilder,
        private DocumentRendererInterface $documentRenderer,
        private DocumentResponseFactory $responseFactory,
    ) {
    }

    /**
     * @throws ObjectNotFoundException
     * @throws ActionNotAllowedException
     */
    public function getResponse(Lease $lease, DownloadHandoverPdfForm $form): Response
    {
        $document = $this->generateDocument($lease, $form);
        $fileName = $this->buildFileName($lease, $form);

        return $this->responseFactory->createDownloadResponse($document, $fileName);
    }

    /**
     * Public raw-bytes seam — kept for the email-attachment caller in
     * DeliveryHandoverEmailService::prepareAttachments(). Intentional
     * debt #6: the wrapper still leaks the PDF byte string instead
     * of returning GeneratedDocument, because changing the return type
     * would force an edit to DeliveryHandoverEmailService and that
     * service is out of scope for this refactor.
     *
     * @throws ObjectNotFoundException
     * @throws ActionNotAllowedException
     */
    public function generate(Lease $lease, DownloadHandoverPdfForm $form): string
    {
        return $this->generateDocument($lease, $form)->content;
    }

    public function buildFileName(Lease $lease, DownloadHandoverPdfForm $form): string
    {
        Assert::notNull($form->type);

        return $this->filenameBuilder->build($lease, $form->type);
    }

    /**
     * @throws ObjectNotFoundException
     * @throws ActionNotAllowedException
     */
    private function generateDocument(Lease $lease, DownloadHandoverPdfForm $form): GeneratedDocument
    {
        Assert::notNull($form->type);

        $handover = $this->deliveryHandoverRepository->findOneBy(['lease' => $lease]);
        if ($handover === null) {
            throw new ObjectNotFoundException('Delivery handover does not exist');
        }

        $this->validationService->validateRequiredFields($handover, $form->type);

        $payload = $this->payloadBuilder->build($handover);

        return $this->documentRenderer->render(new RenderDocumentRequest(
            template: $this->templateProvider->getTemplate($form->type),
            templateVariables: array_merge($payload->toTemplateVariables(), [
                'assetBasePath' => $this->templateProvider->getAssetBasePath(),
            ]),
            pageLayout: $this->templateProvider->getPageLayout(),
        ));
    }
}
