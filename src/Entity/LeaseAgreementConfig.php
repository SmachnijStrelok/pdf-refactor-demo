<?php

namespace App\Entity;

use App\Dto\Request\Lease\LeaseAgreementForm;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'lease_agreement_config')]
class LeaseAgreementConfig
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'lease_id', type: 'integer')]
    private int $leaseId;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $note = null;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private ?bool $hidePrice = null;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private ?bool $includeVendor = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $quote = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $driverExperience = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $pickupAndKeysHandover = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $damagesToTheVehicle = null;

    /** @var string[]|null */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $otherProvisions = null;

    /** @var string[]|null */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $usageRulesAndRegulations = null;

    /** @var array<LeaseAgreementConfig\AdditionalBlock>|null */
    private ?array $additionalBlocks = null;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private ?bool $signOnBehalf = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $representativeName = null;

    public function __construct(Lease $lease)
    {
        $this->leaseId = (int)$lease->getId();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLeaseId(): int
    {
        return $this->leaseId;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function getHidePrice(): ?bool
    {
        return $this->hidePrice;
    }

    public function getIncludeVendor(): ?bool
    {
        return $this->includeVendor;
    }

    public function getQuote(): ?string
    {
        return $this->quote;
    }

    public function getDriverExperience(): ?string
    {
        return $this->driverExperience;
    }

    public function getPickupAndKeysHandover(): ?string
    {
        return $this->pickupAndKeysHandover;
    }

    public function getDamagesToTheVehicle(): ?string
    {
        return $this->damagesToTheVehicle;
    }

    /** @return string[]|null */
    public function getOtherProvisions(): ?array
    {
        return $this->otherProvisions;
    }

    /** @return string[]|null */
    public function getUsageRulesAndRegulations(): ?array
    {
        return $this->usageRulesAndRegulations;
    }

    /** @return array<LeaseAgreementConfig\AdditionalBlock>|null */
    public function getAdditionalBlocks(): ?array
    {
        return $this->additionalBlocks;
    }

    public function getSignOnBehalf(): ?bool
    {
        return $this->signOnBehalf;
    }

    public function getRepresentativeName(): ?string
    {
        return $this->representativeName;
    }

    public function updateByForm(LeaseAgreementForm $form): void
    {
        $this->note = $form->note ?? $this->note;
        $this->hidePrice = $form->hidePrice ?? $this->hidePrice;
        $this->includeVendor = $form->includeVendor ?? $this->includeVendor;
        $this->driverExperience = $form->driverExperience ?? $this->driverExperience;
        $this->pickupAndKeysHandover = $form->pickupAndKeysHandover ?? $this->pickupAndKeysHandover;
        $this->damagesToTheVehicle = $form->damagesToTheVehicle ?? $this->damagesToTheVehicle;
        $this->otherProvisions = $form->otherProvisions ?? $this->otherProvisions;
        $this->usageRulesAndRegulations = $form->usageRulesAndRegulations ?? $this->usageRulesAndRegulations;
        $this->additionalBlocks = $form->additionalBlocks ?? $this->additionalBlocks;
        $this->signOnBehalf = $form->signOnBehalf ?? $this->signOnBehalf;
        $this->representativeName = $form->representativeName ?? $this->representativeName;
    }
}
