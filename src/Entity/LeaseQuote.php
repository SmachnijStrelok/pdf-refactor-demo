<?php

namespace App\Entity;

use App\Entity\Lease\LeaseProperty\LeaseQuoteInterface;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'lease_quote')]
class LeaseQuote implements LeaseQuoteInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 64)]
    private string $number;

    #[ORM\ManyToOne(targetEntity: Lease::class, inversedBy: 'quotes')]
    #[ORM\JoinColumn(name: 'lease_id', referencedColumnName: 'id', nullable: false)]
    private Lease $lease;

    #[ORM\Column(type: 'integer')]
    private int $numberOfDrivers = 0;

    #[ORM\Column(type: 'integer')]
    private int $numberOfPassengers = 0;

    #[ORM\Column(type: 'string', length: 255)]
    private string $clientName;

    public function __construct(string $number, Lease $lease, string $clientName)
    {
        $this->number = $number;
        $this->lease = $lease;
        $this->clientName = $clientName;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    public function getLease(): Lease
    {
        return $this->lease;
    }

    public function getNumberOfDrivers(): int
    {
        return $this->numberOfDrivers;
    }

    public function setNumberOfDrivers(int $numberOfDrivers): void
    {
        $this->numberOfDrivers = $numberOfDrivers;
    }

    public function getNumberOfPassengers(): int
    {
        return $this->numberOfPassengers;
    }

    public function setNumberOfPassengers(int $numberOfPassengers): void
    {
        $this->numberOfPassengers = $numberOfPassengers;
    }

    public function getClientName(): string
    {
        return $this->clientName;
    }
}
