<?php

declare(strict_types=1);

namespace App\Component\Document\Service;

use App\Component\Document\Dto\GeneratedDocument;
use Symfony\Component\HttpFoundation\Response;

/**
 * Creates HTTP responses for document downloads.
 */
final class DocumentResponseFactory
{
    public function createDownloadResponse(GeneratedDocument $document, string $fileName): Response
    {
        return new Response(
            content: $document->content,
            status: Response::HTTP_OK,
            headers: [
                'Content-Type' => $document->mimeType,
                'Content-Disposition' => sprintf('attachment; filename=%s', $fileName),
            ],
        );
    }

    /**
     * Inline-disposition variant — same content, but rendered in the browser
     * tab instead of downloaded. Useful for "preview before download" flows.
     */
    public function createInlineResponse(GeneratedDocument $document, string $fileName): Response
    {
        return new Response(
            content: $document->content,
            status: Response::HTTP_OK,
            headers: [
                'Content-Type' => $document->mimeType,
                'Content-Disposition' => sprintf('inline; filename=%s', $fileName),
            ],
        );
    }
}
