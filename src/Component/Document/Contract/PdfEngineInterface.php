<?php

declare(strict_types=1);

namespace App\Component\Document\Contract;

use App\Component\Document\Dto\GeneratedDocument;
use App\Component\Document\Dto\PageLayout;
use App\Component\Document\Dto\RenderedHtml;
use App\Component\Document\Exception\PdfEngineException;

interface PdfEngineInterface
{
    /**
     * Convert rendered HTML into a PDF document.
     *
     * @throws PdfEngineException
     */
    public function generate(RenderedHtml $html, PageLayout $layout): GeneratedDocument;
}
