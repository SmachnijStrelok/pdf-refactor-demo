<?php

declare(strict_types=1);

namespace App\Tests\Unit\Component\Document;

use App\Component\Document\Contract\PdfEngineInterface;
use App\Component\Document\Dto\GeneratedDocument;
use App\Component\Document\Dto\PageLayout;
use App\Component\Document\Dto\RenderedHtml;
use App\Component\Document\Pdf\ConfigurablePdfEngine;
use PHPUnit\Framework\TestCase;

final class ConfigurablePdfEngineTest extends TestCase
{
    public function testWkhtmltopdfRouteDispatchesToLocalEngine(): void
    {
        $html = new RenderedHtml('<html>x</html>');
        $layout = PageLayout::default();
        $expected = new GeneratedDocument('wkhtml-bytes');

        $wkhtml = $this->createMock(PdfEngineInterface::class);
        $wkhtml->expects(self::once())->method('generate')->willReturn($expected);

        $remote = $this->createMock(PdfEngineInterface::class);
        $remote->expects(self::never())->method('generate');

        $engine = new ConfigurablePdfEngine('wkhtmltopdf', $wkhtml, $remote);

        self::assertSame($expected, $engine->generate($html, $layout));
    }

    public function testGotenbergRouteDispatchesToRemoteEngine(): void
    {
        $html = new RenderedHtml('<html>x</html>');
        $layout = PageLayout::default();
        $expected = new GeneratedDocument('gotenberg-bytes');

        $wkhtml = $this->createMock(PdfEngineInterface::class);
        $wkhtml->expects(self::never())->method('generate');

        $remote = $this->createMock(PdfEngineInterface::class);
        $remote->expects(self::once())->method('generate')->willReturn($expected);

        $engine = new ConfigurablePdfEngine('gotenberg', $wkhtml, $remote);

        self::assertSame($expected, $engine->generate($html, $layout));
    }

    public function testUnknownEngineFallsThroughToLocalEngine(): void
    {
        $html = new RenderedHtml('<html>x</html>');
        $layout = PageLayout::default();
        $expected = new GeneratedDocument('default-bytes');

        $wkhtml = $this->createMock(PdfEngineInterface::class);
        $wkhtml->expects(self::once())->method('generate')->willReturn($expected);

        $remote = $this->createMock(PdfEngineInterface::class);
        $remote->expects(self::never())->method('generate');

        $engine = new ConfigurablePdfEngine('something-unrecognised', $wkhtml, $remote);

        self::assertSame($expected, $engine->generate($html, $layout));
    }
}
