<?php

declare(strict_types=1);

namespace App\Component\Document\Pdf;

use App\Component\Document\Contract\PdfEngineInterface;
use App\Component\Document\Dto\GeneratedDocument;
use App\Component\Document\Dto\PageLayout;
use App\Component\Document\Dto\RenderedHtml;
use App\Component\Document\Exception\PdfEngineException;
use mikehaertl\wkhtmlto\Pdf;

/**
 * Compatibility adapter: generates PDFs via wkhtmltopdf using the same
 * settings as the legacy PdfGenerator. This is the transitional engine
 * until Gotenberg takes over.
 */
final readonly class WkhtmlToPdfEngine implements PdfEngineInterface
{
    public function __construct(
        private string $binary,
        private bool $enableXvfb,
    ) {
    }

    public function generate(RenderedHtml $html, PageLayout $layout): GeneratedDocument
    {
        $pdf = new Pdf([
            'binary' => sprintf('%s -s %s -O %s --zoom 1.3', $this->binary, $layout->paperSize, $layout->orientation),
            'no-outline',
            'enable-local-file-access',
            'encoding' => 'UTF-8',
            'margin-top' => $layout->marginTop,
            'margin-right' => $layout->marginRight,
            'margin-bottom' => $layout->marginBottom,
            'margin-left' => $layout->marginLeft,
            'commandOptions' => [
                'enableXvfb' => $this->enableXvfb,
                'xvfbRunBinary' => '/usr/bin/xvfb-run',
                'xvfbRunOptions' => '--auto-servernum --server-args="-screen 0, 640x480x24"',
            ],
        ]);

        $pdf->addPage($html->html);
        $result = $pdf->toString();

        if (!is_string($result)) {
            throw PdfEngineException::conversionFailed('wkhtmltopdf', $pdf->getError());
        }

        return new GeneratedDocument($result);
    }
}
