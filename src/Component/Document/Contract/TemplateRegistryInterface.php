<?php

declare(strict_types=1);

namespace App\Component\Document\Contract;

use App\Component\Document\Dto\TemplateDefinition;
use App\Component\Document\Exception\TemplateNotFoundException;

/**
 * Lookup contract for `TemplateDefinition` by symbolic key.
 *
 * Intended for centralised template registration if multiple modules
 * end up sharing the same Twig templates. Per-module template
 * providers can register their templates here so callers do not have
 * to construct `TemplateDefinition` directly.
 */
interface TemplateRegistryInterface
{
    public function register(string $key, TemplateDefinition $template): void;

    /**
     * @throws TemplateNotFoundException
     */
    public function get(string $key): TemplateDefinition;
}
