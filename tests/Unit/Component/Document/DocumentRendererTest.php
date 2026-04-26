<?php

declare(strict_types=1);

namespace App\Tests\Unit\Component\Document;

use App\Component\Document\Contract\HtmlRendererInterface;
use App\Component\Document\Contract\PdfEngineInterface;
use App\Component\Document\Dto\GeneratedDocument;
use App\Component\Document\Dto\PageLayout;
use App\Component\Document\Dto\RenderDocumentRequest;
use App\Component\Document\Dto\RenderedHtml;
use App\Component\Document\Dto\TemplateDefinition;
use App\Component\Document\Service\DocumentRenderer;
use PHPUnit\Framework\TestCase;

final class DocumentRendererTest extends TestCase
{
    public function testRenderRoutesHtmlRendererOutputIntoPdfEngine(): void
    {
        $template = new TemplateDefinition('agreement.html.twig', '/tmp/templates');
        $variables = ['report' => 'mock-report'];
        $layout = PageLayout::default();
        $renderedHtml = new RenderedHtml('<html>x</html>');
        $generated = new GeneratedDocument('PDF-bytes');

        $htmlRenderer = $this->createMock(HtmlRendererInterface::class);
        $htmlRenderer->expects(self::once())
            ->method('render')
            ->with($template, $variables)
            ->willReturn($renderedHtml);

        $pdfEngine = $this->createMock(PdfEngineInterface::class);
        $pdfEngine->expects(self::once())
            ->method('generate')
            ->with($renderedHtml, $layout)
            ->willReturn($generated);

        $renderer = new DocumentRenderer($htmlRenderer, $pdfEngine);
        $result = $renderer->render(new RenderDocumentRequest($template, $variables, $layout));

        self::assertSame($generated, $result);
    }
}
