# 02 — Storyline (the engineering narrative)

## The starting point — `App\Component\PdfGenerator`

A "PDF" component that knew about `Lease`, `LeaseQuote`,
`LeaseVehicle`, `DeliveryHandover`, `DriverCertificate`, the company
logo CDN, the wkhtmltopdf binary, and the X11 server it needs.

Specifically:

- One concrete `PdfGenerator::generate(...)` that wraps
  `mikehaertl\wkhtmlto\Pdf` with a hardcoded byte-string
  (`-s A4 -O Portrait --zoom 1.3`, `enable-local-file-access`,
  xvfb-run path, `--auto-servernum --server-args=...`).
- A `PdfTemplateInterface` whose three methods (`getConfig`,
  `getTwigFileName`, `getLayoutConfig`) conflated three concerns:
  variables, identity, geometry.
- "Object" view classes (`LeaseAgreementObject`,
  `DeliveryHandoverObject`, `DriverCertificateObject`) that walked
  the Doctrine entity graph synchronously at PDF-build time —
  `$quote->getLease()->getLeaseRequest()->getClientCompany()->...`
- Three callers, **three different shapes**: a god service
  (`LeaseService::getLeaseAgreementPdf`, building Response inline),
  a module wrapper (`DeliveryHandoverPdfService::getResponse`,
  also building Response inline, with a parallel
  `generate(): string` method called from
  `DeliveryHandoverEmailService::prepareAttachments`), and an
  in-place inject (`DriverCertificateService` taking `PdfGenerator`
  in its constructor).
- Templates with `<link href='https://fonts.googleapis.com/...'>`
  and `<img src='https://cdn.fleetbase.io/images/fleetbase-logo.png'>`
  in `lease-agreement.html.twig` — fetched at PDF-build time over the
  public internet.
- Templates with `url(file:///app/src/Resources/fonts/inter/inter.woff2)`
  in `base-delivery-handover.html.twig` — only works because the PHP
  container's WORKDIR is `/app` and wkhtmltopdf runs in the same
  container with `enable-local-file-access`.
- A PHP Dockerfile that installed `wkhtmltopdf xvfb` because that's
  the only place to put them.
- A Helm `values.yaml` with `PDF_BINARY: /usr/bin/wkhtmltopdf` and
  `PDF_ENABLE_XVFB: true` and nothing else — switching engines was
  not an option the chart supported.

## Why it was a problem

The component didn't have one bug; it had a **whole pile of
inseparable assumptions**. You couldn't add a second engine without
adding a `PdfEngineInterface`. You couldn't add a `PdfEngineInterface`
without something to dispatch on. You couldn't move the asset
references without an asset-base-path indirection, **and** an HTTP
route to serve them, **and** a default value that didn't break
existing wkhtmltopdf rendering. You couldn't delete the legacy
PdfGenerator until every caller was off it.

Most importantly: every caller was on it **in a different way**, so
each one needed its own migration.

## What pressure triggered change

Two pragmatic ones:

1. **Containers.** The team wanted PDF rendering to move out of the
   PHP image. wkhtmltopdf is a Qt browser engine with X11
   dependencies; it doesn't belong in a PHP-FPM container.
2. **Asset reliability.** Slow Google Fonts response time was visibly
   delaying user-facing PDF downloads. CDN flakiness was occasionally
   producing logo-less PDFs without anyone noticing.

The team did **not** rip the engine out. They kept wkhtmltopdf as
the default and made Gotenberg an opt-in environment variable. The
rip-out was a separate, non-shipped story.

## Why a big-bang rewrite was rejected

Three callers, three shapes; an email-attachment seam; a Helm chart
that didn't know about engines; templates baked into the wkhtmltopdf
filesystem assumption. A single PR rewriting all of this would have:

- broken the build mid-PR if any caller was missed,
- forced concurrent ops + code changes at deploy time,
- erased the ability to bisect any future regression to a single
  cause.

The team chose 13 atomic commits (later split to 16 for tighter
review) where the **build never breaks**, every commit has a clear
revert target, and the engine swap is isolated from the architectural
rewrite.

## The sequence of improvements

### Phase 1 — additive prep (commits 01 → 03)

Create `App\Component\Document`. Three contracts
(`DocumentRendererInterface`, `HtmlRendererInterface`,
`PdfEngineInterface`), five DTOs (`RenderDocumentRequest`,
`TemplateDefinition`, `PageLayout`, `RenderedHtml`,
`GeneratedDocument`), three exceptions, an orchestrator
(`DocumentRenderer`), a response factory.
**Zero callers wired**. Add `TwigHtmlRenderer` (commit 02). Add
`WkhtmlToPdfEngine` byte-identical to legacy (commit 03). After
commit 03, the new pipeline is fully wirable; **no caller asks for it**.

### Phase 2 — migrations (commits 04 + 05)

First live cut-over: lease agreement. Application use case
(`GenerateLeaseAgreementPdf`), Payload DTO, TemplateProvider, new
admin controller at `/admin/lease-agreement/{quoteId}/download`.
Tests land here, not with the contracts. **The legacy route stays
alive next to the new one** until commit 07. (Commit 04: `f16de0f`)

Second migration: delivery handover. The wrapper service
`DeliveryHandoverPdfService` is rewired internally — but its
`generate(): string`, `buildFileName(): string`, and `getResponse(): Response`
**public methods stay byte-identical** so the email seam at
`DeliveryHandoverEmailService::prepareAttachments` requires zero
edit. (Commit 05: `b1b629b`)

### Phase 3 — additive engine introduction (commits 06a / 06b / 06c)

