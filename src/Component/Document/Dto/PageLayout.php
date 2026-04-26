<?php

declare(strict_types=1);

namespace App\Component\Document\Dto;

/**
 * Page layout configuration for PDF rendering (margins, orientation, paper size).
 */
final readonly class PageLayout
{
    public function __construct(
        public string $marginTop = '1.25cm',
        public string $marginRight = '2.5cm',
        public string $marginBottom = '1.25cm',
        public string $marginLeft = '2.5cm',
        public string $paperSize = 'A4',
        public string $orientation = 'Portrait',
    ) {
    }

    public static function default(): self
    {
        return new self();
    }
}
