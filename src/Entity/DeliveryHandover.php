<?php

namespace App\Entity;

use App\Module\LeaseHandover\Enum\KeyCollectionMethod;
use App\Module\LeaseHandover\Enum\PickupTimeMode;
use App\Module\LeaseHandover\Enum\ReturnTimeMode;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'delivery_handover')]
class DeliveryHandover
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: Lease::class)]
    #[ORM\JoinColumn(name: 'lease_id', referencedColumnName: 'id', nullable: false)]
    private Lease $lease;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $street = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $city = null;

    #[ORM\Column(type: 'string', length: 32, nullable: true)]
    private ?string $postalCode = null;

    #[ORM\ManyToOne(targetEntity: Country::class)]
    #[ORM\JoinColumn(name: 'country_id', referencedColumnName: 'id', nullable: true)]
    private ?Country $country = null;

    #[ORM\Column(type: 'string', length: 32, nullable: true, enumType: PickupTimeMode::class)]
    private ?PickupTimeMode $pickupMode = null;

    #[ORM\Column(type: 'string', length: 32, nullable: true)]
    private ?string $pickupTime = null;

    #[ORM\Column(type: 'string', length: 32, nullable: true)]
    private ?string $pickupTimeEnd = null;

    #[ORM\Column(type: 'string', length: 32, nullable: true, enumType: ReturnTimeMode::class)]
    private ?ReturnTimeMode $dropoffMode = null;

    #[ORM\Column(type: 'string', length: 32, nullable: true)]
    private ?string $dropoffTime = null;

    #[ORM\Column(type: 'string', length: 32, nullable: true)]
    private ?string $dropoffTimeEnd = null;

    #[ORM\Column(type: 'string', length: 64, nullable: true, enumType: KeyCollectionMethod::class)]
    private ?KeyCollectionMethod $keyCollectionMethod = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $keyHandoverInstructions = null;

    #[ORM\ManyToOne(targetEntity: PickupMethod::class)]
    #[ORM\JoinColumn(name: 'pickup_method_id', referencedColumnName: 'id', nullable: true)]
    private ?PickupMethod $pickupMethod = null;

    public function __construct(Lease $lease)
    {
        $this->lease = $lease;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLease(): Lease
    {
        return $this->lease;
    }

    public function getStreet(): ?string
    {
        return $this->street;
    }

    public function setStreet(?string $street): void
    {
        $this->street = $street;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): void
    {
        $this->city = $city;
    }

    public function getPostalCode(): ?string
    {
        return $this->postalCode;
    }

    public function setPostalCode(?string $postalCode): void
    {
        $this->postalCode = $postalCode;
    }

    public function getCountry(): ?Country
    {
        return $this->country;
    }

    public function setCountry(?Country $country): void
    {
        $this->country = $country;
    }

    public function getPickupMode(): ?PickupTimeMode
    {
        return $this->pickupMode;
    }

    public function setPickupMode(?PickupTimeMode $pickupMode): void
    {
        $this->pickupMode = $pickupMode;
    }

    public function getPickupTime(): ?string
    {
        return $this->pickupTime;
    }

    public function setPickupTime(?string $pickupTime): void
    {
        $this->pickupTime = $pickupTime;
    }

    public function getPickupTimeEnd(): ?string
    {
        return $this->pickupTimeEnd;
    }

    public function setPickupTimeEnd(?string $pickupTimeEnd): void
    {
        $this->pickupTimeEnd = $pickupTimeEnd;
    }

    public function getDropoffMode(): ?ReturnTimeMode
    {
        return $this->dropoffMode;
    }

    public function setDropoffMode(?ReturnTimeMode $dropoffMode): void
    {
        $this->dropoffMode = $dropoffMode;
    }

    public function getDropoffTime(): ?string
    {
        return $this->dropoffTime;
    }

    public function setDropoffTime(?string $dropoffTime): void
    {
        $this->dropoffTime = $dropoffTime;
    }

    public function getDropoffTimeEnd(): ?string
    {
        return $this->dropoffTimeEnd;
    }

    public function setDropoffTimeEnd(?string $dropoffTimeEnd): void
    {
        $this->dropoffTimeEnd = $dropoffTimeEnd;
    }

    public function getKeyCollectionMethod(): ?KeyCollectionMethod
    {
        return $this->keyCollectionMethod;
    }

    public function setKeyCollectionMethod(?KeyCollectionMethod $keyCollectionMethod): void
    {
        $this->keyCollectionMethod = $keyCollectionMethod;
    }

    public function getKeyHandoverInstructions(): ?string
    {
        return $this->keyHandoverInstructions;
    }

    public function setKeyHandoverInstructions(?string $keyHandoverInstructions): void
    {
        $this->keyHandoverInstructions = $keyHandoverInstructions;
    }

    public function getPickupMethod(): ?PickupMethod
    {
        return $this->pickupMethod;
    }

    public function setPickupMethod(?PickupMethod $pickupMethod): void
    {
        $this->pickupMethod = $pickupMethod;
    }
}
