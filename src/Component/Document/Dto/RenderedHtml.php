<?php

declare(strict_types=1);

namespace App\Component\Document\Dto;

/**
 * Intermediate result after Twig rendering, before PDF conversion.
 */
final readonly class RenderedHtml
{
    public function __construct(
        public string $html,
    ) {
    }
}
