<?php

namespace App\Entity\Lease;

use App\Entity\ClientCompany;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'lease_request')]
class LeaseRequest
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    private string $reference;

    #[ORM\ManyToOne(targetEntity: ClientCompany::class)]
    #[ORM\JoinColumn(name: 'client_company_id', referencedColumnName: 'id', nullable: false)]
    private ClientCompany $clientCompany;

    /** @var int[] */
    #[ORM\Column(type: 'json')]
    private array $passengerAges = [];

    /** @var int[] */
    #[ORM\Column(type: 'json')]
    private array $seatCount = [];

    #[ORM\Column(type: 'string', length: 64, nullable: true)]
    private ?string $marketRegion = null;

    public function __construct(string $reference, ClientCompany $clientCompany)
    {
        $this->reference = $reference;
        $this->clientCompany = $clientCompany;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getClientCompany(): ClientCompany
    {
        return $this->clientCompany;
    }

    /** @return int[] */
    public function getPassengerAges(): array
    {
        return $this->passengerAges;
    }

    public function setPassengerAges(array $passengerAges): void
    {
        $this->passengerAges = $passengerAges;
    }

    /** @return int[] */
    public function getSeatCount(): array
    {
        return $this->seatCount;
    }

    public function setSeatCount(array $seatCount): void
    {
        $this->seatCount = $seatCount;
    }

    public function getMarketRegion(): ?string
    {
        return $this->marketRegion;
    }

    public function setMarketRegion(?string $marketRegion): void
    {
        $this->marketRegion = $marketRegion;
    }
}
