<?php

declare(strict_types=1);

namespace App\Tests\Unit\Component\Document;

use App\Component\Document\Dto\GeneratedDocument;
use App\Component\Document\Service\DocumentResponseFactory;
use PHPUnit\Framework\TestCase;

final class DocumentResponseFactoryTest extends TestCase
{
    public function testCreateDownloadResponseHasExpectedHeaders(): void
    {
        $factory = new DocumentResponseFactory();
        $document = new GeneratedDocument('PDF-bytes', 'application/pdf');

        $response = $factory->createDownloadResponse($document, 'agreement.pdf');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('PDF-bytes', $response->getContent());
        self::assertSame('application/pdf', $response->headers->get('Content-Type'));
        self::assertSame(
            'attachment; filename=agreement.pdf',
            $response->headers->get('Content-Disposition'),
        );
    }

    public function testCreateInlineResponseSetsInlineDisposition(): void
    {
        $factory = new DocumentResponseFactory();
        $document = new GeneratedDocument('PDF-bytes');

        $response = $factory->createInlineResponse($document, 'preview.pdf');

        self::assertSame('inline; filename=preview.pdf', $response->headers->get('Content-Disposition'));
    }
}
