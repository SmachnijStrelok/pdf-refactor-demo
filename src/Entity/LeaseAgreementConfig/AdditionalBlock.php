<?php

namespace App\Entity\LeaseAgreementConfig;

class AdditionalBlock
{
    public function __construct(
        public readonly string $title,
        public readonly string $body,
    ) {
    }
}
