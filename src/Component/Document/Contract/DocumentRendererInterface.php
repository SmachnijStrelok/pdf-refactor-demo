<?php

declare(strict_types=1);

namespace App\Component\Document\Contract;

use App\Component\Document\Dto\GeneratedDocument;
use App\Component\Document\Dto\RenderDocumentRequest;
use App\Component\Document\Exception\DocumentRenderException;
use App\Component\Document\Exception\PdfEngineException;

interface DocumentRendererInterface
{
    /**
     * End-to-end: render HTML from template, then convert to PDF.
     *
     * @throws DocumentRenderException
     * @throws PdfEngineException
     */
    public function render(RenderDocumentRequest $request): GeneratedDocument;
}
