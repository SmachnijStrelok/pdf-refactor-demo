<?php

declare(strict_types=1);

namespace App\Component\Document\Dto;

/**
 * Identifies a Twig template by name and its base directory.
 */
final readonly class TemplateDefinition
{
    public function __construct(
        public string $templateName,
        public string $templateDirectory,
    ) {
    }
}
