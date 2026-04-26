<?php

declare(strict_types=1);

namespace App\Component\Document\Exception;

use RuntimeException;
use Throwable;

class DocumentRenderException extends RuntimeException
{
    public static function fromTwigError(string $templateName, Throwable $previous): self
    {
        return new self(
            sprintf('Failed to render Twig template "%s": %s', $templateName, $previous->getMessage()),
            previous: $previous,
        );
    }
}
