<?php

declare(strict_types=1);

namespace App\Component\Document\Exception;

use RuntimeException;

class TemplateNotFoundException extends RuntimeException
{
    public static function forKey(string $key): self
    {
        return new self(sprintf('Template not found for key "%s".', $key));
    }
}
