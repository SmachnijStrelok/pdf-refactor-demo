# 05 — Code example index

Code examples grouped by what they demonstrate. Each example points
to a file path, a commit (or commit pair for before/after), and a
short note on whether it's safe to quote verbatim or needs light
adaptation in article prose.

All paths are relative to
`~/projects/pdf-module-refactoring/synthetic-pdf-refactor-demo/`.

---

## Bucket 1 — Old smells (the BEFORE state)

### 1.1 — God component imports domain classes
- **Files**:
  - `src/Component/PdfGenerator/Service/LeaseAgreementPdfBuilder.php`
  - `src/Component/PdfGenerator/Object/LeaseAgreement/LeaseAgreementObject.php`
- **Anchor commit**: at `4fb9759` (baseline) and through `12f2cc2`
  (commit 07) for the builder; the Object class survives at HEAD as
  intentional debt #1.
- **Shows**: a "PDF" component that knows about `LeaseQuoteInterface`,
  `LeaseAgreementConfig`, `Lease`, `DriverProfile`, `LeaseVehicle`.
- **Bucket**: old smell.
- **Quote directly**: yes — the imports list at the top is article-
  worthy. Show 5-8 imports, not all of them.
- **Why valuable**: this is the visual answer to "what does it mean
  for a technical component to know too much about the domain?"

### 1.2 — Tight wkhtmltopdf coupling at the call site
- **File**: `src/Component/PdfGenerator/PdfGenerator.php` (deleted in
  commit 13; available at any commit before `7ca2eca`)
- **Anchor commit**: pre-13. Easiest to read at `4fb9759`.
- **Shows**: hardcoded `mikehaertl\wkhtmlto\Pdf` instantiation with
  a byte-string of options including
  `enable-local-file-access`, xvfb-run path, and `--zoom 1.3`.
- **Bucket**: old smell.
- **Quote directly**: yes — quote the `'binary'`, `'no-outline'`,
  `'enable-local-file-access'`, `'commandOptions'` block. ~10 lines.
- **Why valuable**: this is the byte-string the article's "we
  preserved this exactly" claim depends on.

### 1.3 — Doctrine entity-graph traversal at PDF-build time
- **File**: `src/Component/PdfGenerator/Object/LeaseAgreement/LeaseAgreementObject.php`
- **Anchor commit**: at HEAD — survives as intentional debt #1.
- **Shows**: constructor walks
  `$quote->getLease()->getLeaseRequest()->getClientCompany()->getClientCompanyName()`
  and similar chains, synchronously, building the template variables.
- **Bucket**: old smell + intentional debt.
- **Quote directly**: yes — pick 3-4 chained accessor lines from the
  constructor.
- **Why valuable**: shows what it means for a "view object" to be a
  hidden N+1 query landmine.

### 1.4 — `file://` filesystem assumption
- **File (before)**: `src/Resources/pdf-template/base-delivery-handover.html.twig`
  at any commit before `3b99f4c` (10b).
- **File (after)**: same path at HEAD.
- **Anchor commit pair**: pre-10b vs `3b99f4c`.
- **Shows**: 4 `url(file:///app/src/Resources/fonts/...)` references
  → 4 `url({{ assetBasePath }}/fonts/...)` references.
- **Bucket**: asset/runtime problems → portability fix.
- **Quote directly**: yes — pair one `@font-face` block before and
  after. ~6 lines each side.
- **Why valuable**: this is the article's most concrete "before/
  after" template diff.

### 1.5 — External CDN dependencies
- **File (before)**: `src/Resources/pdf-template/lease-agreement.html.twig`
  pre-10b.
- **File (after)**: same at HEAD.
- **Anchor commit pair**: pre-10b vs `3b99f4c`.
- **Shows**:
  `<link href='https://fonts.googleapis.com/css?family=Lato'>` and
  `<img src='https://cdn.fleetbase.io/images/fleetbase-logo.png'>`
  → local `@font-face` and `<img src='{{ assetBasePath }}/...'>`.
- **Bucket**: asset/runtime problems → portability fix.
- **Quote directly**: yes — both lines, before and after.
- **Why valuable**: the latency/silent-degradation argument needs a
  visible CDN URL to land.

### 1.6 — `PdfTemplateInterface` conflates three concerns
- **File**: `src/Component/PdfGenerator/Pdf/PdfTemplateInterface.php`
  (deleted in commit 13).
