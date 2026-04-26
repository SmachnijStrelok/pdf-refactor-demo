<?php

namespace App\Component\PdfGenerator\Pdf;

class LayoutConfig
{
    private string $marginTop;
    private string $marginRight;
    private string $marginBottom;
    private string $marginLeft;

    public function __construct(
        string $marginTop = '1.25cm',
        string $marginRight = '2.5cm',
        string $marginBottom = '1.25cm',
        string $marginLeft = '2.5cm',
    ) {
        $this->marginTop = $marginTop;
        $this->marginRight = $marginRight;
        $this->marginBottom = $marginBottom;
        $this->marginLeft = $marginLeft;
    }

    public function getMarginTop(): string
    {
        return $this->marginTop;
    }

    public function getMarginRight(): string
    {
        return $this->marginRight;
    }

    public function getMarginBottom(): string
    {
        return $this->marginBottom;
    }

    public function getMarginLeft(): string
    {
        return $this->marginLeft;
    }
}
