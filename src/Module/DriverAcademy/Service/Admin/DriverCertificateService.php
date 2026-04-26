<?php

namespace App\Module\DriverAcademy\Service\Admin;

use App\Component\Document\Contract\DocumentRendererInterface;
use App\Component\Document\Dto\RenderDocumentRequest;
use App\Component\Document\Service\DocumentResponseFactory;
use App\Component\PdfGenerator\Object\DriverCertificate\DriverCertificateObject;
use App\Entity\DriverAcademy\AcademyLearningPath;
use App\Entity\DriverAcademy\DriverCertificate;
use App\Entity\User;
use App\Module\DriverAcademy\Document\Template\DriverCertificateTemplateProvider;
use App\Module\DriverAcademy\Repository\DriverCertificateRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\Response;

readonly class DriverCertificateService
{
    public function __construct(
        private EntityManagerInterface $em,
        private DocumentRendererInterface $documentRenderer,
        private DocumentResponseFactory $responseFactory,
        private DriverCertificateTemplateProvider $templateProvider,
        private DriverCertificateRepository $certificateRepository,
    ) {
    }

    public function generateCertificate(User $user, AcademyLearningPath $path): DriverCertificate
    {
        $existing = $this->certificateRepository->findOneBy([
            'user' => $user,
            'learningPath' => $path,
            'revoked' => false,
        ]);

        if ($existing !== null && $existing->isActive()) {
            return $existing;
        }

        if ($existing !== null) {
            $existing->revoke();
        }

        $certificate = new DriverCertificate($user, $path, Uuid::uuid4()->toString());

        $validityMonths = $path->getCertificateValidityMonths();
        if ($validityMonths !== null) {
            $expiresAt = (new DateTimeImmutable())->modify("+{$validityMonths} months");
            if ($expiresAt !== false) {
                $certificate->setExpiresAt($expiresAt);
            }
        }

        $this->em->persist($certificate);
        $this->em->flush();

        return $certificate;
    }

    public function downloadCertificate(DriverCertificate $certificate): Response
    {
        // Intentional debt #2: no Payload DTO. The legacy DriverCertificateObject
        // is passed straight into templateVariables['object'].
        $object = new DriverCertificateObject($certificate);

        $document = $this->documentRenderer->render(new RenderDocumentRequest(
            template: $this->templateProvider->getTemplate(),
            templateVariables: [
                'object' => $object,
                'assetBasePath' => $this->templateProvider->getAssetBasePath(),
            ],
            pageLayout: $this->templateProvider->getPageLayout(),
        ));

        return $this->responseFactory->createDownloadResponse(
            $document,
            sprintf('certificate-%s.pdf', $certificate->getCertificateNumber()),
        );
    }
}
