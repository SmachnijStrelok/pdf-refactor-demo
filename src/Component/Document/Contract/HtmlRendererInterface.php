<?php

declare(strict_types=1);

namespace App\Component\Document\Contract;

use App\Component\Document\Dto\RenderedHtml;
use App\Component\Document\Dto\TemplateDefinition;
use App\Component\Document\Exception\DocumentRenderException;

interface HtmlRendererInterface
{
    /**
     * Render a template into HTML.
     *
     * @param array<string, mixed> $variables
     *
     * @throws DocumentRenderException
     */
    public function render(TemplateDefinition $template, array $variables): RenderedHtml;
}
