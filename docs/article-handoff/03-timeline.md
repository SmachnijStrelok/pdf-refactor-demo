# 03 — Timeline

The 16 plan-execution commits that the article should treat as the
case-study spine. Hashes are post-rewrite (current `main` HEAD-back).
Commit messages are quoted verbatim from the repo.

## Stage A — additive prep (3 commits)

### Commit 01 — `2b43e93` "Introduce shared Document rendering contracts and DTOs"
- **What changed**: 18-file `App\Component\Document` namespace.
  Three contracts, five DTOs, three exceptions, the orchestrator,
  `DocumentResponseFactory` (with both download- and
  inline-disposition variants — the inline one is deleted in
  commit 09), speculative `TemplateRegistry` (deleted in commit 09).
- **Why**: lay down the shape of the new pipeline before any caller
  changes. Reviewable in isolation as "what API are we proposing?".
- **Preserved**: legacy `App\Component\PdfGenerator` is the only
  active PDF render path. Zero callers wired.
- **Risk added**: speculative API surface (`TemplateRegistry`,
  `createInlineResponse`) that the implementation won't end up
  needing.
- **Risk removed**: none yet. This commit is pure preparation.
- **Still dirty after**: every smell in `docs/preserved-smells.md`.

### Commit 02 — `15fb977` "Add TwigHtmlRenderer behind HtmlRendererInterface"
- **What changed**: `Component\Document\Html\TwigHtmlRenderer`.
  Caches a `Twig\Environment` per `templateDirectory`. Refines
  `DocumentRenderException::fromTwigError(...)` from 1-arg to 2-arg
  to carry the template name.
- **Why**: the new pipeline can render HTML.
- **Preserved**: legacy `TwigRenderService` is still the only HTML
  renderer any caller uses.
- **Still dirty after**: every smell.

### Commit 03 — `ab6b058` "Add WkhtmlToPdfEngine behind PdfEngineInterface"
- **What changed**: `Component\Document\Pdf\WkhtmlToPdfEngine`.
  Same wkhtmltopdf invocation as legacy: `--zoom 1.3`,
  `enable-local-file-access`, `xvfbRunBinary='/usr/bin/xvfb-run'`,
  `--auto-servernum --server-args=-screen 0, 640x480x24`.
  `PageLayout::default()` returns A4/Portrait.
- **Why**: the new pipeline can produce PDFs **byte-identically** to
  legacy when invoked.
- **Preserved**: zero callers. `Phase 1 (additive prep)` is now
  complete: the new pipeline is fully wirable end-to-end. Nothing
  asks it for anything yet.
- **Still dirty after**: every smell.

## Stage B — first migration (2 commits)

### Commit 04 — `f16de0f` "Refactor LeaseAgreement PDF flow to DocumentRenderer"
- **What changed**: 7 new module classes (Application use case +
  Result + Payload DTO + PayloadBuilder + TemplateProvider + new
  admin controller) + 4 unit tests + composer dev-dep + 2 config
  edits. New route at `/admin/lease-agreement/{quoteId}/download`.
- **Why**: first live cut-over. Validate the pipeline against a
  real caller.
- **Preserved**: legacy `LeaseService::getLeaseAgreementPdf` and
  legacy `/admin/leases/{quoteId}/lease-agreement` route both
  **still alive**. Both routes coexist after this commit.
- **Risk added**: the new code path now exists in production.
- **Risk removed**: none yet — legacy still serves traffic.
- **Still dirty after**: handover and certificate flows untouched;
  templates untouched; runtime untouched.

### Commit 05 — `b1b629b` "Refactor DeliveryHandover PDF flow to DocumentRenderer"
- **What changed**: `DeliveryHandoverPdfService` rewired internally.
  Three new module-local classes: `DeliveryHandoverPayloadBuilder`,
  `DeliveryHandoverTemplateProvider`, `DeliveryHandoverFilenameBuilder`.
- **Why**: second migration. Validate the pipeline against a
  caller with an **email seam** that depends on a stable
  `generate(): string` signature.
- **Preserved**: every public method on `DeliveryHandoverPdfService`
  keeps its existing signature. `DeliveryHandoverEmailService::prepareAttachments`
  needs zero edit.
- **Risk added**: handover flow is now on the new pipeline.
- **Risk removed**: handover's `LeaseAgreementPdfBuilder` and
  `*HandoverTemplate` files are now unreachable; commit 07 deletes
  them.
