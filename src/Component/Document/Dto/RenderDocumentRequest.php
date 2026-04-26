<?php

declare(strict_types=1);

namespace App\Component\Document\Dto;

/**
 * Everything the Document subsystem needs to render a PDF:
 * template identity, template variables, and page layout.
 */
final readonly class RenderDocumentRequest
{
    /**
     * @param array<string, mixed> $templateVariables
     */
    public function __construct(
        public TemplateDefinition $template,
        public array $templateVariables,
        public PageLayout $pageLayout,
    ) {
    }
}
