# Baseline notes — synthetic PDF refactor demo

This file is the scope contract for **Step 1.3** of the case-study
workflow. The synthetic project under
`~/projects/pdf-module-refactoring/synthetic-pdf-refactor-demo/`
represents the **BEFORE / dirty baseline** state, derived **only** from
the anonymized evidence pack at
`docs/pdf-refactor-anonymized/` in the source repository.

The private source pack at `docs/pdf-refactor/` was **not** consulted
for this step.

## Source-of-truth inputs

The reconstruction is built from the anonymized package only. Files
read for this step:

- `docs/pdf-refactor-anonymized/README.md`
- `docs/pdf-refactor-anonymized/glossary/domain-mapping.md`
- `docs/pdf-refactor-anonymized/glossary/anonymization-rules.md`
- `docs/pdf-refactor-anonymized/source-snapshots/before/README.md`
- `docs/pdf-refactor-anonymized/source-snapshots/before/callers-map.md`
- `docs/pdf-refactor-anonymized/source-snapshots/before/component/**`
- `docs/pdf-refactor-anonymized/source-snapshots/before/templates/**`
- `docs/pdf-refactor-anonymized/source-snapshots/before/config/**`
- `docs/pdf-refactor-anonymized/source-snapshots/before/docker/**`
- `docs/pdf-refactor-anonymized/history/step-by-step-refactor.md`
  (Step 0 only — to confirm the baseline shape; later steps are out of
  scope for the dirty baseline)
- `docs/pdf-refactor-anonymized/analysis/legacy-smells.md` (smell
  inventory used to decide what must remain visible in the synthetic
  baseline)

## Synthetic project shape

Built as a runnable Symfony 6.4 app with PHP 8.3, modeled on the same
project conventions described in the anonymized README (Symfony
framework-bundle + Twig + Doctrine ORM + Symfony Forms; thin
controllers; `App\Component\PdfGenerator` namespace verbatim). The
shape preserves:

- a single technical PDF subsystem under
  `App\Component\PdfGenerator`,
- domain-named "service" classes inside the technical component
  (`LeaseAgreementPdfBuilder`, `DeliveryHandoverPdfBuilder`),
- view-builder "Object" classes that walk the Doctrine entity graph at
  PDF-build time,
- a `PdfTemplateInterface` that conflates three concerns (Twig file,
  template variables, page geometry),
- three callers with three slightly different shapes (god service,
  module wrapper, direct injection),
- file:///app font URLs in the handover base template,
- external CDN logo + Google Fonts in the agreement template,
- a `services.yaml` that wires the PDF parameters and services
  inline in the central file,
- a `.env.dist` with `PDF_BINARY` / `PDF_ENABLE_XVFB`,
- a docker-compose with no PDF service container,
- a PHP Dockerfile that installs `wkhtmltopdf` and `xvfb`,
- an nginx config with no `/_pdf-assets` route.

## What flows are reconstructed

All three live BEFORE-state callers, exactly as documented in
`source-snapshots/before/callers-map.md`:

1. **Admin lease-agreement download.**
   `LeaseAgreementController::downloadLeaseAgreement` →
   `LeaseService::getLeaseAgreementPdf` (god service builds Response
   inline) → `LeaseAgreementPdfBuilder::buildLeaseAgreementPdf` →
   `new LeaseAgreementObject(quote, config)` →
   `new LeaseAgreementTemplate($obj)` → `PdfGenerator::generate(...)`.
2. **Admin delivery-handover download.**
   `DeliveryHandoverController::downloadPdf` →
   `DeliveryHandoverPdfService::getResponse` (module wrapper builds
   Response inline; same class also exposes `generate(): string` for
   the email seam) → `DeliveryHandoverPdfBuilder::generate{Full|...}`
   → `new DeliveryHandoverObject($handover)` → `new {Full|...}Template`
   → `PdfGenerator::generate(...)`.
3. **Admin driver-academy certificate download.**
   `DriverCertificateController::downloadCertificate` →
   `DriverCertificateService::downloadCertificate` (injects
   `PdfGenerator` directly, builds Response inline) →
   `new DriverCertificateObject($certificate)` →
   `new DriverCertificateTemplate($obj)` →
   `PdfGenerator::generate(...)`.

The email-attachment seam from caller 2 is reconstructed at the
`DeliveryHandoverEmailService::prepareAttachments(...)` shape (calls
`pdfService->generate(...)` and `pdfService->buildFileName(...)` and
wraps the bytes in an `EmailAttachmentByteString` value object).

## Smells preserved (mapped to legacy-smells.md)

- **#1 God component.** `App\Component\PdfGenerator` directly imports
  domain classes (`LeaseQuoteInterface`, `LeaseAgreementConfig`,
  `DeliveryHandover`).
- **#2 Tight wkhtmltopdf coupling.** `PdfGenerator::generate()` is the
  only path; same hard-coded `--zoom 1.3`, `enable-local-file-access`,
  `xvfbRunBinary='/usr/bin/xvfb-run'` byte-string.
- **#3 Entity-graph traversal at render time.** `LeaseAgreementObject`
  walks `quote->getLease()->getLeaseRequest()->getClientCompany()->...`
  in its constructor. `DeliveryHandoverObject` walks
  `handover->getLease()->getLeaseDetails()->...`. No Payload DTO
  boundary.
- **#4 `file://` filesystem assumption.**
  `base-delivery-handover.html.twig` hard-codes
  `file:///app/src/Resources/fonts/inter/inter.woff2` and
  `roboto-flex/...woff2`.
- **#5 External CDN dependencies.** `lease-agreement.html.twig` links
  `https://fonts.googleapis.com/css?family=Lato` and
  `https://cdn.fleetbase.io/images/fleetbase-logo.png`.