- **Still dirty after**: certificate flow; templates; runtime;
  intentional debt #6 (raw bytes through `generate(): string`)
  established here on purpose.

## Stage C — engine introduction (3 commits)

### Commit 06a — `49f89a1` "Add Gotenberg HTTP client and remote PDF engine adapter"
- **What changed**: `GotenbergClient` (multipart cURL POST) and
  `RemotePdfEngine` (delegates to client). Both **dead on disk** —
  nothing routes through them.
- **Why**: get the second engine into the codebase as code, in
  isolation, before wiring it up.
- **Preserved**: explicit alias pinning
  `PdfEngineInterface -> WkhtmlToPdfEngine` to keep autowiring
  unambiguous now that two implementers exist.
- **Risk added**: dead code on disk.
- **Risk removed**: none yet.

### Commit 06b — `e3b0203` "Wire ConfigurablePdfEngine dual-mode dispatch"
- **What changed**: `ConfigurablePdfEngine` with a
  `match($engine)` dispatch on `PDF_ENGINE`. Default arm falls
  through to `WkhtmlToPdfEngine`. Alias flips from
  `WkhtmlToPdfEngine` (set in 06a) to `ConfigurablePdfEngine`.
- **Why**: connect the second engine to the rest of the system
  through a single, default-off switch.
- **Preserved**: output **byte-identical** to 06a unless someone
  explicitly sets `PDF_ENGINE=gotenberg`. The Gotenberg path is
  dead until that flip happens, and intentional debt #4 keeps the
  flip out of the committed config.
- **Risk added**: a dispatch surface that depends on env-var
  correctness.
- **Risk removed**: none in production. The new switch is
  plumbed, not flipped.

### Commit 06c — `c4233c8` "Add Gotenberg dev container"
- **What changed**: `api-gotenberg` (`gotenberg/gotenberg:8`) added
  to `infra/docker/docker-compose.yml`.
- **Why**: developers can exercise the Gotenberg path locally.
- **Preserved**: production unaffected. Helm chart and PHP image
  still pin wkhtmltopdf.
