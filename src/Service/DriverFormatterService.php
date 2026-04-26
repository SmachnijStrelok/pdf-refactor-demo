<?php

namespace App\Service;

class DriverFormatterService
{
    /**
     * @param int[] $passengerAges
     */
    public function formatOccupantCount(int $numberOfDrivers, int $numberOfPassengers, array $passengerAges): string
    {
        $bits = [];
        if ($numberOfDrivers > 0) {
            $bits[] = sprintf('%d driver%s', $numberOfDrivers, $numberOfDrivers === 1 ? '' : 's');
        }
        if ($numberOfPassengers > 0) {
            $bits[] = sprintf('%d passenger%s', $numberOfPassengers, $numberOfPassengers === 1 ? '' : 's');
        }
        if ($passengerAges !== []) {
            $bits[] = '(ages '.implode(', ', $passengerAges).')';
        }

        return $bits === [] ? '0' : implode(' ', $bits);
    }
}
