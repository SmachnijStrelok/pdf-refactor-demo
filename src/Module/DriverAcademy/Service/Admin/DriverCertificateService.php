<?php

namespace App\Module\DriverAcademy\Service\Admin;

use App\Component\PdfGenerator\Object\DriverCertificate\DriverCertificateObject;
use App\Component\PdfGenerator\Pdf\DriverCertificateTemplate;
use App\Component\PdfGenerator\PdfGenerator;
use App\Entity\DriverAcademy\AcademyLearningPath;
use App\Entity\DriverAcademy\DriverCertificate;
use App\Entity\User;
use App\Module\DriverAcademy\Repository\DriverCertificateRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\Response;

readonly class DriverCertificateService
{
    public function __construct(
        private EntityManagerInterface $em,
        private PdfGenerator $pdfGenerator,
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
        $object = new DriverCertificateObject($certificate);
        $template = new DriverCertificateTemplate($object);

        $pdfContent = $this->pdfGenerator->generate($template);

        return new Response(
            content: $pdfContent,
            status: Response::HTTP_OK,
            headers: [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => sprintf(
                    'attachment; filename=certificate-%s.pdf',
                    $certificate->getCertificateNumber()
                ),
            ],
        );
    }
}
