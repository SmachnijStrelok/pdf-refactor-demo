<?php

namespace App\Component\PdfGenerator\Helper;

class FleetbaseRegionalContactsHelper
{
    /** @var array<string, array{phone: ?string, email: ?string, timezone: ?string}> */
    private const REGIONS = [
        'EMEA' => ['phone' => '+44 20 7000 0000', 'email' => 'support-emea@fleetbase.io', 'timezone' => 'Europe/London'],
        'NA' => ['phone' => '+1 415 555 0100', 'email' => 'support-na@fleetbase.io', 'timezone' => 'America/Los_Angeles'],
        'APAC' => ['phone' => '+65 6000 0000', 'email' => 'support-apac@fleetbase.io', 'timezone' => 'Asia/Singapore'],
    ];

    private const FALLBACK = [
        'phone' => '+44 20 7000 0000',
        'email' => 'support@fleetbase.io',
        'timezone' => 'UTC',
    ];

    /**
     * @return array{phone: ?string, email: ?string, timezone: ?string}
     */
    public static function getByRegion(?string $region): array
    {
        if ($region === null || !isset(self::REGIONS[$region])) {
            return self::FALLBACK;
        }

        return self::REGIONS[$region];
    }
}