- **Still dirty after**: helm not migrated (intentional debt #4);
  PHP image still has wkhtmltopdf (intentional debt #5).

## Stage D — consequence-bearing deletion (1 commit)

### Commit 07 — `12f2cc2` "Remove dead legacy PDF services and template wrappers"
- **What changed**: 8 files deleted —
  `LeaseAgreementTemplate`, `FullDeliveryHandoverTemplate`,
  `PickupHandoverTemplate`, `ReturnHandoverTemplate`,
  `LeaseAgreementPdfBuilder`, `DeliveryHandoverPdfBuilder`,
  `LeaseService` (god-service shell — only had
  `getLeaseAgreementPdf` left), `LeaseAgreementController` (legacy
  quote-id route).
- **Why**: prove that commits 04 + 05 actually migrated everything.
  This commit's build either passes or it doesn't.
- **Preserved**: 5 files **deferred to commit 13** because the
  certificate flow still uses them (`PdfGenerator`,
  `TwigRenderService`, `PdfTemplateInterface`, `LayoutConfig`,
  `DriverCertificateTemplate`). Plan divergence #1.
- **Risk removed**: legacy lease-agreement route, god service,
  legacy template wrappers all gone.
- **Still dirty after**: 5 deferred legacy classes; templates;
  certificate flow; runtime.

## Stage E — audit (2 commits)

### Commit 08 — `946bbb8` "Add ConfigurablePdfEngine dispatch tests"
- **What changed**: `ConfigurablePdfEngineTest` covering all 3
  dispatch branches — `'wkhtmltopdf'`, `'gotenberg'`, and the
  fall-through default.
- **Why**: the audit pass spotted the dispatch was untested.
- **Preserved**: everything functional; this is test-only.

### Commit 09 — `4501aeb` "Remove dead TemplateRegistry and unused createInlineResponse"
- **What changed**: deletes
  `TemplateRegistryInterface`, `TemplateRegistry`, and
  `DocumentResponseFactory::createInlineResponse`.
- **Why**: speculative API. Architecture pass added these
  in commit 01 in case multiple modules shared templates. None
  of the four migrations needed it.
- **Preserved**: `TemplateNotFoundException` stays — the
  after-snapshot kept it too.
- **Risk removed**: speculative-API surface for future readers
  to wonder about.
- **Article angle**: "the architecture-pass produces what the
  implementation-pass deletes — within the same branch."

## Stage F — runtime/asset hardening (3 commits)

### Commit 10a — `b47f0d7` "Introduce PDF_ASSET_BASE_PATH indirection (no template changes)"
- **What changed**: `PDF_ASSET_BASE_PATH` env var,
  `pdf.asset_base_path` parameter (default
  `'file:///app/src/Resources'`), threaded through both
  `*TemplateProvider` constructors and into the template
  variables. Synthetic font + logo binaries committed under
  `src/Resources/{fonts,images}/`.
- **Why**: separate the **plumbing** (parameter / threading /
  binaries) from the **substitution** (Twig change). Atomicity
  split so the higher-risk template change can revert cheaply.
- **Preserved**: every Twig template still hard-codes its baseline
  asset references. The new `templateVariables` key is unused by
  Twig until commit 10b.
- **Risk added**: none observable; default value preserves byte-
  identical wkhtmltopdf rendering.

### Commit 10b — `3b99f4c` "Use {{ assetBasePath }} in agreement and handover templates"
- **What changed**: every external CDN URL and every
  `file:///app/...` literal in `lease-agreement.html.twig` and
  `base-delivery-handover.html.twig` replaced with
  `{{ assetBasePath }}/...`. **8 substitutions across 2 templates.**
- **Why**: the template substitution is the actual portability
  unlock. Same templates now render under wkhtmltopdf
  (default `file://` base) and under Gotenberg (HTTP base, after
  commit 11).
- **Preserved**: byte-identical wkhtmltopdf rendering when
  `PDF_ASSET_BASE_PATH` keeps its default.
- **Still dirty after**: certificate template still has external
  Caveat font; falls in commit 13.

### Commit 11 — `8b00246` "Add nginx PDF asset route and document the gotenberg flip"
- **What changed**: nginx `location /_pdf-assets/(.+\.(woff2|woff|ttf|svg|png|jpg))$`
  block aliasing to `/app/src/Resources/$1` with
  `Access-Control-Allow-Origin: *` and an extension whitelist that
  blocks PHP execution. Two commented lines in `.env.dist`
  showing the Gotenberg-mode env-var flip.
- **Why**: when an environment opts into Gotenberg, it needs
  somewhere to fetch fonts/images over HTTP from inside the
  cluster.
- **Preserved**: default rendering unchanged.
- **Risk removed**: none yet — Gotenberg still default-off.
- **Still dirty after**: PHP image still installs wkhtmltopdf
  (intentional debt #5); helm chart still doesn't expose
  `PDF_ENGINE` (intentional debt #4).

## Stage G — docs lag (1 commit)

### Commit 12 — `2b903f6` "Add Document component documentation, mark PdfGenerator as legacy"
- **What changed**: `docs/components/document.md` (new component
  description) and `docs/components/pdf_generator.md` (legacy
  notice listing the surviving Object/Helper classes).
- **Why**: documentation lag is real; teams write docs late. The
  article angle: docs don't have to lead — they have to land
  before the next reader hits the area.
- **Preserved**: code unaffected.
- **Still dirty after**: certificate flow not yet migrated; the
  pdf_generator.md doc will need a one-line update after commit
  13 deletes the remaining classes.

## Stage H — final cut-over (1 commit)

### Commit 13 — `7ca2eca` "Refactor DriverCertificate PDF flow to DocumentRenderer"
- **What changed**: `DriverCertificateService::downloadCertificate`
  rewired through `DocumentRenderer` + `DocumentResponseFactory` +
  new `DriverCertificateTemplateProvider`. Driver-certificate
  template's external Caveat font replaced with a
  `{{ assetBasePath }}/...` `@font-face` rule. **5 deferred legacy
  classes deleted** (`PdfGenerator`, `TwigRenderService`,
  `PdfTemplateInterface`, `LayoutConfig`,
  `DriverCertificateTemplate`).
- **Why**: close the loop. Three of three callers on the new
  pipeline. `Component\PdfGenerator` retains only `Object/*` and
  `Helper/`.
- **Preserved**: `downloadCertificate(DriverCertificate)` signature,
  route URL, all 7 intentional debt items.
- **Risk removed**: the legacy engine path no longer reachable.
- **Still dirty after**: 7 intentional debt items, all verified at
  HEAD.

## What the timeline does NOT include

- The case-study scaffolding (`4fb9759`, `88d2331`, `87ec559`).
  Mention only as "the plan was written before any code moved".
- The post-execution housekeeping (`6964e0b`). Not interesting to
  article readers.
