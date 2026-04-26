<?php

namespace App\Entity\DriverAcademy;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'academy_learning_path')]
class AcademyLearningPath
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    private string $title;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $certificateValidityMonths = null;

    public function __construct(string $title, ?int $certificateValidityMonths = null)
    {
        $this->title = $title;
        $this->certificateValidityMonths = $certificateValidityMonths;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getCertificateValidityMonths(): ?int
    {
        return $this->certificateValidityMonths;
    }
}
