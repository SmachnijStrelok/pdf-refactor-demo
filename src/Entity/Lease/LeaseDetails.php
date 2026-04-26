<?php

namespace App\Entity\Lease;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'lease_details')]
class LeaseDetails
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $name = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $firstName = null;

    /** @var Collection<int, DriverProfile> */
    #[ORM\ManyToMany(targetEntity: DriverProfile::class)]
    #[ORM\JoinTable(name: 'lease_details_additional_drivers')]
    private Collection $additionalDrivers;

    public function __construct()
    {
        $this->additionalDrivers = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): void
    {
        $this->firstName = $firstName;
    }

    /**
     * @return DriverProfile[]|null
     */
    public function getAdditionalDrivers(): ?array
    {
        return $this->additionalDrivers->toArray();
    }

    public function addAdditionalDriver(DriverProfile $driver): void
    {
        if (!$this->additionalDrivers->contains($driver)) {
            $this->additionalDrivers->add($driver);
        }
    }
}
