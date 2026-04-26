<?php

declare(strict_types=1);

namespace App\Component\Document\Pdf;

use App\Component\Document\Contract\PdfEngineInterface;
use App\Component\Document\Dto\GeneratedDocument;
use App\Component\Document\Dto\PageLayout;
use App\Component\Document\Dto\RenderedHtml;

/**
 * Config-driven PDF engine that delegates to either wkhtmltopdf (local)
 * or Gotenberg (remote) based on the configured engine name.
 *
 * This allows gradual rollout: switch via env var without code changes.
 */
final readonly class ConfigurablePdfEngine implements PdfEngineInterface
{
    public function __construct(
        private string $engine,
        private PdfEngineInterface $wkhtmlToPdfEngine,
        private PdfEngineInterface $remotePdfEngine,
    ) {
    }

    public function generate(RenderedHtml $html, PageLayout $layout): GeneratedDocument
    {
        return $this->resolveEngine()->generate($html, $layout);
    }

    private function resolveEngine(): PdfEngineInterface
    {
        return match ($this->engine) {
            'gotenberg' => $this->remotePdfEngine,
            default => $this->wkhtmlToPdfEngine,
        };
    }
}
