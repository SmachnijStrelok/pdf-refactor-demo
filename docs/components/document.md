# Component: `App\Component\Document`

Shared rendering subsystem. Three concerns split into three contracts:

- `Contract\HtmlRendererInterface` — `(TemplateDefinition, array $variables): RenderedHtml`.
- `Contract\PdfEngineInterface` — `(RenderedHtml, PageLayout): GeneratedDocument`.
- `Contract\DocumentRendererInterface` — orchestrates HTML → PDF; the only contract that callers depend on.

## Implementations

- `Html\TwigHtmlRenderer` — Twig-backed, caches one `Twig\Environment` per `templateDirectory`.
- `Pdf\WkhtmlToPdfEngine` — wkhtmltopdf adapter; byte-identical wkhtmltopdf invocation as the legacy `App\Component\PdfGenerator`.
- `Pdf\GotenbergClient` — multipart cURL POST to `{GOTENBERG_BASE_URL}/forms/chromium/convert/html`.
- `Pdf\RemotePdfEngine` — delegates to `GotenbergClient`.
- `Pdf\ConfigurablePdfEngine` — `match($engine)` dispatch on `PDF_ENGINE`. Default `'wkhtmltopdf'`.
- `Service\DocumentRenderer` — composes `HtmlRendererInterface` + `PdfEngineInterface`.
- `Service\DocumentResponseFactory::createDownloadResponse(GeneratedDocument, string $fileName): Response`.

## DTOs

`Dto\{RenderDocumentRequest, TemplateDefinition, PageLayout, RenderedHtml, GeneratedDocument}` — all `final readonly`.

## Configuration (in central `config/services.yaml`)

```yaml
parameters:
  pdf.binary:           '%env(PDF_BINARY)%'
  pdf.enable_xvfb:      '%env(bool:PDF_ENABLE_XVFB)%'
  gotenberg.base_url:   '%env(GOTENBERG_BASE_URL)%'
  pdf.engine:           '%env(PDF_ENGINE)%'
  pdf.asset_base_path:  '%env(PDF_ASSET_BASE_PATH)%'

  env(GOTENBERG_BASE_URL):  'http://api-gotenberg:3000'
  env(PDF_ENGINE):          'wkhtmltopdf'
  env(PDF_ASSET_BASE_PATH): 'file:///app/src/Resources'

services:
  App\Component\Document\Pdf\WkhtmlToPdfEngine:
    arguments: { $binary: '%pdf.binary%', $enableXvfb: '%pdf.enable_xvfb%' }
  App\Component\Document\Pdf\GotenbergClient:
    arguments: { $gotenbergBaseUrl: '%gotenberg.base_url%' }
  App\Component\Document\Pdf\ConfigurablePdfEngine:
    arguments:
      $engine: '%pdf.engine%'
      $wkhtmlToPdfEngine: '@App\Component\Document\Pdf\WkhtmlToPdfEngine'
      $remotePdfEngine:   '@App\Component\Document\Pdf\RemotePdfEngine'
  App\Component\Document\Contract\PdfEngineInterface:
    alias: App\Component\Document\Pdf\ConfigurablePdfEngine
```

## Caller pattern

Each module owns a `Document/` (or `Service/Document/`) directory with:
- `Builder/<Flow>PayloadBuilder` — wraps the legacy `App\Component\PdfGenerator\Object\<Flow>` into a typed `<Flow>Payload` DTO.
- `Dto/<Flow>Payload::toTemplateVariables(): array`.
- `Template/<Flow>TemplateProvider::getTemplate(): TemplateDefinition` + `getAssetBasePath(): string` + `getPageLayout(): PageLayout`.

The caller builds a `RenderDocumentRequest` and calls
`DocumentRendererInterface::render(...)`. The result is a
`GeneratedDocument`; HTTP wrapping happens via `DocumentResponseFactory`
(handover, certificate) or inline in the controller (lease agreement
— intentional debt #3).

## Switching to Gotenberg

`PDF_ENGINE=gotenberg` + `PDF_ASSET_BASE_PATH=http://api-nginx/_pdf-assets`.
Per-environment in helm/CI; no commit in this repo flips the default
(intentional debt #4).
