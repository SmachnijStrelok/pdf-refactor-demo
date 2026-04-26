<?php

namespace App\Entity\Lease\LeaseProperty;

use App\Entity\Lease;

interface LeaseQuoteInterface
{
    public function getId(): ?int;

    public function getNumber(): string;

    public function getLease(): Lease;

    public function getNumberOfDrivers(): int;

    public function getNumberOfPassengers(): int;

    public function getClientName(): string;
}
