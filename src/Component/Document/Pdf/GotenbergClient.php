<?php

declare(strict_types=1);

namespace App\Component\Document\Pdf;

use App\Component\Document\Dto\PageLayout;
use App\Component\Document\Exception\PdfEngineException;

/**
 * Low-level HTTP client for the Gotenberg HTML-to-PDF conversion endpoint.
 *
 * @see https://gotenberg.dev/docs/routes#html-file-into-pdf-route
 */
final readonly class GotenbergClient
{
    public function __construct(private string $gotenbergBaseUrl)
    {
    }

    /**
     * Send an HTML string to Gotenberg and receive the PDF binary.
     *
     * @throws PdfEngineException
     */
    public function convertHtmlToPdf(string $html, PageLayout $layout): string
    {
        $url = rtrim($this->gotenbergBaseUrl, '/').'/forms/chromium/convert/html';

        $boundary = bin2hex(random_bytes(16));
        $body = $this->buildMultipartBody($boundary, $html, $layout);

        $ch = curl_init();
        if ($ch === false) {
            throw PdfEngineException::conversionFailed('gotenberg', 'Failed to initialize cURL');
        }

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                sprintf('Content-Type: multipart/form-data; boundary=%s', $boundary),
            ],
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false || $error !== '') {
            throw PdfEngineException::conversionFailed('gotenberg', sprintf('cURL error: %s', $error));
        }

        if ($httpCode !== 200) {
            throw PdfEngineException::conversionFailed(
                'gotenberg',
                sprintf('HTTP %d: %s', $httpCode, substr((string) $response, 0, 500)),
            );
        }

        return (string) $response;
    }

    private function buildMultipartBody(string $boundary, string $html, PageLayout $layout): string
    {
        $parts = [];

        // HTML file part
        $parts[] = sprintf(
            "--%s\r\nContent-Disposition: form-data; name=\"files\"; filename=\"index.html\"\r\nContent-Type: text/html\r\n\r\n%s",
            $boundary,
            $html,
        );

        // Page properties
        $fields = [
            'paperWidth' => $this->paperWidthInches($layout->paperSize),
            'paperHeight' => $this->paperHeightInches($layout->paperSize),
            'marginTop' => $this->cmToInches($layout->marginTop),
            'marginRight' => $this->cmToInches($layout->marginRight),
            'marginBottom' => $this->cmToInches($layout->marginBottom),
            'marginLeft' => $this->cmToInches($layout->marginLeft),
            'landscape' => $layout->orientation === 'Landscape' ? 'true' : 'false',
            'preferCssPageSize' => 'false',
        ];

        foreach ($fields as $name => $value) {
            $parts[] = sprintf(
                "--%s\r\nContent-Disposition: form-data; name=\"%s\"\r\n\r\n%s",
                $boundary,
                $name,
                $value,
            );
        }

        return implode("\r\n", $parts).sprintf("\r\n--%s--\r\n", $boundary);
    }

    private function cmToInches(string $value): string
    {
        $numeric = (float) str_replace('cm', '', $value);

        return sprintf('%.4f', $numeric / 2.54);
    }

    private function paperWidthInches(string $paperSize): string
    {
        return match ($paperSize) {
            'Letter' => '8.5',
            default => '8.27', // A4
        };
    }

    private function paperHeightInches(string $paperSize): string
    {
        return match ($paperSize) {
            'Letter' => '11',
            default => '11.7', // A4
        };
    }
}
