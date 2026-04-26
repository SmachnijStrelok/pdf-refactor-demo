<?php

namespace App\Component\PdfGenerator\Object\LeaseAgreement;

use App\Entity\Lease\LeaseProperty\LeaseQuoteInterface;
use App\Entity\LeaseAgreementConfig;

class LeaseAgreementQuoteObject
{
    public readonly string $number;
    public readonly string $clientName;
    public readonly int $numberOfDrivers;
    public readonly int $numberOfPassengers;

    public function __construct(LeaseQuoteInterface $quote, ?LeaseAgreementConfig $config)
    {
        $this->number = $quote->getNumber();
        $this->clientName = $quote->getClientName();
        $this->numberOfDrivers = $quote->getNumberOfDrivers();
        $this->numberOfPassengers = $quote->getNumberOfPassengers();
    }
}