- **#6 Mixed responsibilities.** `LeaseService::getLeaseAgreementPdf`,
  `DeliveryHandoverPdfService::getResponse`, and
  `DriverCertificateService::downloadCertificate` all build Symfony
  `Response` themselves — application-layer code returning `Response`.
- **#7 Three callers, three shapes.** Same three asymmetric shapes
  preserved literally (god service / module wrapper / direct
  injection).
- **#8 `PdfTemplateInterface` conflates three concerns.** Same three
  methods (`getConfig`, `getTwigFileName`, `getLayoutConfig`) on the
  same interface.
- **#9 wkhtmltopdf installed in PHP image.** Dockerfile
  `apt-get install -y wkhtmltopdf xvfb`. docker-compose has no PDF
  service container.
- **#10 PDF wiring inline in central `services.yaml`.** Not extracted
  to a per-component config.
- **#11 Helm hard-codes wkhtmltopdf.** Replaced with a minimal
  single-environment helm-values excerpt that preserves the same
  shape (`PDF_BINARY: /usr/bin/wkhtmltopdf`, `PDF_ENABLE_XVFB: true`,
  no `PDF_ENGINE` / `GOTENBERG_BASE_URL`). Multi-environment shape
  is dropped per `glossary/do-not-publish-verbatim.md` item 2.

## What is intentionally omitted from the synthetic baseline

These exist in the anonymized BEFORE state but are not necessary for
the case study and would inflate the project past the article-worthy
minimum:

- **Pickup/Return-only handover flows.** The full handover flow is
  reconstructed as the representative; pickup-only and return-only
  templates are stubbed as empty `*.html.twig` and the
  `PickupHandoverTemplate` / `ReturnHandoverTemplate` PHP classes are
  reconstructed as identical-shape wrappers, since the smell is the
  asymmetry between the three caller shapes, not the three handover
  variants.
- **The full ~60 fields of `DeliveryHandoverObject`.** Reconstructed
  with the same representative ~30 fields the anonymized snapshot
  exposes; FIDELITY NOTE preserved at the top of the file.
- **The full ~600 lines of CSS** in `lease-agreement.html.twig` and
  `base-delivery-handover.html.twig`. Templates rebuilt with the
  external dependencies (Google Fonts link, CDN logo, file://
  font-face declarations) intact and a representative slice of
  layout. FIDELITY NOTE preserved.
- **Multi-paragraph customer-facing legal copy** in
  `LeaseAgreementObject::getDefaults()`. One synthetic sentence per
  clause. FIDELITY NOTE preserved.
- **The 1500-line `LeaseService` god service.** Only
  `getLeaseAgreementPdf` and the `findOrCreateLeaseAgreementConfig`
  helper are reconstructed; FIDELITY NOTE preserved that the
  surrounding surface is intentionally absent.
- **Multi-environment helm-values shape.** Replaced with a minimal
  single-env excerpt under `infra/charts/` per item 2 of
  `do-not-publish-verbatim.md`.
- **Real Doctrine entity hierarchy.** Entities exist as ORM-mapped
  classes (so the entity-graph-walk smell is reproducible) but the
  field set is reduced to what the templates and Object classes
  actually consume; not the production set.
- **Symfony Forms / FormType classes** for the agreement and handover
  download forms. Reconstructed as minimal DTO-shaped request objects
  rather than full Symfony forms — the FormType machinery is
  orthogonal to the PDF smell story.
- **`LeaseAgreementForm::createWithValues(...)` / `LeaseAgreementType`
  full surface.** A simplified `LeaseAgreementForm` value object with
  `createWithValues(...)` factory is reconstructed, since
  `LeaseAgreementObject::getDefaults()` consumes it.
- **Behat tests, Psalm config, php-cs-fixer config.** These would
  expand scope without deepening the case study. Documented as
  intentional simplifications.
- **The `mikehaertl/wkhtmlto` package itself.** It is a Composer
  dependency in the project, but actually rendering a real PDF
  requires the wkhtmltopdf binary on the dev machine. The synthetic
  baseline writes the wkhtmltopdf invocation byte-identically to the
  legacy code; whether the binary is present at runtime is a
  documented dev-environment concern and does not affect the static
  smell story.

## Scope check (article-worthy / not-too-toy)

For the synthetic project to support a future commit-by-commit
refactor article, the BEFORE state needs to surface every smell from
`legacy-smells.md` against runnable code. Verified by:

- Each smell has a corresponding artifact in
  `synthetic-pdf-refactor-demo/` (file or config) that can be quoted
  from in the eventual article without needing extra invention.
- The three caller shapes are concretely reachable controllers with
  routes, not just classes-on-disk.
- The wkhtmltopdf invocation byte-string and the Twig
  `FilesystemLoader` setup are reconstructed verbatim.
- The dirty wiring in `config/services.yaml` is preserved, not
  extracted.

If the project starts looking too clean (interfaces appearing where
the legacy had concrete classes; HTTP `Response` building moved out of
the service layer; Payload DTOs introduced before the refactor begins),
those are signals to stop and restore the dirt before continuing.

## Out of scope for Step 1.3

- The new `App\Component\Document` subsystem from `after/`. Not a
  single class is introduced.
- The `App\Module\LeaseAgreement` use-case-style module from `after/`.
- The Gotenberg client. Not introduced.
- The `assetBasePath` indirection in templates. Templates keep the
  raw `file:///app/...` and external-CDN references.
- The nginx `/_pdf-assets` route. Not introduced.
- The helm `PDF_ENGINE` / `GOTENBERG_BASE_URL` variables. Not
  introduced.

These will be added one-by-one in the future commit-by-commit refactor
story (Step 1.4 / case-study article), starting from this baseline.
