<?php

namespace App\Entity\Lease;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'lease_vehicle')]
class LeaseVehicle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    private string $fullTitle;

    #[ORM\Column(type: 'string', length: 1024, nullable: true)]
    private ?string $address = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $titleWithMakeModel = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $vendorTitle = null;

    #[ORM\Column(type: 'string', length: 1024, nullable: true)]
    private ?string $heroImage = null;

    #[ORM\Column(type: 'string', length: 64, nullable: true)]
    private ?string $vehicleClass = null;

    #[ORM\Column(type: 'string', length: 1024, nullable: true)]
    private ?string $garageNotes = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $seatCount = null;

    #[ORM\Column(type: 'string', length: 64, nullable: true)]
    private ?string $cancellationPolicy = null;

    #[ORM\Column(type: 'string', length: 1024, nullable: true)]
    private ?string $customCancellationPolicy = null;

    #[ORM\Column(type: 'string', length: 64, nullable: true)]
    private ?string $earlyTerminationNotice = null;

    #[ORM\Column(type: 'string', length: 1024, nullable: true)]
    private ?string $customETNPolicy = null;

    #[ORM\Column(type: 'string', length: 64, nullable: true)]
    private ?string $openEndedTerm = null;

    public function __construct(string $fullTitle)
    {
        $this->fullTitle = $fullTitle;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFullTitle(): string
    {
        return $this->fullTitle;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): void
    {
        $this->address = $address;
    }

    public function getTitleWithMakeModel(): string
    {
        return $this->titleWithMakeModel ?? $this->fullTitle;
    }

    public function setTitleWithMakeModel(?string $titleWithMakeModel): void
    {
        $this->titleWithMakeModel = $titleWithMakeModel;
    }

    public function getVendorTitle(): ?string
    {
        return $this->vendorTitle;
    }

    public function setVendorTitle(?string $vendorTitle): void
    {
        $this->vendorTitle = $vendorTitle;
    }

    public function getHeroImage(): ?string
    {
        return $this->heroImage;
    }

    public function setHeroImage(?string $heroImage): void
    {
        $this->heroImage = $heroImage;
    }

    public function getVehicleClass(): ?string
    {
        return $this->vehicleClass;
    }

    public function setVehicleClass(?string $vehicleClass): void
    {
        $this->vehicleClass = $vehicleClass;
    }

    public function getGarageNotes(): ?string
    {
        return $this->garageNotes;
    }

    public function setGarageNotes(?string $garageNotes): void
    {
        $this->garageNotes = $garageNotes;
    }

    public function getSeatCount(): ?int
    {
        return $this->seatCount;
    }

    public function setSeatCount(?int $seatCount): void
    {
        $this->seatCount = $seatCount;
    }

    public function getCancellationPolicy(): ?string
    {
        return $this->cancellationPolicy;
    }

    public function setCancellationPolicy(?string $cancellationPolicy): void
    {
        $this->cancellationPolicy = $cancellationPolicy;
    }

    public function getCustomCancellationPolicy(): ?string
    {
        return $this->customCancellationPolicy;
    }

    public function setCustomCancellationPolicy(?string $customCancellationPolicy): void
    {
        $this->customCancellationPolicy = $customCancellationPolicy;
    }

    public function getEarlyTerminationNotice(): ?string
    {
        return $this->earlyTerminationNotice;
    }

    public function setEarlyTerminationNotice(?string $earlyTerminationNotice): void
    {
        $this->earlyTerminationNotice = $earlyTerminationNotice;
    }

    public function getCustomETNPolicy(): ?string
    {
        return $this->customETNPolicy;
    }

    public function setCustomETNPolicy(?string $customETNPolicy): void
    {
        $this->customETNPolicy = $customETNPolicy;
    }

    public function getOpenEndedTerm(): ?string
    {
        return $this->openEndedTerm;
    }

    public function setOpenEndedTerm(?string $openEndedTerm): void
    {
        $this->openEndedTerm = $openEndedTerm;
    }
}