- **Anchor commit**: pre-13.
- **Shows**: three methods (`getConfig()`, `getTwigFileName()`,
  `getLayoutConfig()`) on one interface.
- **Bucket**: old smell → boundary introduction.
- **Quote directly**: yes — the entire interface is 6-8 lines.
- **Why valuable**: paired with the new `App\Component\Document`
  contracts (`HtmlRendererInterface`, `PdfEngineInterface`,
  `DocumentRendererInterface`) it's a textbook decomposition.

### 1.7 — Three callers, three different shapes
- **Files (all at baseline)**:
  - `src/Service/Lease/LeaseService.php::getLeaseAgreementPdf` (god
    service)
  - `src/Module/LeaseHandover/Service/Admin/DeliveryHandoverPdfService.php::getResponse`
    (module wrapper)
  - `src/Module/DriverAcademy/Service/Admin/DriverCertificateService.php::downloadCertificate`
    (in-place injection of `PdfGenerator`)
- **Anchor commit**: `4fb9759` for the BEFORE state of all three.
- **Bucket**: old smell.
- **Quote directly**: maybe one signature from each, side by side. A
  table is more efficient than three quotes.
- **Why valuable**: the asymmetry is the case-study's strongest
  realism signal.

---

## Bucket 2 — Boundary introduction (the new shape)

### 2.1 — The three new contracts
- **Files** (all at HEAD, all introduced in `2b43e93`):
  - `src/Component/Document/Contract/DocumentRendererInterface.php`
  - `src/Component/Document/Contract/HtmlRendererInterface.php`
  - `src/Component/Document/Contract/PdfEngineInterface.php`
- **Anchor commit**: `2b43e93` (Plan 01).
- **Shows**: three single-purpose interfaces replacing the
  three-method conflated `PdfTemplateInterface`.
- **Bucket**: boundary introduction.
- **Quote directly**: yes — all three together, ~15 lines total.
- **Why valuable**: the article needs the new contracts visible in
  one frame.

### 2.2 — The five DTOs
- **Files** (all in `src/Component/Document/Dto/`, all introduced in
  `2b43e93`):
  - `RenderDocumentRequest.php`
  - `TemplateDefinition.php`
  - `PageLayout.php`
  - `RenderedHtml.php`
  - `GeneratedDocument.php`
- **Anchor commit**: `2b43e93` (Plan 01).
- **Bucket**: boundary introduction.
- **Quote directly**: only `RenderDocumentRequest` (the entry-point
  DTO) and `PageLayout` (because `PageLayout::default()` is the
  "byte-identical wkhtmltopdf invocation" hook). The other three
  can be summarized.
- **Why valuable**: shows that the new pipeline takes a request
  object, not a god parameter list.

### 2.3 — `WkhtmlToPdfEngine` byte-identical to legacy
- **File**: `src/Component/Document/Pdf/WkhtmlToPdfEngine.php`
- **Anchor commit**: `ab6b058` (Plan 03).
- **Shows**: the new adapter wraps `mikehaertl\wkhtmlto\Pdf` with the
  same options string as legacy `PdfGenerator::generate(...)`. Same
  `--zoom 1.3`, same `enable-local-file-access`, same xvfb-run path.
- **Bucket**: compatibility-preserving step + boundary introduction.
- **Quote directly**: yes — the `render(...)` method body, ~20 lines.
- **Why valuable**: the article's claim that "the engine swap is not
  the hard part" requires showing how trivially the new engine
  mirrors the old.

---

## Bucket 3 — Compatibility-preserving steps (transition)

### 3.1 — Wrapper-stable-API at the email seam
- **File (after)**: `src/Module/LeaseHandover/Service/Admin/DeliveryHandoverPdfService.php`
  at HEAD or at `b1b629b`.
- **File (caller, untouched)**:
  `src/Module/LeaseHandover/Service/Admin/DeliveryHandoverEmailService.php::prepareAttachments`
- **Anchor commit**: `b1b629b` (Plan 05).
- **Shows**: the `getResponse(): Response`, `generate(): string`,
  `buildFileName(): string` signatures. The internals route through
  `DocumentRenderer` + `DocumentResponseFactory`. The email service is
  not edited.
