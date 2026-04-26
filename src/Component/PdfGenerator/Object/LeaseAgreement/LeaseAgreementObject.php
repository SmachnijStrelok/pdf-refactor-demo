<?php

namespace App\Component\PdfGenerator\Object\LeaseAgreement;

use App\Component\PdfGenerator\Helper\FleetbaseRegionalContactsHelper;
use App\Dto\Request\Lease\LeaseAgreementForm;
use App\Entity\Lease\Cancellation\CancellationPolicyType;
use App\Entity\Lease\DriverProfile;
use App\Entity\Lease\LeaseProperty\LeaseQuoteInterface;
use App\Entity\Lease\LeaseVehicle;
use App\Entity\Lease\Termination\ETNType;
use App\Entity\LeaseAgreementConfig;
use App\Service\DriverFormatterService;
use DateTime;

// FIDELITY NOTE
// -------------
// In the real codebase this class is ~430 lines: a god view object that
// (a) walks the Doctrine entity graph deeply at PDF-build time,
// (b) carries dozens of typed fields,
// (c) holds an applyConfig() method that overlays a LeaseAgreementConfig,
// (d) holds a getDefaults() method that constructs a default config full
//     of multi-paragraph customer-facing legal text.
//
// The shape is preserved here in a shorter form. Concretely:
//   - the entity-graph traversal is preserved (lease → leaseDetails →
//     additional drivers, leaseRequest → clientCompany, lease →
//     leaseVehicle, lease → quotes),
//   - the applyConfig + getDefaults pattern is preserved,
//   - the embedded legal text is reduced to ONE synthetic placeholder
//     sentence per clause to avoid quoting real product copy.
// The `// REAL CODE: …` comments mark the places where the original
// content was longer or more specific than what is shown.
class LeaseAgreementObject
{
    private string $dateOfGeneration;
    private string $driverName = '';
    private string $additionalDrivers = '';
    private string $numberOfOccupants;
    private int $numberOfDrivers;
    private int $numberOfPassengers;
    /** @var array<int, int> */
    private array $passengerAges;
    private string $clientCompanyName;
    private string $clientReference;
    private string $leaseNumber;
    private string $vehicleName;
    private string $deliveryAddress;
    private ?string $vendorContactName = null;
    private string $seatCount;
    private ?string $note = null;
    private bool $includeETN1;
    private bool $includeETN2;
    private bool $includeOpenEndedTerm;
    private bool $includeVendor = false;
    private ?string $vehicleClass;
    private ?string $garageNotes;
    private bool $hidePrice = false;
    private ?string $openEndedTerm;
    private string $cancellationPolicy;
    private string $ETN;
    private ?string $driverExperience = null;
    private ?string $pickupAndKeysHandover = null;
    private ?string $damagesToTheVehicle = null;
    /** @var string[]|null */
    private ?array $otherProvisions = null;
    /** @var string[]|null */
    private ?array $usageRulesAndRegulations = null;
    /** @var array<\App\Entity\LeaseAgreementConfig\AdditionalBlock>|null */
    private ?array $additionalBlocks = null;
    /** @var array<LeaseAgreementQuoteObject> */
    private array $quotes = [];
    private string $customCancellationPolicy = '';
    private string $customETNPolicy = '';
    private bool $signOnBehalf = false;
    private ?string $representativeName = null;
    public readonly ?string $fleetbasePhone;
    public readonly ?string $fleetbaseEmail;
    public readonly ?string $fleetbaseTimezone;

