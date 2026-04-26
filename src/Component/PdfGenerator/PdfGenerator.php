<?php

namespace App\Component\PdfGenerator;

use App\Component\PdfGenerator\Pdf\PdfTemplateInterface;
use mikehaertl\wkhtmlto\Pdf;
use RuntimeException;

class PdfGenerator
{
    private TwigRenderService $renderService;
    private string $binary;
    private bool $enableXvfb;

    public function __construct(TwigRenderService $renderService, string $binary, bool $enableXvfb)
    {
        $this->renderService = $renderService;
        $this->binary = $binary;
        $this->enableXvfb = $enableXvfb;
    }

    /**
     * @throws RuntimeException
     */
    public function generate(PdfTemplateInterface $pdfTemplate): string
    {
        $html = $this->renderService->buildTemplate($pdfTemplate->getTwigFileName(), $pdfTemplate->getConfig());
        $pdf = new Pdf(
            [
                'binary' => sprintf('%s -s A4 -O Portrait --zoom 1.3', $this->binary),
                'no-outline',
                'enable-local-file-access',
                'encoding' => 'UTF-8',
                'margin-top' => $pdfTemplate->getLayoutConfig()->getMarginTop(),
                'margin-right' => $pdfTemplate->getLayoutConfig()->getMarginRight(),
                'margin-bottom' => $pdfTemplate->getLayoutConfig()->getMarginBottom(),
                'margin-left' => $pdfTemplate->getLayoutConfig()->getMarginLeft(),
                'commandOptions' => [
                    'enableXvfb' => $this->enableXvfb,
                    // Optional: Set your path to xvfb-run. Default is just 'xvfb-run'.
                    'xvfbRunBinary' => '/usr/bin/xvfb-run',
                    // Optional: Set options for xfvb-run. The following defaults are used.
                    'xvfbRunOptions' => '--auto-servernum --server-args="-screen 0, 640x480x24"',
                ],
            ]
        );
        $pdf->addPage($html);
        $result = $pdf->toString();

        if (is_string($result) === false) {
            throw new RuntimeException('Cannot create pdf'.$pdf->getError());
        }

        return $result;
    }
}
