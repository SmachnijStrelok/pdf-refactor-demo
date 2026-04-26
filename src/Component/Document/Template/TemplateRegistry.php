<?php

declare(strict_types=1);

namespace App\Component\Document\Template;

use App\Component\Document\Contract\TemplateRegistryInterface;
use App\Component\Document\Dto\TemplateDefinition;
use App\Component\Document\Exception\TemplateNotFoundException;

/**
 * In-memory registry of `TemplateDefinition` keyed by symbolic name.
 *
 * Per-module template providers can register their templates here so
 * callers do not have to construct `TemplateDefinition` directly.
 */
final class TemplateRegistry implements TemplateRegistryInterface
{
    /**
     * @var array<string, TemplateDefinition>
     */
    private array $templates = [];

    public function register(string $key, TemplateDefinition $template): void
    {
        $this->templates[$key] = $template;
    }

    public function get(string $key): TemplateDefinition
    {
        if (!isset($this->templates[$key])) {
            throw TemplateNotFoundException::forKey($key);
        }

        return $this->templates[$key];
    }
}