    public function __construct(LeaseQuoteInterface $quote, ?LeaseAgreementConfig $config)
    {
        $lease = $quote->getLease();
        $this->dateOfGeneration = (new DateTime())->format('j F Y');
        if ($leaseDetails = $quote->getLease()->getLeaseDetails()) {
            $this->driverName = (string)$leaseDetails->getName();

            $this->additionalDrivers = $leaseDetails->getAdditionalDrivers() !== null ? implode(
                ', ',
                array_map(
                    static fn (DriverProfile $driver) => $driver->getFullName(),
                    $leaseDetails->getAdditionalDrivers()
                )
            ) : '';
        }
        $this->numberOfDrivers = $quote->getNumberOfDrivers();
        $this->numberOfPassengers = $quote->getNumberOfPassengers();
        $this->passengerAges = $quote->getLease()->getLeaseRequest()->getPassengerAges();

        $driverFormatter = new DriverFormatterService();
        $this->numberOfOccupants = $driverFormatter->formatOccupantCount(
            $this->numberOfDrivers,
            $this->numberOfPassengers,
            $this->passengerAges
        );
        $this->clientCompanyName = $quote->getLease()->getLeaseRequest()->getClientCompany()->getClientCompanyName();
        $this->clientReference = $quote->getLease()->getLeaseRequest()->getReference();
        $this->leaseNumber = $quote->getNumber();

        $vehicle = $quote->getLease()->getLeaseVehicle();
        $this->vehicleName = $vehicle->getFullTitle();
        $this->deliveryAddress = (string)$vehicle->getAddress();
        if ($config?->getIncludeVendor() === true) {
            $this->vendorContactName = (string)$vehicle->getVendorTitle();
        }
        $this->makeSeatCount($vehicle, $quote);
        $quotes = [$quote];
        if ($config?->getQuote() === 'all') {
            $quotes = $lease->getQuotes()->toArray();
        } elseif ($config?->getQuote() !== null) {
            foreach ($lease->getQuotes() as $candidate) {
                if ($candidate->getId() === (int)$config?->getQuote()) {
                    $quotes = [$candidate];
                    break;
                }
            }
        }
        foreach ($quotes as $candidate) {
            $this->quotes[] = new LeaseAgreementQuoteObject($candidate, $config);
        }
        $this->includeETN1 = $vehicle->getEarlyTerminationNotice() !== null
            && $vehicle->getEarlyTerminationNotice() !== 'Non refundable';
        $this->includeETN2 = $vehicle->getEarlyTerminationNotice() === 'Non refundable';
        $this->includeOpenEndedTerm = $vehicle->getOpenEndedTerm() !== null && $vehicle->getOpenEndedTerm() !== '-';
        $this->vehicleClass = $vehicle->getVehicleClass();
        $this->garageNotes = $vehicle->getGarageNotes();
        $this->openEndedTerm = $vehicle->getOpenEndedTerm() !== null
            ? str_replace(' NTV', '', $vehicle->getOpenEndedTerm())
            : null;

        $this->cancellationPolicy = (string)$vehicle->getCancellationPolicy();
        if ($vehicle->getCancellationPolicy() === CancellationPolicyType::CUSTOM_POLICY->value) {
            $this->customCancellationPolicy = $vehicle->getCustomCancellationPolicy() ?? 'Custom Policy';
        }
        $this->ETN = (string)$vehicle->getEarlyTerminationNotice();
        if ($vehicle->getEarlyTerminationNotice() === ETNType::CUSTOM_POLICY->value) {
            $this->customETNPolicy = $vehicle->getCustomETNPolicy() ?? 'Custom Policy';
        }
        $contacts = FleetbaseRegionalContactsHelper::getByRegion($quote->getLease()->getLeaseRequest()->getMarketRegion());
        $this->fleetbasePhone = $contacts['phone'];
        $this->fleetbaseEmail = $contacts['email'];
        $this->fleetbaseTimezone = $contacts['timezone'];
        $this->applyConfig($this->getDefaults($quote));
        if ($config !== null) {
            $this->applyConfig($config);
        }
    }

    private function applyConfig(LeaseAgreementConfig $config): void
    {
        $this->note = $config->getNote() ?? $this->note;
        $this->hidePrice = $config->getHidePrice() ?? $this->hidePrice;
        $this->includeVendor = $config->getIncludeVendor() ?? $this->includeVendor;
        $this->driverExperience = $config->getDriverExperience() ?? $this->driverExperience;
        $this->pickupAndKeysHandover = $config->getPickupAndKeysHandover() ?? $this->pickupAndKeysHandover;
        $this->damagesToTheVehicle = $config->getDamagesToTheVehicle() ?? $this->damagesToTheVehicle;
        $this->otherProvisions = $config->getOtherProvisions() ?? $this->otherProvisions;
        $this->usageRulesAndRegulations = $config->getUsageRulesAndRegulations() ?? $this->usageRulesAndRegulations;
        $this->additionalBlocks = $config->getAdditionalBlocks() ?? $this->additionalBlocks;
        $this->signOnBehalf = $config->getSignOnBehalf() ?? $this->signOnBehalf;
        $this->representativeName = $config->getRepresentativeName() ?? $this->representativeName;
    }

