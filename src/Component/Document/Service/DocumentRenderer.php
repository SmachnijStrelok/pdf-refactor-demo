<?php

declare(strict_types=1);

namespace App\Component\Document\Service;

use App\Component\Document\Contract\DocumentRendererInterface;
use App\Component\Document\Contract\HtmlRendererInterface;
use App\Component\Document\Contract\PdfEngineInterface;
use App\Component\Document\Dto\GeneratedDocument;
use App\Component\Document\Dto\RenderDocumentRequest;

/**
 * Orchestrates HTML rendering + PDF conversion.
 */
final readonly class DocumentRenderer implements DocumentRendererInterface
{
    public function __construct(
        private HtmlRendererInterface $htmlRenderer,
        private PdfEngineInterface $pdfEngine,
    ) {
    }

    public function render(RenderDocumentRequest $request): GeneratedDocument
    {
        $html = $this->htmlRenderer->render($request->template, $request->templateVariables);

        return $this->pdfEngine->generate($html, $request->pageLayout);
    }
}
