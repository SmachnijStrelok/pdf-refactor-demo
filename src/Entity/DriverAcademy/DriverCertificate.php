<?php

namespace App\Entity\DriverAcademy;

use App\Entity\User;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'driver_certificate')]
class DriverCertificate
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false)]
    private User $user;

    #[ORM\ManyToOne(targetEntity: AcademyLearningPath::class)]
    #[ORM\JoinColumn(name: 'learning_path_id', referencedColumnName: 'id', nullable: false)]
    private AcademyLearningPath $learningPath;

    #[ORM\Column(name: 'certificate_number', type: 'string', length: 64)]
    private string $certificateNumber;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $issuedAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $expiresAt = null;

    #[ORM\Column(type: 'boolean')]
    private bool $revoked = false;

    public function __construct(User $user, AcademyLearningPath $learningPath, string $certificateNumber)
    {
        $this->user = $user;
        $this->learningPath = $learningPath;
        $this->certificateNumber = $certificateNumber;
        $this->issuedAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getLearningPath(): AcademyLearningPath
    {
        return $this->learningPath;
    }

    public function getCertificateNumber(): string
    {
        return $this->certificateNumber;
    }

    public function getIssuedAt(): DateTimeImmutable
    {
        return $this->issuedAt;
    }

    public function getExpiresAt(): ?DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?DateTimeImmutable $expiresAt): void
    {
        $this->expiresAt = $expiresAt;
    }

    public function isRevoked(): bool
    {
        return $this->revoked;
    }

    public function revoke(): void
    {
        $this->revoked = true;
    }

    public function isActive(): bool
    {
        if ($this->revoked) {
            return false;
        }
        if ($this->expiresAt !== null && $this->expiresAt < new DateTimeImmutable()) {
            return false;
        }

        return true;
    }
}
