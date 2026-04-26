<?php

namespace App\Component\PdfGenerator\Pdf;

interface PdfTemplateInterface
{
    public function getConfig(): array;

    public function getTwigFileName(): string;

    public function getLayoutConfig(): LayoutConfig;
}