- **Bucket**: compatibility-preserving step (transition).
- **Quote directly**: yes — the three method signatures, then the
  body of `getResponse` showing the new pipeline.
- **Why valuable**: this is the wrapper-API trick made concrete.

### 3.2 — `ConfigurablePdfEngine` default-off dispatch
- **File**: `src/Component/Document/Pdf/ConfigurablePdfEngine.php`
- **Anchor commit**: `e3b0203` (Plan 06b).
- **Shows**: `match($this->engine)` with a default arm that falls
  through to `WkhtmlToPdfEngine`.
- **Bucket**: compatibility-preserving step + final architecture
  (the dispatch survives at HEAD).
- **Quote directly**: yes — the entire class, ~20-30 lines.
- **Why valuable**: the article's "shipped the code change without
  the ops change" claim depends on this default arm.

### 3.3 — Both lease-agreement routes coexist after Plan 04
- **Files**:
  - `src/Module/LeaseAgreement/Infrastructure/Http/Admin/Controller/LeaseAgreementPdfController.php`
    (new, introduced in `f16de0f`)
  - `src/Controller/Admin/LeaseAgreementController.php` (legacy,
    deleted in `12f2cc2`)
- **Anchor commit**: between `f16de0f` and `12f2cc2`. Easiest to
  inspect at `f16de0f`.
- **Shows**: two separate admin routes for the same logical
  function:
  - `GET /admin/leases/{quoteId}/lease-agreement` (legacy)
  - `GET /admin/lease-agreement/{quoteId}/download` (new)
- **Bucket**: compatibility-preserving step (transition).
- **Quote directly**: maybe show the two route attributes side by
  side; the controller bodies are too long.
- **Why valuable**: visible proof that "the legacy route stayed
  alive next to the new one" was a real engineering choice.

---

## Bucket 4 — Final architecture

### 4.1 — `DocumentRenderer` orchestrator
- **File**: `src/Component/Document/Service/DocumentRenderer.php`
- **Anchor commit**: `2b43e93` (Plan 01) for introduction; HEAD for
  final shape (no changes after 01).
- **Shows**: a 1-method orchestrator that takes a
  `RenderDocumentRequest`, calls `HtmlRendererInterface::render(...)`,
  passes the result to `PdfEngineInterface::render(...)`, returns a
  `GeneratedDocument`.
- **Bucket**: final architecture.
- **Quote directly**: yes — entire class, ~20 lines.
- **Why valuable**: small, single-responsibility, framework-light.
  This is what "boundaries do their work" looks like.

### 4.2 — `DocumentResponseFactory::createDownloadResponse`
- **File**: `src/Component/Document/Service/DocumentResponseFactory.php`
- **Anchor commit**: `2b43e93` for introduction; `4501aeb` deletes
  `createInlineResponse`. Final shape at HEAD has only
  `createDownloadResponse`.
- **Bucket**: final architecture + speculative-API delete.
- **Quote directly**: yes — quote the final `createDownloadResponse`
  body; mention `createInlineResponse` was deleted.
- **Why valuable**: pulls `Response`-building responsibility out of
  caller services. Two of three callers use it; the lease-agreement
  controller doesn't (intentional debt #3).

### 4.3 — Final services.yaml shape (after 06a/b/c + 10a + 13)
- **File**: `config/services.yaml` at HEAD.
- **Anchor commit**: HEAD.
- **Shows**: ~96 lines, all PDF wiring central. Parameters
  `pdf.binary`, `pdf.enable_xvfb`, `gotenberg.base_url`, `pdf.engine`,
  `pdf.asset_base_path`. Aliases for `PdfEngineInterface` →
  `ConfigurablePdfEngine`.
- **Bucket**: final architecture + intentional debt #9.
- **Quote directly**: only the parameter declarations and the alias
  line. The full file is too long. Mention that it grew inline
  rather than being extracted to a per-component config.
- **Why valuable**: shows how DI gets wired at the end.

### 4.4 — nginx PDF asset route
- **File**: `infra/docker/nginx/nginx-fleetbase.conf`
- **Anchor commit**: `8b00246` (Plan 11) for introduction; HEAD for
  final shape.
- **Shows**: nginx `location /_pdf-assets/(.+\.(woff2|woff|ttf|svg|png|jpg))$`
  with `alias /app/src/Resources/$1`,
  `add_header Access-Control-Allow-Origin *`, and an extension
  whitelist that blocks PHP execution.
