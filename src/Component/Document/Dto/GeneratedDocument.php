<?php

declare(strict_types=1);

namespace App\Component\Document\Dto;

/**
 * Final rendered document: binary content + metadata.
 */
final readonly class GeneratedDocument
{
    public function __construct(
        public string $content,
        public string $mimeType = 'application/pdf',
    ) {
    }
}