Add `GotenbergClient` (multipart cURL POST). Add `RemotePdfEngine`
that delegates to the client. Pin the `PdfEngineInterface` alias
explicitly to `WkhtmlToPdfEngine` — without it, autowiring goes
ambiguous now that two implementers exist. (06a: `49f89a1`)

Wire `ConfigurablePdfEngine` with a `match($engine)` dispatch on
`PDF_ENGINE`. Default arm falls through to `WkhtmlToPdfEngine`.
**Output byte-identical to 06a unless someone explicitly sets
`PDF_ENGINE=gotenberg`**, which no committed config does. (06b: `e3b0203`)

Add the `api-gotenberg` dev container to `docker-compose.yml`.
Developers can now exercise the Gotenberg path locally; production
isn't asked to. (06c: `c4233c8`)

### Phase 4 — the consequence-bearing deletion (commit 07)

Delete 8 legacy files. This is **the** test of phases 1–3. If any
caller had been missed, the build breaks here. Five files
(`PdfGenerator`, `TwigRenderService`, `PdfTemplateInterface`,
`LayoutConfig`, `DriverCertificateTemplate`) are **deferred to commit
13** because the certificate flow still uses them — documented as
plan divergence #1. (Commit 07: `12f2cc2`)

### Phase 5 — audit pass (commits 08 + 09)

Add the dispatch tests for `ConfigurablePdfEngine`. (08: `946bbb8`)

Delete `TemplateRegistryInterface`, `TemplateRegistry`, and
`createInlineResponse`. These were introduced **speculatively** in
commit 01 — the architecture pass produced an abstraction in case
multiple modules ended up sharing Twig templates. None of the four
migrations needed it. **The architecture-pass produced what the
implementation-pass deletes — within the same branch, before
review.** (09: `4501aeb`)

### Phase 6 — runtime/asset hardening (commits 10a / 10b / 11)

Introduce `PDF_ASSET_BASE_PATH` env var + `pdf.asset_base_path`
parameter. Default value `file:///app/src/Resources` keeps
wkhtmltopdf rendering byte-identical-equivalent. Thread
`$pdfAssetBasePath` through `*TemplateProvider` constructors and the
template variables. **Zero Twig template changes.** Plumbing only.
Commit binaries for fonts and the logo. (10a: `b47f0d7`)

Replace every `https://fonts.googleapis.com/...`,
`https://cdn.fleetbase.io/...`, and `file:///app/...` reference in
the agreement and handover templates with `{{ assetBasePath }}/...`.
Driver-certificate template still has its external Caveat font link;
falls in commit 13. (10b: `3b99f4c`)

Add an nginx `location /_pdf-assets/` block with an extension
whitelist (woff2, woff, ttf, svg, png, jpg). Add commented two-line
"uncomment to flip to Gotenberg" hint in `.env.dist`.
**`infra/docker/php/Dockerfile` still installs `wkhtmltopdf xvfb`.
The Helm chart still has only `PDF_BINARY` + `PDF_ENABLE_XVFB`.**
The code change shipped; the ops change didn't. (11: `8b00246`)

### Phase 7 — documentation lag, then final cut-over (commits 12 + 13)

Add `docs/components/document.md` describing the new shared
component and `docs/components/pdf_generator.md` marking it as
legacy-superseded. **The docs land before the final migration**, on
purpose — that's the documentation lag. (12: `2b903f6`)

Final commit. Migrate `DriverCertificateService` to
`DocumentRenderer` + `DocumentResponseFactory` + new
`DriverCertificateTemplateProvider`. **No Payload DTO** — the legacy
`DriverCertificateObject` is passed straight into
`templateVariables['object']` (intentional debt #2). Migrate the
certificate template to `{{ assetBasePath }}/...`. Delete the 5
classes deferred from commit 07. After this commit,
`App\Component\PdfGenerator` retains only the `Object/*` view
classes and one helper. (13: `7ca2eca`)

## Where the hard parts really were

Not the engine swap. **The templates** and **the runtime
assumptions**. Replacing `https://fonts.googleapis.com/...` with
`{{ assetBasePath }}/...` and getting the default value right so
wkhtmltopdf rendering didn't change was harder than writing
`RemotePdfEngine`.

Also not the new code. **The deletion order**. Five legacy classes
needed to be deferred from commit 07 to commit 13 because the
certificate flow wasn't yet migrated. Getting that deletion list
wrong would have broken the build.

## What remained intentionally messy

- `App\Component\PdfGenerator\Object/*` view classes still walk the
  entity graph. Module-local `*PayloadBuilder` classes wrap them.
  The "no entity-graph traversal at render time" goal isn't
  achieved; it's contained.
- `DriverCertificateService` has no Payload DTO. The raw
  `DriverCertificateObject` is shoved into `templateVariables['object']`.
- `LeaseAgreementPdfController` builds `Response` inline instead of
  going through `DocumentResponseFactory`.
- `DeliveryHandoverPdfService::generate(): string` still returns raw
  bytes, so the email seam keeps working without an edit.
- `infra/docker/php/Dockerfile` still installs `wkhtmltopdf xvfb`.
- `infra/charts/fleetbase-api/values.yaml` has `PDF_BINARY` +
  `PDF_ENABLE_XVFB` and nothing else — no `PDF_ENGINE`, no
  `GOTENBERG_BASE_URL`, no `PDF_ASSET_BASE_PATH`.
- `config/services.yaml` is ~96 lines, all PDF wiring in the central
  file. The project's own architecture rules say module wiring lives
  in module-owned `services.yaml` files; this rule isn't applied
  here.

Each of these is a deliberate non-fix with a deliberate reason.
**The article must explain why each one was left.** That's where the
case-study earns its credibility.
