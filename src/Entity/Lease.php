<?php

namespace App\Entity;

use App\Entity\Lease\LeaseDetails;
use App\Entity\Lease\LeaseRequest;
use App\Entity\Lease\LeaseVehicle;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'lease')]
class Lease
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 64)]
    private string $number;

    #[ORM\ManyToOne(targetEntity: LeaseRequest::class)]
    #[ORM\JoinColumn(name: 'lease_request_id', referencedColumnName: 'id', nullable: false)]
    private LeaseRequest $leaseRequest;

    #[ORM\ManyToOne(targetEntity: LeaseVehicle::class)]
    #[ORM\JoinColumn(name: 'lease_vehicle_id', referencedColumnName: 'id', nullable: false)]
    private LeaseVehicle $leaseVehicle;

    #[ORM\OneToOne(targetEntity: LeaseDetails::class, cascade: ['persist'])]
    #[ORM\JoinColumn(name: 'lease_details_id', referencedColumnName: 'id', nullable: true)]
    private ?LeaseDetails $leaseDetails = null;

    /** @var Collection<int, LeaseQuote> */
    #[ORM\OneToMany(mappedBy: 'lease', targetEntity: LeaseQuote::class)]
    private Collection $quotes;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $pickup = null;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $dropoff = null;

    public function __construct(string $number, LeaseRequest $leaseRequest, LeaseVehicle $leaseVehicle)
    {
        $this->number = $number;
        $this->leaseRequest = $leaseRequest;
        $this->leaseVehicle = $leaseVehicle;
        $this->quotes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    public function getLeaseRequest(): LeaseRequest
    {
        return $this->leaseRequest;
    }

    public function getLeaseVehicle(): LeaseVehicle
    {
        return $this->leaseVehicle;
    }

    public function getLeaseDetails(): ?LeaseDetails
    {
        return $this->leaseDetails;
    }

    public function setLeaseDetails(?LeaseDetails $leaseDetails): void
    {
        $this->leaseDetails = $leaseDetails;
    }

    /** @return Collection<int, LeaseQuote> */
    public function getQuotes(): Collection
    {
        return $this->quotes;
    }

    public function getPickup(): ?\DateTimeInterface
    {
        return $this->pickup;
    }

    public function setPickup(?\DateTimeInterface $pickup): void
    {
        $this->pickup = $pickup;
    }

    public function getDropoff(): ?\DateTimeInterface
    {
        return $this->dropoff;
    }

    public function setDropoff(?\DateTimeInterface $dropoff): void
    {
        $this->dropoff = $dropoff;
    }
}
