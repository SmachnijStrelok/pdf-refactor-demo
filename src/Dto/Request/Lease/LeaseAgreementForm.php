<?php

namespace App\Dto\Request\Lease;

use App\Entity\LeaseAgreementConfig\AdditionalBlock;

/**
 * Plain DTO standing in for the legacy `LeaseAgreementForm` Symfony FormType.
 * The synthetic baseline does not pull in the Symfony Form component (see
 * `docs/known-simplifications.md` item 5). Field set matches the
 * anonymized `LeaseAgreementObject::getDefaults()` constructor signature.
 */
class LeaseAgreementForm
{
    public ?string $note = null;
    public ?bool $hidePrice = null;
    public ?bool $includeVendor = null;
    public ?string $driverExperience = null;
    public ?string $pickupAndKeysHandover = null;
    public ?string $damagesToTheVehicle = null;
    /** @var string[]|null */
    public ?array $otherProvisions = null;
    /** @var string[]|null */
    public ?array $usageRulesAndRegulations = null;
    /** @var array<AdditionalBlock>|null */
    public ?array $additionalBlocks = null;
    public ?bool $signOnBehalf = null;
    public ?string $representativeName = null;

    public static function createWithValues(
        ?string $driverExperience = null,
        ?string $pickupAndKeysHandover = null,
        ?string $damagesToTheVehicle = null,
        ?array $otherProvisions = null,
        ?array $usageRulesAndRegulations = null,
    ): self {
        $form = new self();
        $form->driverExperience = $driverExperience;
        $form->pickupAndKeysHandover = $pickupAndKeysHandover;
        $form->damagesToTheVehicle = $damagesToTheVehicle;
        $form->otherProvisions = $otherProvisions;
        $form->usageRulesAndRegulations = $usageRulesAndRegulations;

        return $form;
    }
}