- **Bucket**: final architecture (asset serving) + asset/runtime fix.
- **Quote directly**: yes — the entire location block, ~10 lines.
- **Why valuable**: shows what "asset handling is infrastructure"
  looks like in nginx config.

---

## Bucket 5 — Intentional leftovers (ugliness preserved on purpose)

### 5.1 — DriverCertificate has no Payload DTO
- **File**: `src/Module/DriverAcademy/Service/Admin/DriverCertificateService.php`
- **Anchor commit**: `7ca2eca` (Plan 13).
- **Shows**: `templateVariables['object'] = new DriverCertificateObject($certificate)`
  passed straight into `RenderDocumentRequest`. No `*Payload` class
  in `Module/DriverAcademy/`.
- **Bucket**: intentional leftover (#2).
- **Quote directly**: yes — the one line that demonstrates the
  shortcut.
- **Why valuable**: visible asymmetry vs. lease agreement (which has
  `LeaseAgreementPayload`) and handover (`DeliveryHandoverPayload`).

### 5.2 — `LeaseAgreementPdfController` builds Response inline
- **File**: `src/Module/LeaseAgreement/Infrastructure/Http/Admin/Controller/LeaseAgreementPdfController.php`
- **Anchor commit**: `f16de0f` (Plan 04); preserved at HEAD.
- **Shows**: `new Response(...)` calls in the controller body
  instead of `$this->responseFactory->createDownloadResponse(...)`.
- **Bucket**: intentional leftover (#3).
- **Quote directly**: yes — the controller's `download` method body
  (~10 lines) showing the inline `Response` construction.
- **Why valuable**: the article needs a visible "we shipped it
  inconsistent" example to be honest.

### 5.3 — `DeliveryHandoverPdfService::generate(): string` returns raw bytes
- **File**: `src/Module/LeaseHandover/Service/Admin/DeliveryHandoverPdfService.php`
- **Anchor commit**: HEAD; preserved across 05 → 13.
- **Shows**: the method signature `generate(): string` and how the
  caller (`DeliveryHandoverEmailService::prepareAttachments`) wraps
  it in `EmailAttachmentByteString`.
- **Bucket**: intentional leftover (#6).
- **Quote directly**: yes — the signature and the calling line in
  the email service.
- **Why valuable**: a concrete "stable seam" that prevents collateral
  damage to the email flow.

### 5.4 — Helm chart unchanged
- **File**: `infra/charts/fleetbase-api/values.yaml`
- **Anchor commit**: HEAD; identical to baseline.
- **Shows**:
  ```yaml
  env:
    php:
      PDF_BINARY: /usr/bin/wkhtmltopdf
      PDF_ENABLE_XVFB: true
  ```
  with no `PDF_ENGINE`, no `GOTENBERG_BASE_URL`, no
  `PDF_ASSET_BASE_PATH`.
- **Bucket**: intentional leftover (#4).
- **Quote directly**: yes — the entire env block. Short.
- **Why valuable**: hard evidence of "we shipped the code change but
  not the ops change".

### 5.5 — PHP Dockerfile still installs `wkhtmltopdf xvfb`
- **File**: `infra/docker/php/Dockerfile`
- **Anchor commit**: HEAD; identical to baseline.
- **Shows**: `RUN apt-get install -y wkhtmltopdf xvfb`.
- **Bucket**: intentional leftover (#5).
- **Quote directly**: yes — one line.
- **Why valuable**: pairs with 5.4. The Helm + image story is the
  honest "we didn't actually move PDF rendering out of PHP" point.

---

## How to use this index

For an article draft of, say, ~3000 words:

- Pull **2 examples from Bucket 1** (1.4 + 1.5 are strongest — the
  template before/after pair),
- **1 example from Bucket 2** (2.1, the three contracts),
- **2 examples from Bucket 3** (3.1 + 3.2 — wrapper-stable-API and
  default-off dispatch),
- **1 example from Bucket 4** (4.1 — the orchestrator),
- **2 examples from Bucket 5** (5.1 + 5.4 — the no-Payload-DTO line
  and the unchanged Helm chart).

That's 8 quotable code blocks, each 5-20 lines. Plenty for an
article without becoming a code dump.
