<?php

namespace App\Component\PdfGenerator\Object\DeliveryHandover;

use App\Entity\DeliveryHandover;
use App\Module\LeaseHandover\Enum\KeyCollectionMethod;
use App\Module\LeaseHandover\Enum\PickupTimeMode;
use App\Module\LeaseHandover\Enum\ReturnTimeMode;
use DateTimeInterface;

// FIDELITY NOTE
// -------------
// In the real codebase this class is ~250 lines. It walks the
// DeliveryHandover entity to extract every field the handover PDF
// templates need. The shape is preserved here in compressed form:
//   - the entity-graph traversal is preserved (handover → lease →
//     leaseDetails → leaseVehicle → country → pickupMethod),
//   - the wide list of typed fields is preserved as a representative
//     subset rather than the full 60+ fields,
//   - the URL building (`str_replace('{address}', ...)` for maps) is
//     preserved verbatim.
// REAL CODE: ~60 typed fields, ~200 lines of entity-graph reads.
class DeliveryHandoverObject
{
    public const string MAPS_URL = 'https://www.google.com/maps/search/?api=1&query={address}';

    private ?string $driverFirstName;
    private ?string $driverFullName;
    private ?string $leaseNumber;
    private string $vehicleFullTitle;
    private string $deliveryAddress;
    private string $mapsUrl;
    private string $vendorTitle;
    private ?string $vehicleHeroImage;

    private ?DateTimeInterface $pickupDate;
    private ?DateTimeInterface $dropoffDate;
    private ?PickupTimeMode $pickupMode;
    private ?string $pickupTime;
    private ?string $pickupTimeEnd;
    private ?ReturnTimeMode $dropoffMode;
    private ?string $dropoffTime;
    private ?string $dropoffTimeEnd;

    private bool $keyCollectionAtDifferentLocation;
    private ?string $keyHandoverInstructions;
    private ?string $pickupMethod;

    public function __construct(DeliveryHandover $handover)
    {
        $lease = $handover->getLease();

        $this->driverFirstName = $lease->getLeaseDetails()?->getFirstName();
        $this->driverFullName = $lease->getLeaseDetails()?->getName();
        $this->leaseNumber = $lease->getNumber();

        $vehicle = $lease->getLeaseVehicle();
        $this->vehicleFullTitle = $vehicle->getTitleWithMakeModel();
        $this->deliveryAddress = implode(', ', array_filter([
            $handover->getStreet(),
            $handover->getCity(),
            $handover->getCountry()?->getTitle(),
            $handover->getPostalCode(),
        ]));
        $this->mapsUrl = str_replace('{address}', urlencode($this->deliveryAddress), self::MAPS_URL);
        $this->vendorTitle = (string)$vehicle->getVendorTitle();
        $this->vehicleHeroImage = $vehicle->getHeroImage();

        $this->pickupDate = $handover->getLease()->getPickup();
        $this->pickupMode = $handover->getPickupMode();
        $this->pickupTime = $handover->getPickupTime();
        $this->pickupTimeEnd = $handover->getPickupTimeEnd();
        $this->dropoffDate = $handover->getLease()->getDropoff();
        $this->dropoffMode = $handover->getDropoffMode();
        $this->dropoffTime = $handover->getDropoffTime();
        $this->dropoffTimeEnd = $handover->getDropoffTimeEnd();
        $this->keyCollectionAtDifferentLocation = $handover->getKeyCollectionMethod() === KeyCollectionMethod::AT_A_DIFFERENT_LOCATION;
        $this->keyHandoverInstructions = $handover->getKeyHandoverInstructions();
        $this->pickupMethod = $handover->getPickupMethod()?->getTitle();
        // … remaining ~150 lines of similar entity-graph reads omitted
        // for brevity. Same shape: $this->fieldX = $handover->getX() etc.
    }

    public function getDriverFirstName(): ?string { return $this->driverFirstName; }
    public function getDriverFullName(): ?string { return $this->driverFullName; }
    public function getLeaseNumber(): ?string { return $this->leaseNumber; }
    public function getVehicleFullTitle(): string { return $this->vehicleFullTitle; }
    public function getDeliveryAddress(): string { return $this->deliveryAddress; }
    public function getMapsUrl(): string { return $this->mapsUrl; }
    public function getVendorTitle(): string { return $this->vendorTitle; }
    public function getVehicleHeroImage(): ?string { return $this->vehicleHeroImage; }
    public function getPickupDate(): ?DateTimeInterface { return $this->pickupDate; }
    public function getDropoffDate(): ?DateTimeInterface { return $this->dropoffDate; }
    public function getPickupMode(): ?PickupTimeMode { return $this->pickupMode; }
    public function getPickupTime(): ?string { return $this->pickupTime; }
    public function getPickupTimeEnd(): ?string { return $this->pickupTimeEnd; }
    public function getDropoffMode(): ?ReturnTimeMode { return $this->dropoffMode; }
    public function getDropoffTime(): ?string { return $this->dropoffTime; }
    public function getDropoffTimeEnd(): ?string { return $this->dropoffTimeEnd; }
    public function isKeyCollectionAtDifferentLocation(): bool { return $this->keyCollectionAtDifferentLocation; }
    public function getKeyHandoverInstructions(): ?string { return $this->keyHandoverInstructions; }
    public function getPickupMethod(): ?string { return $this->pickupMethod; }
}