    public function getDateOfGeneration(): string { return $this->dateOfGeneration; }
    public function getDriverName(): string { return $this->driverName; }
    public function getAdditionalDrivers(): string { return $this->additionalDrivers; }
    public function getNumberOfOccupants(): int|string { return $this->numberOfOccupants; }
    public function getClientCompanyName(): string { return $this->clientCompanyName; }
    public function getClientReference(): string { return $this->clientReference; }
    public function getLeaseNumber(): string { return $this->leaseNumber; }
    public function getVehicleName(): string { return $this->vehicleName; }
    public function getDeliveryAddress(): string { return $this->deliveryAddress; }
    public function getVendorContactName(): ?string { return $this->vendorContactName; }
    public function getSeatCount(): string { return $this->seatCount; }
    public function getNote(): ?string { return $this->note; }
    public function isIncludeETN1(): bool { return $this->includeETN1; }
    public function isIncludeETN2(): bool { return $this->includeETN2; }
    public function isIncludeOpenEndedTerm(): bool { return $this->includeOpenEndedTerm; }
    public function getVehicleClass(): ?string { return $this->vehicleClass; }
    public function getGarageNotes(): ?string { return $this->garageNotes; }
    public function isHidePrice(): bool { return $this->hidePrice; }
    public function isIncludeVendor(): bool { return $this->includeVendor; }
    public function getOpenEndedTerm(): ?string { return $this->openEndedTerm; }
    public function getCancellationPolicy(): string { return $this->cancellationPolicy; }
    public function getCustomCancellationPolicy(): string { return $this->customCancellationPolicy; }
    public function getETN(): string { return $this->ETN; }
    public function getCustomETNPolicy(): string { return $this->customETNPolicy; }
    public function getDriverExperience(): ?string { return $this->driverExperience; }
    public function getPickupAndKeysHandover(): ?string { return $this->pickupAndKeysHandover; }
    public function getOtherProvisions(): ?array { return $this->otherProvisions; }
    public function getUsageRulesAndRegulations(): ?array { return $this->usageRulesAndRegulations; }
    public function getAdditionalBlocks(): ?array { return $this->additionalBlocks; }
    /** @return array<LeaseAgreementQuoteObject> */
    public function getQuotes(): array { return $this->quotes; }
    public function getDamagesToTheVehicle(): ?string { return $this->damagesToTheVehicle; }
    public function isSignOnBehalf(): bool { return $this->signOnBehalf; }
    public function getRepresentativeName(): ?string { return $this->representativeName; }

    public function makeSeatCount(
        LeaseVehicle $vehicle,
        LeaseQuoteInterface $quote,
    ): void {
        $seats = $vehicle->getSeatCount();
        if ($seats === null && count($quote->getLease()->getLeaseRequest()->getSeatCount()) === 1) {
            $seats = $quote->getLease()->getLeaseRequest()->getSeatCount()[0];
        }
        $seats = $vehicle->getSeatCount() === 0 ? 'Compact' : $seats;
        $seats = $vehicle->getSeatCount() === -1 ? 'Pool Vehicle' : $seats;
        $this->seatCount = $seats === null ? '-' : (string)$seats;
    }

    public function getDefaults(LeaseQuoteInterface $quote): LeaseAgreementConfig
    {
        $clear = static function (string $input) {
            return preg_replace('/[^\S\t]+/', ' ', $input);
        };
        $config = new LeaseAgreementConfig($quote->getLease());
        $config->updateByForm(
            LeaseAgreementForm::createWithValues(
                // REAL CODE: each of the strings below is a multi-sentence
                // customer-facing legal paragraph in the real product.
                // Replaced with one short synthetic sentence per clause for
                // safety. Shape preserved.
                driverExperience: $clear(
                    'All vehicles meet platform quality criteria, fully serviced and insured prior to handover.'
                ),
                pickupAndKeysHandover: $clear(
                    "Drivers receive keys/fobs at pickup and are responsible for return as per dropoff instructions."
                ),
                damagesToTheVehicle: "Drivers are responsible for damage beyond reasonable wear and tear and must notify $this->fleetbaseEmail.",
                otherProvisions: [
                    'This Agreement becomes valid and effective as of the date of its conclusion.',
                    $clear('Only the number of drivers stipulated above are authorised to operate the vehicle.'),
                    $clear('Vehicles must not be used for any illegal activity.'),
                    'Smoking is not permitted in the vehicle and will result in extra charges.',
                    $clear('Drivers must comply with any additional usage rules outlined before pickup.'),
                    $clear('Pets are permitted in specific vehicles only and the Driver is required to seek authorisation.'),
                    $clear('Fleetbase cannot accept liability for the theft and/or damage of personal belongings.'),
                    'Photo ID may be required at pickup.',
                ],
                usageRulesAndRegulations: [
                    'The Driver shall use the Vehicle solely for the purpose of authorised travel.',
                    $clear('At the end of the lease term, the Driver is obliged to return the vehicle in equivalent condition.'),
                    $clear("In case of an issue with the vehicle, please contact Fleetbase via $this->fleetbaseEmail or $this->fleetbasePhone."),
                ],
            )
        );

        return $config;
    }
}
