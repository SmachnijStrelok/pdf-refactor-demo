<?php

declare(strict_types=1);

namespace App\Tests\Unit\Component\Document;

use App\Component\Document\Dto\PageLayout;
use PHPUnit\Framework\TestCase;

final class PageLayoutTest extends TestCase
{
    public function testDefaultLayoutMatchesLegacyHardcodedValues(): void
    {
        $layout = PageLayout::default();

        // The legacy PdfGenerator::generate() hard-coded these:
        //   binary => '... -s A4 -O Portrait --zoom 1.3'
        //   margin-top => '1.25cm', margin-right => '2.5cm',
        //   margin-bottom => '1.25cm', margin-left => '2.5cm'
        // PageLayout::default() must produce byte-identical wkhtmltopdf
        // arguments for any caller that does not override them.
        self::assertSame('A4', $layout->paperSize);
        self::assertSame('Portrait', $layout->orientation);
        self::assertSame('1.25cm', $layout->marginTop);
        self::assertSame('2.5cm', $layout->marginRight);
        self::assertSame('1.25cm', $layout->marginBottom);
        self::assertSame('2.5cm', $layout->marginLeft);
    }

    public function testCustomLayoutPreservesCallerValues(): void
    {
        $layout = new PageLayout(
            marginTop: '2cm',
            marginRight: '3cm',
            marginBottom: '2cm',
            marginLeft: '3cm',
        );

        self::assertSame('2cm', $layout->marginTop);
        self::assertSame('3cm', $layout->marginRight);
        self::assertSame('2cm', $layout->marginBottom);
        self::assertSame('3cm', $layout->marginLeft);
        self::assertSame('A4', $layout->paperSize);
        self::assertSame('Portrait', $layout->orientation);
    }
}
