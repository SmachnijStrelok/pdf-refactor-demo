<?php

namespace App\Component\PdfGenerator\Object\DriverCertificate;

use App\Entity\DriverAcademy\DriverCertificate;

class DriverCertificateObject
{
    public readonly string $certificateNumber;
    public readonly string $userFullName;
    public readonly string $learningPathTitle;
    public readonly string $issuedAt;
    public readonly ?string $expiresAt;

    public function __construct(DriverCertificate $certificate)
    {
        $this->certificateNumber = $certificate->getCertificateNumber();
        $this->userFullName = $certificate->getUser()->getFullName();
        $this->learningPathTitle = $certificate->getLearningPath()->getTitle();
        $this->issuedAt = $certificate->getIssuedAt()->format('j F Y');
        $this->expiresAt = $certificate->getExpiresAt()?->format('j F Y');
    }
}
