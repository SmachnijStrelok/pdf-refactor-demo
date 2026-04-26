<?php

declare(strict_types=1);

namespace App\Component\Document\Pdf;

use App\Component\Document\Contract\PdfEngineInterface;
use App\Component\Document\Dto\GeneratedDocument;
use App\Component\Document\Dto\PageLayout;
use App\Component\Document\Dto\RenderedHtml;

/**
 * PDF engine backed by Gotenberg (Chromium-based remote rendering).
 */
final readonly class RemotePdfEngine implements PdfEngineInterface
{
    public function __construct(private GotenbergClient $client)
    {
    }

    public function generate(RenderedHtml $html, PageLayout $layout): GeneratedDocument
    {
        $pdfContent = $this->client->convertHtmlToPdf($html->html, $layout);

        return new GeneratedDocument($pdfContent);
    }
}
