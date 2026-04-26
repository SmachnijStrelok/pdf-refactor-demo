<?php

declare(strict_types=1);

namespace App\Component\Document\Exception;

use RuntimeException;

class PdfEngineException extends RuntimeException
{
    public static function conversionFailed(string $engine, string $message): self
    {
        return new self(sprintf('PDF engine "%s" failed: %s', $engine, $message));
    }
}
