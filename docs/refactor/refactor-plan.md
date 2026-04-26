# Refactor plan — synthetic PDF module baseline → refactored final state

This is the main roadmap for **Step 1.5** of the case-study workflow.
It describes the future commit-by-commit work that will turn the
intentionally dirty synthetic baseline (created in Step 1.3) into the
synthetic refactored final state (described in
`docs/pdf-refactor-anonymized/source-snapshots/after/`).

**This file is a plan. No code changes are made by writing this file.**
Step 1.5 will execute the plan one commit at a time.

The plan reproduces, with synthetic naming, the 13-commit refactor
chronicled in
`docs/pdf-refactor-anonymized/history/commit-timeline.md`. The order is
the same. The migration decisions in
`docs/pdf-refactor-anonymized/analysis/migration-decisions.md` and the
intentional-debt items in
`docs/pdf-refactor-anonymized/analysis/intentional-debt.md` are baked
into the plan: the plan must produce the same survivors and the same
non-survivors.

---

## A. Baseline summary

What the synthetic project at
`~/projects/pdf-module-refactoring/synthetic-pdf-refactor-demo/`
looks like **right now** (verified against commit `4fb9759`):

### Code shape

- **Single technical PDF subsystem** under `src/Component/PdfGenerator/`
  (16 PHP files): `PdfGenerator.php` wraps the wkhtmltopdf binary,
  `TwigRenderService.php` builds its own `FilesystemLoader`,
  `Pdf/PdfTemplateInterface.php` mixes three concerns, four `Pdf/*Template`
  wrappers (`LeaseAgreementTemplate`, `FullDeliveryHandoverTemplate`,
  `PickupHandoverTemplate`, `ReturnHandoverTemplate`,
  `DriverCertificateTemplate`), three view-builder `Object/...` classes
  walking the Doctrine entity graph at PDF-build time, two
  domain-named "Builder" classes inside the technical component
  (`Service/LeaseAgreementPdfBuilder`, `Service/DeliveryHandoverPdfBuilder`),
  one regional-contacts helper.
- **Three asymmetric callers**, all of which build Symfony `Response`
  inline:
  1. `App\Service\Lease\LeaseService::getLeaseAgreementPdf(LeaseQuote)` —
     god service (FIDELITY-NOTE-flagged at ~1500 lines elided).
  2. `App\Module\LeaseHandover\Service\Admin\DeliveryHandoverPdfService::getResponse(...)`
     — module wrapper, also exposes `generate(): string` for the
     email-attachment seam consumed by `DeliveryHandoverEmailService::prepareAttachments`.
  3. `App\Module\DriverAcademy\Service\Admin\DriverCertificateService::downloadCertificate(...)`
     — module service injects `PdfGenerator` directly.
- **Three admin routes** wired to those three callers:
  `admin_lease_agreement_download`,
  `admin_delivery_handover_download`,
  `admin_driver_certificate_download`.
- **14 Doctrine entities** (Lease, LeaseQuote, LeaseRequest,
  LeaseVehicle, LeaseDetails, DriverProfile, ClientCompany, Country,
  PickupMethod, User, DeliveryHandover, DriverCertificate,
  AcademyLearningPath, LeaseAgreementConfig with the AdditionalBlock
  value object).

### Templates and assets

- Templates live at `src/Resources/pdf-template/` — the path is
  hard-coded inside `TwigRenderService::getTemplatePath()` as
  `kernelRootDir + '/src/Resources/pdf-template/'`.
- `lease-agreement.html.twig` references
  `https://fonts.googleapis.com/css?family=Lato` and
  `https://cdn.fleetbase.io/images/fleetbase-logo.png` directly (smell
  #5).
- `base-delivery-handover.html.twig` and the partials under
  `delivery-handover/` reference `file:///app/src/Resources/fonts/...`
  for Inter and Roboto Flex `.woff2` files (smell #4). No font/logo
  binaries are committed under `src/Resources/fonts/` or
  `src/Resources/images/` — those will be added by the future commit
  10 alongside the `assetBasePath` indirection.

### Config and runtime

- `config/services.yaml` declares `pdf.binary` and `pdf.enable_xvfb`
  parameters inline plus the `PdfGenerator` and `TwigRenderService`
  service entries (smell #10). The `App\:` resource glob
  auto-registers everything else.
- `.env` / `.env.dist` declare only `PDF_BINARY` and
  `PDF_ENABLE_XVFB`. No `PDF_ENGINE`, no `PDF_ASSET_BASE_PATH`, no
  `GOTENBERG_BASE_URL`.
- `infra/docker/docker-compose.yml` has `api-php`, `api-nginx`,
  `api-mysql`, `api-redis`, `api-mail` — **no PDF service container**
  (smell #9).
- `infra/docker/php/Dockerfile` runs
  `apt-get install -y wkhtmltopdf xvfb` on the PHP-FPM image
  (smell #9).
- `infra/docker/nginx/nginx-fleetbase.conf` has no `/_pdf-assets`
  route. Only PHP and a simple `try_files`.
- `infra/charts/fleetbase-api/values.yaml` is single-environment
  (per the do-not-publish-verbatim simplification) and declares
  `PDF_BINARY: /usr/bin/wkhtmltopdf`, `PDF_ENABLE_XVFB: true`. No
  `PDF_ENGINE`, `PDF_ASSET_BASE_PATH`, `GOTENBERG_BASE_URL`,
  Gotenberg sidecar (smell #11).

### Smells preserved (mapped to `synthetic-pdf-refactor-demo/docs/preserved-smells.md`)

All eleven from `analysis/legacy-smells.md`, with concrete
file+line evidence and grep-based verification commands. The plan must
remove or transform some of these, while leaving others in place as
intentional debt.

### Tests and tooling

- No tests of any kind in the baseline. The original anonymized story
  has tests landing in commit 4 (alongside the first migration) and
  one fixture-style test in commit 8. The future plan reproduces this
  arrival timing.
- No Behat scenarios. Behat scenarios in the original AFTER tree are
  catalogued as out-of-scope in `intentional-debt.md` item 8.
- No php-cs-fixer / Psalm / phpstan configuration. Out of scope per
  `synthetic-pdf-refactor-demo/docs/known-simplifications.md` item 9.

---

## B. Target summary

What the project **must look like** after Step 1.5 finishes — i.e.
after the future commit sequence has been executed. The shape is
defined by `source-snapshots/after/` in the anonymized pack and the
specific accounting in `analysis/intentional-debt.md`.

### New shared component

- `src/Component/Document/` exists with this structure (mirroring
  `source-snapshots/after/component/src/Component/Document/`):
  - `Contract/{DocumentRendererInterface, HtmlRendererInterface, PdfEngineInterface}.php`
  - `Dto/{RenderDocumentRequest, TemplateDefinition, PageLayout, RenderedHtml, GeneratedDocument}.php`
  - `Exception/{DocumentRenderException, PdfEngineException, TemplateNotFoundException}.php`
  - `Html/TwigHtmlRenderer.php` — caches a `Twig\Environment` per `templateDirectory`.
  - `Pdf/WkhtmlToPdfEngine.php` — byte-for-byte adapter over the legacy invocation.
  - `Pdf/RemotePdfEngine.php` + `Pdf/GotenbergClient.php` — multipart cURL POST to `{GOTENBERG_BASE_URL}/forms/chromium/convert/html`.
  - `Pdf/ConfigurablePdfEngine.php` — `match($engine)` between wkhtmltopdf and the remote engine, default falls through to wkhtmltopdf.
  - `Service/{DocumentRenderer, DocumentResponseFactory}.php`.

### Module-side glue

- `src/Module/LeaseAgreement/` exists as a new bounded module:
  - `Application/GenerateLeaseAgreementPdf/{GenerateLeaseAgreementPdf, GenerateLeaseAgreementPdfResult}.php` — admin/RMC use case (returns the `*Result` DTO with `content`/`fileName`).
  - `Document/Builder/LeaseAgreementPayloadBuilder.php` — wraps the legacy `LeaseAgreementObject` from the surviving `Component\PdfGenerator\Object\LeaseAgreement\` namespace.
  - `Document/Dto/LeaseAgreementPayload.php` — `toTemplateVariables(): array`.
  - `Document/Template/LeaseAgreementTemplateProvider.php` — `getTemplate()`, `getAssetBasePath()`, `getPageLayout()`.
  - `Infrastructure/Http/Admin/Controller/LeaseAgreementPdfController.php` — new per-agreement endpoint, builds `Response` inline (intentional debt #3).
- `src/Module/LeaseHandover/Service/Document/`:
  - `DeliveryHandoverPayloadBuilder.php`, `DeliveryHandoverTemplateProvider.php`, `DeliveryHandoverFilenameBuilder.php`.
  - `Service/Admin/DeliveryHandoverPdfService.php` is rewired internally; **the public method `generate(): string` keeps its raw-bytes return type** (intentional debt #6) so `DeliveryHandoverEmailService::prepareAttachments(...)` does not change.
- `src/Module/DriverAcademy/Document/Template/DriverCertificateTemplateProvider.php`.
- `src/Module/DriverAcademy/Service/Admin/DriverCertificateService.php` is rewired in place. **No `Payload` DTO** for this flow (intentional debt #2).

### Templates and assets (after commit 10 + 11)

- `lease-agreement.html.twig`, `base-delivery-handover.html.twig`, the
  delivery-handover partials, and `driver-certificate.html.twig`
  reference `{{ assetBasePath }}/fonts/...` and
  `{{ assetBasePath }}/images/fleetbase-logo.png`. **No external CDN
  references. No `file:///app/...` literals.**
- New binaries under `src/Resources/`:
  - `fonts/lato/lato-latin.woff2`, `fonts/inter/inter.woff2`,
    `fonts/roboto-flex/roboto-flex-{light,medium,bold}.woff2`,
    `fonts/caveat/caveat-latin.woff2`,
  - `images/fleetbase-logo.png`.
  (Synthetic placeholder binaries — the smell story is
  about the templates' references, not the byte content of the
  fonts/logo.)

### Config and runtime (after commits 6, 10, 11)

- `config/services.yaml`:
  - new parameters `gotenberg.base_url`, `pdf.engine`, `pdf.asset_base_path`,
  - new env defaults `env(GOTENBERG_BASE_URL): 'http://api-gotenberg:3000'`,
    `env(PDF_ENGINE): 'wkhtmltopdf'`,
    `env(PDF_ASSET_BASE_PATH): 'file:///app/src/Resources'`,
  - new service entries for `WkhtmlToPdfEngine`, `GotenbergClient`,
    `RemotePdfEngine`, `ConfigurablePdfEngine` plus the
    `PdfEngineInterface` alias to `ConfigurablePdfEngine`,
  - the legacy `PdfGenerator` and `TwigRenderService` entries are
    **gone** (deleted in commit 7).
- `.env.dist`:
  - new lines for `PDF_ENGINE`, `GOTENBERG_BASE_URL`, `PDF_ASSET_BASE_PATH`,
  - the two "uncomment to flip to Gotenberg mode" lines (commit 11)
    showing how to set `PDF_ENGINE=gotenberg` and
    `PDF_ASSET_BASE_PATH=http://api-nginx/_pdf-assets`.
- `infra/docker/docker-compose.yml`:
  - new `api-gotenberg` service on the `php` network.
- `infra/docker/nginx/nginx-fleetbase.conf`:
  - new `location ~ ^/_pdf-assets/(.+\.(woff2|woff|ttf|svg|png|jpg))$`
    block aliased to `/app/src/Resources/$1` with
    `Access-Control-Allow-Origin: *`.

### What stays intentionally dirty (matches `analysis/intentional-debt.md`)

These survivors must remain untouched at the end of the plan. They
are the case-study's "we deliberately did not finish" angle.

| # | Survivor | Reason |
|---|---|---|
| 1 | `Component\PdfGenerator\Object\*` (Lease/DeliveryHandover/DriverCertificate) and `Helper\FleetbaseRegionalContactsHelper` | Template docblocks reference these classes; PayloadBuilders wrap them; moving them is a separate refactor |
| 2 | DriverAcademy flow has **no `Payload` DTO** | "Three callers, three shapes" is preserved; certificate flow stays the simplest |
| 3 | The two surviving `LeaseAgreementPdfController::download` controllers (admin + public) build `Response` inline | Use case returns a `*Result` DTO; controller does the trivial wrap |
| 4 | `infra/charts/fleetbase-api/values.yaml` **untouched** (no `PDF_ENGINE`, `PDF_ASSET_BASE_PATH`, `GOTENBERG_BASE_URL`, no Gotenberg manifest) | Helm/CI changes are separate political surface |
| 5 | `infra/docker/php/Dockerfile` **untouched** (`wkhtmltopdf` and `xvfb` still installed) | Default engine is still wkhtmltopdf |
| 6 | `DeliveryHandoverPdfService::generate(): string` returns raw bytes | Email flow consumes the raw `string` and is not in scope |
| 7 | Twig templates carry stale `{# @var report \App\Component\PdfGenerator\Object\... #}` docblocks | Couples to debt #1; until #1 is fixed, the docblocks are accurate |
| 9 | `services.yaml` keeps growing with `Component\Document` wiring inline | "Module DI in module config" rule applies to modules, not shared components |
| 10 | `RemotePdfEngine` and `GotenbergClient` are not exercised in any environment | Default-off; CI integration test against `api-gotenberg` is its own concern |

### Tests added by the plan

Five unit tests, all under `tests/Unit/Component/Document/` and
`tests/Unit/Module/LeaseAgreement/`:
- `ConfigurablePdfEngineTest.php` — routes for wkhtmltopdf, gotenberg, unknown-engine fallback.
- `DocumentRendererTest.php` — HtmlRenderer→PdfEngine glue (mocks both).
- `DocumentResponseFactoryTest.php` — actual headers (Content-Type, Content-Disposition).
- `PageLayoutTest.php` — default values.
- `GenerateLeaseAgreementPdfTest.php` — the use case.

The plan does **not** add Behat scenarios. The synthetic baseline has
no Behat infrastructure; per the article-notes Behat angle and
intentional-debt #8, the Behat coverage is real-world story but not a
synthetic-baseline deliverable.

---

## C. Delta — what has to change between baseline and target

| Area | Baseline state | Target state | Where addressed |
|---|---|---|---|
| Shared rendering component | `Component\PdfGenerator` does it all | `Component\Document` is the new domain-free orchestrator | commits 1–3, 7 |
| HTML rendering | `TwigRenderService` (own FS loader) | `TwigHtmlRenderer` behind `HtmlRendererInterface` (cached env per dir) | commit 2, 7 |
| PDF engine | `PdfGenerator::generate()` (only path) | `PdfEngineInterface` with `WkhtmlToPdfEngine`, `RemotePdfEngine`, `ConfigurablePdfEngine` | commits 3, 6 |
| Engine selection | hard-coded wkhtmltopdf | `PDF_ENGINE` env var, default `wkhtmltopdf` | commit 6 |
| Template selection | `Pdf/*Template` wrappers conflating 3 concerns | per-flow `*TemplateProvider` returning `TemplateDefinition` + `PageLayout` | commits 4, 5, 13 |
| Lease agreement caller | `LeaseService::getLeaseAgreementPdf()` god service | `GenerateLeaseAgreementPdf` use case + `LeaseAgreementPdfController` | commit 4 |
| Handover caller | `DeliveryHandoverPdfService` legacy internals | `DeliveryHandoverPdfService` rewired internals; `generate(): string` kept | commit 5 |
| Certificate caller | direct `PdfGenerator` injection, in-place | `DriverCertificateService` rewired in place via `DocumentRenderer` | commit 13 |
| Asset references in templates | `https://fonts.googleapis.com/...`, `https://cdn.fleetbase.io/...`, `file:///app/src/Resources/...` | `{{ assetBasePath }}/fonts/...` and `{{ assetBasePath }}/images/...` | commit 10 |
| Asset binaries | none committed | `src/Resources/{fonts,images}/...` | commit 10 |
| nginx route | no `/_pdf-assets` | `location ~ ^/_pdf-assets/...` with extension whitelist | commit 11 |
| docker-compose | no PDF service container | `api-gotenberg` service on the `php` network | commit 6 |
| `.env.dist` | only `PDF_BINARY` / `PDF_ENABLE_XVFB` | + `PDF_ENGINE`, `PDF_ASSET_BASE_PATH`, `GOTENBERG_BASE_URL` and the "uncomment to flip" examples | commits 6, 10, 11 |
| `services.yaml` | only `pdf.binary` / `pdf.enable_xvfb` + legacy services | + new `pdf.engine`, `gotenberg.base_url`, `pdf.asset_base_path` and the new component services; legacy entries removed | commits 3, 6, 7, 10 |
| Tests | none | five unit tests | commits 4, 8 |
| Documentation | `synthetic-pdf-refactor-demo/docs/{baseline,known-simplifications,preserved-smells}.md` | + a synthetic equivalent of `.claude/docs/components/document.md` and a "legacy notice" version of `pdf_generator.md` (in this repo, in the synthetic project's own docs/) | commit 12 |
| `infra/charts/fleetbase-api/values.yaml` | `PDF_BINARY` + `PDF_ENABLE_XVFB` | **unchanged** — intentional debt #4 | n/a |
| `infra/docker/php/Dockerfile` | installs wkhtmltopdf + xvfb | **unchanged** — intentional debt #5 | n/a |
| `Component\PdfGenerator\Object\*` + `Helper\FleetbaseRegionalContactsHelper` | active | **unchanged** — intentional debt #1 | n/a |

---

## D. Refactor phases (themes)

The 13-commit migration breaks down into seven coarse phases. The
phases are not equal in size; they reflect the natural boundaries of
the original work.

The phase boundaries are chosen against the migration evidence, not
against a generic textbook order. Specifically:

- The "engine swap" is phase 5 — late — because of decision #3 in
  `migration-decisions.md` ("keep the old engine active until the
  templates are portable").
- The "asset/path migration" is phase 4 — between the migration of the
  three callers and the introduction of the second engine — because
  decision #5 ("localise the fonts and the logo") + decision #4
  (`assetBasePath` knob) was what unblocked the Gotenberg path.
- Cleanup (`Component\PdfGenerator\PdfGenerator`,
  `TwigRenderService`, the four `*Template` wrappers, `LayoutConfig`)
  is phase 3 — after the migrations but before assets — because that
  is what `commit-timeline.md` actually does (commit 7 lands between
  commit 6 Gotenberg and commit 10 assets). This is **not** a "tidy
  up before going live" — it is "delete the path that nothing
  references any more, before you grow new code on top".

### Phase 0 — Baseline confirmation (no commit)

**Goal.** Re-verify, before any code changes, that:
- `git log` on the synthetic project's `main` branch shows exactly
  one commit (`4fb9759`).
- `APP_ENV=prod APP_DEBUG=0 bin/console debug:router` lists exactly
  the three legacy admin routes from baseline summary.
- `APP_ENV=prod APP_DEBUG=0 bin/console debug:container 'App\Component\PdfGenerator\PdfGenerator'`
  resolves and shows the env-var arguments.
- The grep commands at the end of
  `synthetic-pdf-refactor-demo/docs/preserved-smells.md` all return
  the documented output.

This is not a commit; it is a precondition for Phase 1.

### Phase 1 — Establish the new shape in parallel (additive only)

**Goal.** Land the new `App\Component\Document` namespace as
contracts/DTOs/exceptions plus the `DocumentRenderer` orchestrator and
the `DocumentResponseFactory`. Add `TwigHtmlRenderer` and
`WkhtmlToPdfEngine` as the first concrete adapters. **Zero callers
touched.**

**Why a separate phase.** Per article-note A ("adapter-first for the
*old* engine"): writing the `WkhtmlToPdfEngine` first, byte-for-byte
identical to the legacy invocation, is the only way to prove that the
new pipeline produces the same PDF as the old one *before* flipping
any caller. Splitting this from Phase 2 lets reviewers assess the
target shape against the empty repo and lets reviewers of Phase 2
focus on the actual cut-over diff.

**Maps to commits 1–3.**

### Phase 2 — Migrate the live PDF callers, one flow per commit

**Goal.** Move each of the three live callers off the legacy
`PdfGenerator` and onto `DocumentRendererInterface`. Each flow gets
the shape that fits it — agreement gets a use case + Payload DTO,
handover keeps the wrapper service with rewired internals (and keeps
`generate(): string` for the email seam), certificate moves to a new
template provider but keeps the existing service signature.

**Why a separate phase.** Migration-decision #2: incremental, one
flow per commit, in an order chosen by leverage and risk. The
agreement migration is first (richest payload, surfaces the abstraction
shape); the handover migration is second (pins the wrapper API for
the email-attachment compatibility); the certificate migration is
*deferred to Phase 6* (last) because its template wrapper is
"different kind of dead code" per `migration-decisions.md` #2 —
moving it requires deleting `Pdf\DriverCertificateTemplate.php`,
which Phase 3 will already have removed by the time Phase 6 runs.

**Maps to commits 4 and 5.** Commit 13 (the certificate flow) is
deferred to Phase 6.

### Phase 3 — Add the second engine and dual-mode dispatch

**Goal.** Land `RemotePdfEngine`, `GotenbergClient`,
`ConfigurablePdfEngine` and the dispatch wiring. Add the
`api-gotenberg` container to `docker-compose.yml`. Add `PDF_ENGINE`
and `GOTENBERG_BASE_URL` to `.env.dist`. **Default stays
`wkhtmltopdf`.**

**Why a separate phase.** The migration-decision #1 reasoning ("don't
rewrite — adapt, then dispatch, then deprecate"): the second engine
must arrive only after the first engine is the only renderer (Phase
1) and after every live caller is on the new pipeline (Phase 2).
Otherwise switching to Gotenberg flips three different caller shapes
at once and the regression surface is opaque.

**Maps to commit 6.**

### Phase 4 — Delete the legacy renderer

**Goal.** Remove `App\Component\PdfGenerator\PdfGenerator`,
`TwigRenderService`, the two `Service/*PdfBuilder` classes, the four
`Pdf/*Template` wrappers, `Pdf/LayoutConfig`, and
`Pdf/PdfTemplateInterface`. **Keep** the `Object/*` view classes and
`Helper\FleetbaseRegionalContactsHelper` (intentional debt #1).

**Why a separate phase.** Migration-decision #2 third paragraph: the
deletion happens *after* every live caller is migrated, *before*
asset hardening, and *before* the academy migration. The deletion is
the consequence-bearing commit — anything that was still on the old
path would have broken at this commit. By Phase 4 nothing is on the
old path because Phase 2 + Phase 3 already routed all the live flows.

**Maps to commit 7.**

### Phase 5 — Audit-driven hardening

**Goal.** Tighten the dispatch engine — the constructor accepts
`PdfEngineInterface` instances instead of concrete classes;
`services.yaml` wires the concretes by name; FQCN imports are
cleaned up. Remove the speculative `TemplateRegistry` /
`TemplateRegistryInterface` (introduced in commit 1, never wired) and
the unused `DocumentResponseFactory::createInlineResponse()`.

**Why a separate phase.** This phase is the architectural-pass
correction — article-insight #5: "the architecture pass produces
speculative API; the implementation pass deletes it". Holding it
for Phase 5 means the deletion lands after a real consumer set has
been seen.

**Maps to commits 8 and 9.**

### Phase 6 — Make the templates portable (asset migration)

**Goal.** Localise the body and script fonts and the brand logo into
`src/Resources/{fonts,images}/`. Replace every external CDN link and
every `file:///app/...` reference in the templates with
`{{ assetBasePath }}/...`. Add the `PDF_ASSET_BASE_PATH` env var,
the `pdf.asset_base_path` Symfony parameter, and inject `assetBasePath`
into both `*TemplateProvider` constructors and through to the
`templateVariables` array in every `RenderDocumentRequest`. Add the
nginx `/_pdf-assets/` route. Migrate the certificate flow last
(commit 13).

**Why a separate phase.** Article-insight #1 — "the engine swap is
not the hard part — the templates are". The `assetBasePath`
indirection is what makes the same template render correctly under
both wkhtmltopdf (`file://` default) and Gotenberg (HTTP via
nginx). The nginx route is what completes the runtime story for the
remote engine. The certificate migration is here because moving it
earlier would have meant either keeping
`Pdf\DriverCertificateTemplate.php` past the Phase 4 deletion or
splitting Phase 4 into two commits.

**Maps to commits 10, 11, and 13.** Commit 13 is the certificate
migration — small, late, and ride-along with the asset story
because the certificate template gains `{{ assetBasePath }}` at the
same time.

### Phase 7 — Documentation

**Goal.** Document the new component (`Component\Document`), mark the
legacy `Component\PdfGenerator` as superseded with a list of
surviving Object/Helper classes, update any component-table doc.

**Why a separate phase.** Documentation lag is article-worthy
(article-insight #6 "we deleted nothing visible to users", and
intentional-debt comment that "documentation lag" is honest). Putting
docs last in the sequence makes the lag visible in the commit history.

**Maps to commit 12.**

### Phase summary table

| Phase | Commits | Type | Article angle |
|---|---|---|---|
| 0 | (none) | precondition | n/a |
| 1 | 1, 2, 3 | additive only | adapter-first for the old engine |
| 2 | 4, 5 | migration | three callers, three shapes |
| 3 | 6a, 6b, 6c | additive (engine + dual-mode + dev container) | dual-mode default-off feature switches |
| 4 | 7 | deletion | "the consequence-bearing commit" |
| 5 | 8, 9 | hardening + speculative-API removal | architecture pass produces what implementation deletes |
| 6 | 10a, 10b, 11, 13 | asset/runtime migration | "the engine swap is not the hard part" |
| 7 | 12 | docs only | documentation lag |

This is not a textbook order. It reflects the original chronicle
with two **deliberate atomicity splits** documented in § F:

- the chronicle's commit 6 splits into 6a/6b/6c (HTTP client → dispatch → dev container),
- the chronicle's commit 10 splits into 10a/10b (plumbing → template substitution).

The 13 chronicle commits become **16 executable commits** in the
synthetic plan. The phase shape, the migration story, and the
intentional-debt survivors are unchanged.

---

## D. Commit-by-commit breakdown

16 future commits (the chronicle's 13 with two deliberate splits — see § F). Each section below has the same shape:

- **Title** — short imperative.
- **Type** — additive / migration / switch / cleanup / hardening / docs.
- **Goal** — one sentence.
- **Touches** — concrete files/dirs.
- **What changes / What must NOT change** — hard rules.
- **Why now** — the ordering reasoning.
- **Compatibility / risk** — what could break and how rollback works.
- **Verification** — see also `commit-sequence.md` for the
  operational checklist; `compatibility-checklist.md` for the
  invariants that hold across the whole sequence.
- **Resulting state** — what the project looks like after this commit.

The atomicity rule applied throughout: **one engineering idea per
commit; working code after every commit**. If a future executor
finds that a commit naturally splits into two, that is allowed; if
two commits naturally merge, that is forbidden — the original
chronicle's atomicity is part of the article value.

### Commit 01 — Introduce shared Document rendering contracts and DTOs

- **Type**: additive, contract-only.
- **Goal**: establish the target shape (three contracts, ports & adapters, DTOs, exceptions, the `DocumentRenderer` orchestrator, `DocumentResponseFactory`) without coupling it to anything.
- **Touches**: `src/Component/Document/{Contract,Dto,Exception,Service,Template}/` — 15 new files, 0 deletions.
  - `Contract/{DocumentRendererInterface, HtmlRendererInterface, PdfEngineInterface}.php`
  - `Dto/{RenderDocumentRequest, TemplateDefinition, PageLayout, RenderedHtml, GeneratedDocument}.php`
  - `Exception/{DocumentRenderException, PdfEngineException, TemplateNotFoundException}.php`
  - `Service/{DocumentRenderer, DocumentResponseFactory}.php`
  - `Template/{TemplateRegistry, TemplateRegistryInterface}.php` — speculative; will be deleted in commit 9. **Land as written; do not pre-empt the deletion.**
- **What must NOT change**: anything existing. Zero references to `App\Component\Document` from any pre-refactor file. `services.yaml` autowiring picks the new classes up but **no existing service is rewired**.
- **Why now**: phase 1 — adapter-first plan needs the target shape on disk before anyone can implement against it.
- **Compatibility / risk**: trivially preserved. `git revert` of this commit alone is a no-op behavior change.
- **Verification**:
  - `bin/console debug:router` still lists exactly the three legacy admin routes.
  - `bin/console debug:container 'App\Component\Document\Service\DocumentRenderer'` resolves with `HtmlRendererInterface` and `PdfEngineInterface` shown as missing/unwired (autowiring fails when no concrete is registered yet — this is expected and confirmed by Phase 2 after commits 2+3 land).
- **Resulting state**: project boots; old PDF flows still go through legacy `PdfGenerator`. New component is dead code on disk.

### Commit 02 — Add `TwigHtmlRenderer` behind `HtmlRendererInterface`

- **Type**: additive.
- **Goal**: implement `HtmlRendererInterface` mirroring `TwigRenderService::renderTemplate` semantics, with a per-`templateDirectory` `Twig\Environment` cache.
- **Touches**: `src/Component/Document/Html/TwigHtmlRenderer.php` (1 new file).
- **What must NOT change**: legacy `App\Component\PdfGenerator\TwigRenderService` stays in place and active.
- **Why now**: needed before commit 3 can be wired end-to-end. Splitting from commit 3 makes the diff small and reviewable.
- **Compatibility / risk**: zero call-site changes; `TwigHtmlRenderer` is dead code until commit 4.
- **Verification**:
  - `bin/console debug:container 'App\Component\Document\Html\TwigHtmlRenderer'` resolves.
  - Legacy `bin/console debug:container 'App\Component\PdfGenerator\TwigRenderService'` still resolves.
- **Resulting state**: two parallel HTML renderers exist; only the legacy one is used.

### Commit 03 — Add `WkhtmlToPdfEngine` behind `PdfEngineInterface`

- **Type**: additive.
- **Goal**: an adapter that wraps `mikehaertl\wkhtmlto\Pdf` with the **byte-for-byte identical** invocation as legacy `PdfGenerator::generate` (binary path, `--zoom 1.3`, `enable-local-file-access`, xvfb options) so the new pipeline produces the same PDF as the old when wired end-to-end.
- **Touches**:
  - `src/Component/Document/Pdf/WkhtmlToPdfEngine.php` (new).
  - `config/services.yaml` (3-line addition wiring `WkhtmlToPdfEngine` from existing `pdf.binary` + `pdf.enable_xvfb` parameters).
- **What must NOT change**: legacy `PdfGenerator` keeps the same `generate()` byte-string. The legacy file is still the only thing controllers/services call.
- **Why now**: the new pipeline is wirable end-to-end after this commit. Commit 4 needs it.
- **Compatibility / risk**: zero call-site changes. Even if the byte-string in `WkhtmlToPdfEngine` were to drift, no caller sees it yet.
- **Verification**:
  - `bin/console debug:container 'App\Component\Document\Pdf\WkhtmlToPdfEngine'` resolves with `$binary='%pdf.binary%'`, `$enableXvfb='%pdf.enable_xvfb%'`.
  - Diff `WkhtmlToPdfEngine::generate` against `PdfGenerator::generate` — the wkhtmltopdf option array must be byte-identical (verified by manual review and an explicit grep for `--zoom 1.3` / `enable-local-file-access` / `xvfbRunBinary='/usr/bin/xvfb-run'` in both files).
- **Resulting state**: two engines exist; only the legacy one is wired into a caller.

### Commit 04 — Refactor LeaseAgreement PDF flow to `DocumentRenderer`

- **Type**: migration (first live cut-over) + module-local additions + tests.
- **Goal**: replace the god-service path (`LeaseService::getLeaseAgreementPdf` → `LeaseAgreementPdfBuilder`) with a new module use case (`GenerateLeaseAgreementPdf`) that builds a `RenderDocumentRequest` and calls `DocumentRendererInterface::render(...)`. Add a new admin controller at the module boundary. Add the first four unit tests.
- **Touches**:
  - `src/Module/LeaseAgreement/Application/GenerateLeaseAgreementPdf/{GenerateLeaseAgreementPdf, GenerateLeaseAgreementPdfResult}.php` (new).
  - `src/Module/LeaseAgreement/Document/Builder/LeaseAgreementPayloadBuilder.php` (new — wraps the legacy `LeaseAgreementObject`).
  - `src/Module/LeaseAgreement/Document/Dto/LeaseAgreementPayload.php` (new).
  - `src/Module/LeaseAgreement/Document/Template/LeaseAgreementTemplateProvider.php` (new).
  - `src/Module/LeaseAgreement/Infrastructure/Http/Admin/Controller/LeaseAgreementPdfController.php` (new — per-agreement endpoint, builds Response inline; intentional debt #3).
  - `tests/Unit/Component/Document/{DocumentRendererTest, DocumentResponseFactoryTest, PageLayoutTest}.php` (new).
  - `tests/Unit/Module/LeaseAgreement/GenerateLeaseAgreementPdfTest.php` (new).
- **What must NOT change**:
  - The legacy `LeaseService::getLeaseAgreementPdf(LeaseQuote)` method **stays** for now. The legacy admin route `admin_lease_agreement_download` keeps working through the legacy stack.
  - Legacy `Component\PdfGenerator\Service\LeaseAgreementPdfBuilder.php` and `Pdf\LeaseAgreementTemplate.php` stay (they are deleted in commit 7).
  - The legacy `LeaseAgreementController` keeps working until commit 7's wider deletion. Both routes coexist.
- **Why now**: phase 2 first migration. The agreement flow is the richest payload and forces the `Payload` + `TemplateProvider` abstraction shape to be real. Tests land here, not at commit 1, per migration-decision #10.
- **Compatibility / risk**: the new endpoint is at a new URL (per-agreement, agreement-id in URL) — no clash with the legacy quote-id route. The legacy flow is still the production path.
- **Verification**:
  - `bin/console debug:router` lists both the legacy `admin_lease_agreement_download` and the new module route.
  - Manual or scripted: instantiate `GenerateLeaseAgreementPdf` against a fixture LeaseAgreementId, confirm the result content is non-empty and starts with `%PDF-` (requires wkhtmltopdf binary; if absent, mock the engine).
  - `phpunit tests/Unit/Component/Document/` — four tests pass.
  - `phpunit tests/Unit/Module/LeaseAgreement/` — one test passes.
- **Resulting state**: the new endpoint serves agreement PDFs through `DocumentRenderer`. The legacy endpoint still serves them through `PdfGenerator`. Both paths are live.

### Commit 05 — Refactor DeliveryHandover PDF flow to `DocumentRenderer`

- **Type**: migration.
- **Goal**: rewire `DeliveryHandoverPdfService` internals to use `DocumentRendererInterface`. **Keep `generate(): string`** so `DeliveryHandoverEmailService::prepareAttachments(...)` does not change. Introduce `DeliveryHandoverPayloadBuilder`, `DeliveryHandoverTemplateProvider` (per-`HandoverType` template selection, custom 2cm/3cm margins), and `DeliveryHandoverFilenameBuilder`.
- **Touches**:
  - `src/Module/LeaseHandover/Service/Document/{DeliveryHandoverPayloadBuilder, DeliveryHandoverTemplateProvider, DeliveryHandoverFilenameBuilder}.php` (new).
  - `src/Module/LeaseHandover/Dto/Document/DeliveryHandoverPayload.php` (new).
  - `src/Module/LeaseHandover/Service/Admin/DeliveryHandoverPdfService.php` (rewired: `getResponse()` now uses `DocumentResponseFactory::createDownloadResponse(...)`; `generate()` returns `string` derived from `GeneratedDocument::content`).
- **What must NOT change**:
  - Public method signatures on `DeliveryHandoverPdfService`: `getResponse(...)`, `generate(...): string`, `buildFileName(...): string` — all preserved.
  - `DeliveryHandoverEmailService::prepareAttachments(...)` — not touched. The email flow's tests (when they exist) stay green.
  - The legacy `Component\PdfGenerator\Service\DeliveryHandoverPdfBuilder.php` and the three `Pdf/*HandoverTemplate.php` wrappers stay until commit 7.
- **Why now**: second migration, before the engine swap and before deletion. Pinning the wrapper API now means commit 7's deletion does not introduce wrapper churn.
- **Compatibility / risk**: the route URL is unchanged. The internal flow swaps without external observable changes. Risk: `DocumentResponseFactory::createDownloadResponse` must produce headers byte-identical to the inline `new Response(...)` in legacy code (Content-Type, Content-Disposition with the same filename). Verified by manual diff.
- **Verification**:
  - `bin/console debug:router` shows `admin_delivery_handover_download` unchanged.
  - `bin/console debug:container 'App\Module\LeaseHandover\Service\Admin\DeliveryHandoverPdfService'` shows new dependencies (PayloadBuilder, TemplateProvider, FilenameBuilder, DocumentRenderer, DocumentResponseFactory) and the old `DeliveryHandoverPdfBuilder` removed from the constructor.
  - The email seam grep — `grep -nE 'pdfService->generate|pdfService->buildFileName' src/Module/LeaseHandover/Service/Admin/DeliveryHandoverEmailService.php` — must still find both calls unchanged.
- **Resulting state**: handover flow goes through `DocumentRenderer`. Email seam is unchanged. Two of three live callers are off the legacy `PdfGenerator`. The certificate caller is still on it.

### Commit 06a — Add Gotenberg HTTP client and remote PDF engine adapter

- **Type**: additive.
- **Goal**: introduce `GotenbergClient` (multipart cURL POST helper) and `RemotePdfEngine` (delegates to `GotenbergClient`). Both classes exist as code on disk; **no caller routes through them yet**. Pin `PdfEngineInterface` to the legacy `WkhtmlToPdfEngine` with an explicit alias to avoid Symfony autowiring ambiguity now that two implementers exist.
- **Touches**:
  - `src/Component/Document/Pdf/GotenbergClient.php` (new — wraps cURL, takes `$gotenbergBaseUrl` constructor arg).
  - `src/Component/Document/Pdf/RemotePdfEngine.php` (new — implements `PdfEngineInterface`, delegates to `GotenbergClient`).
  - `config/services.yaml` (+`gotenberg.base_url` parameter with default `'http://api-gotenberg:3000'`; service entry for `GotenbergClient` with `$gotenbergBaseUrl: '%gotenberg.base_url%'`; explicit alias `App\Component\Document\Contract\PdfEngineInterface: '@App\Component\Document\Pdf\WkhtmlToPdfEngine'` to keep the existing autowiring behaviour).
  - `.env.dist` (+`GOTENBERG_BASE_URL=http://api-gotenberg:3000`).
  - `.env` (mirrors).
- **What must NOT change**:
  - Default behaviour. `PdfEngineInterface` still resolves to `WkhtmlToPdfEngine`.
  - Templates, callers, routes — none.
  - `docker-compose.yml` — no Gotenberg container yet (commit 06c).
- **Why now**: split out from the original commit 6 into the smallest reviewable additive — adapter-first, dispatch-second, container-third. Mirrors the commit-2 + commit-3 split in phase 1.
- **Compatibility / risk**: zero behaviour change. The explicit alias is the only behavioural shift and it preserves what autowiring did implicitly before this commit.
- **Verification**:
  - `bin/console debug:container 'App\Component\Document\Pdf\GotenbergClient'` resolves with `$gotenbergBaseUrl='%gotenberg.base_url%'`.
  - `bin/console debug:container 'App\Component\Document\Pdf\RemotePdfEngine'` resolves.
  - `bin/console debug:container 'App\Component\Document\Contract\PdfEngineInterface'` resolves to `WkhtmlToPdfEngine` (still the same as after commit 03; just explicitly aliased now).
- **Resulting state**: two `PdfEngineInterface` implementers exist; explicit alias keeps the legacy one active; the agreement and handover flows from commits 4 + 5 still render through `WkhtmlToPdfEngine`.

### Commit 06b — Wire `ConfigurablePdfEngine` dual-mode dispatch

- **Type**: additive switch (with default off).
- **Goal**: introduce `ConfigurablePdfEngine` which `match($engine)`-dispatches between `WkhtmlToPdfEngine` and `RemotePdfEngine`. Replace the `PdfEngineInterface` alias to point at it. Add the `pdf.engine` parameter and `PDF_ENGINE` env default `'wkhtmltopdf'`.
- **Touches**:
  - `src/Component/Document/Pdf/ConfigurablePdfEngine.php` (new — constructor: `string $engine`, two `PdfEngineInterface`).
  - `config/services.yaml` (+`pdf.engine` parameter `'%env(PDF_ENGINE)%'`; service entry for `ConfigurablePdfEngine` with `$engine: '%pdf.engine%'`, `$wkhtmlToPdfEngine: '@App\Component\Document\Pdf\WkhtmlToPdfEngine'`, `$remotePdfEngine: '@App\Component\Document\Pdf\RemotePdfEngine'`; **change** the `PdfEngineInterface` alias to `'@App\Component\Document\Pdf\ConfigurablePdfEngine'`; +`env(PDF_ENGINE): 'wkhtmltopdf'`).
  - `.env.dist` (+`PDF_ENGINE=wkhtmltopdf`).
  - `.env` (mirrors).
- **What must NOT change**:
  - Default rendering. With `PDF_ENGINE=wkhtmltopdf` (the default), `ConfigurablePdfEngine::generate(...)` falls through `match`'s `default` arm and dispatches to `WkhtmlToPdfEngine` — byte-identical to commit 06a.
  - Templates, callers, routes — none.
- **Why now**: split out from the original commit 6. The dispatch logic is the actual switch; isolating it makes the diff easy to review against `ConfigurablePdfEngineTest` (which lands in commit 08).
- **Compatibility / risk**: rollback = `unset PDF_ENGINE` (or `PDF_ENGINE=wkhtmltopdf`). The `match` default arm is the safety net.
- **Verification**:
  - `bin/console debug:container 'App\Component\Document\Pdf\ConfigurablePdfEngine'` shows `$engine='%pdf.engine%'`, the two engine slots wired by name.
  - `bin/console debug:container 'App\Component\Document\Contract\PdfEngineInterface'` now resolves to `ConfigurablePdfEngine`.
- **Resulting state**: dispatch is live but inert; default stays wkhtmltopdf; the 3rd caller (certificate) is still on the legacy `PdfGenerator`.

### Commit 06c — Add Gotenberg dev container

- **Type**: runtime / dev-environment additive.
- **Goal**: add the `api-gotenberg` service to `infra/docker/docker-compose.yml` so developers can exercise `RemotePdfEngine` end-to-end against a local Gotenberg instance. No code change.
- **Touches**:
  - `infra/docker/docker-compose.yml` (+`api-gotenberg` service: `image: gotenberg/gotenberg:8`, on the `php` network, exposes `3000:3000` via `${DOCKER_GOTENBERG_PORT:-3000}`).
- **What must NOT change**:
  - Code, `.env*`, `services.yaml` — none.
  - `infra/docker/php/Dockerfile` — still installs wkhtmltopdf (intentional debt #5).
  - `infra/charts/fleetbase-api/values.yaml` — untouched (intentional debt #4).
- **Why now**: split out from the original commit 6. The container exists only to support manual / future-test verification of the Gotenberg path. Keeping it as a separate commit means the code-change diffs (06a + 06b) are 100% reviewable without `docker-compose.yml` noise.
- **Compatibility / risk**: zero behaviour change; the container is unused unless someone flips `PDF_ENGINE=gotenberg`. Bringing the container up adds startup time to `docker compose up` for everyone.
- **Verification**:
  - `grep -nE 'api-gotenberg' infra/docker/docker-compose.yml` → 2 matches (`api-gotenberg:` service key + `container_name: api-gotenberg`).
  - `docker compose -f infra/docker/docker-compose.yml config` lists `api-gotenberg`.
- **Resulting state**: dev compose has Gotenberg; nothing exercises it unless explicitly opted into. Phase 3 is closed.

### Commit 07 — Remove dead legacy PDF services and template wrappers

- **Type**: cleanup / deletion.
- **Goal**: delete the legacy classes that the agreement and handover flows no longer reference. **Keep `PdfGenerator`, `TwigRenderService`, `PdfTemplateInterface`, `LayoutConfig`, and `DriverCertificateTemplate.php` alive** because the certificate flow (commit 13) still depends on all five. See § F. Sequence audit, item "Commit-7 deletion-list divergence", for why.
- **Touches** — delete:
  - `src/Component/PdfGenerator/Pdf/LeaseAgreementTemplate.php`
  - `src/Component/PdfGenerator/Pdf/FullDeliveryHandoverTemplate.php`
  - `src/Component/PdfGenerator/Pdf/PickupHandoverTemplate.php`
  - `src/Component/PdfGenerator/Pdf/ReturnHandoverTemplate.php`
  - `src/Component/PdfGenerator/Service/LeaseAgreementPdfBuilder.php`
  - `src/Component/PdfGenerator/Service/DeliveryHandoverPdfBuilder.php`
  - `src/Service/Lease/LeaseService.php` (the synthetic baseline only has `getLeaseAgreementPdf` + `findOrCreateLeaseAgreementConfig` — both go away because the agreement flow is now in the new module use case).
  - `src/Controller/Admin/LeaseAgreementController.php` (legacy controller; the new per-agreement controller lives under `Module\LeaseAgreement\Infrastructure\Http\Admin\Controller\LeaseAgreementPdfController`).
- **What must NOT change** — these stay until commit 13:
  - `src/Component/PdfGenerator/PdfGenerator.php` — `DriverCertificateService` still injects it.
  - `src/Component/PdfGenerator/TwigRenderService.php` — `PdfGenerator::generate(...)` still uses it.
  - `src/Component/PdfGenerator/Pdf/PdfTemplateInterface.php` — `DriverCertificateTemplate` implements it.
  - `src/Component/PdfGenerator/Pdf/LayoutConfig.php` — returned by `PdfTemplateInterface::getLayoutConfig()`.
  - `src/Component/PdfGenerator/Pdf/DriverCertificateTemplate.php` — still in active use.
  - `src/Component/PdfGenerator/Object/{LeaseAgreement,DeliveryHandover,DriverCertificate}/*.php` (intentional debt #1).
  - `src/Component/PdfGenerator/Helper/FleetbaseRegionalContactsHelper.php` (intentional debt #1).
- **Why now**: phase 4 — the agreement and handover flows are off the legacy path after commits 4 + 5; everything they referenced is dead. The certificate-flow deletions are deferred to commit 13.
- **Compatibility / risk**: medium. Risk that a commit-4/5 leftover reference survived; the verification grep catches that. Risk that the certificate flow stops working; the verification command for `DriverCertificateService` catches that.
- **Verification**:
  - `grep -rnE 'App\\\\Component\\\\PdfGenerator\\\\Service\\\\(LeaseAgreementPdfBuilder|DeliveryHandoverPdfBuilder)' src/` → 0 matches.
  - `grep -rnE 'App\\\\Component\\\\PdfGenerator\\\\Pdf\\\\(LeaseAgreementTemplate|FullDeliveryHandoverTemplate|PickupHandoverTemplate|ReturnHandoverTemplate)' src/` → 0 matches.
  - `grep -rnF 'App\\Service\\Lease\\LeaseService' src/` → 0 matches.
  - `grep -rnF 'App\\Controller\\Admin\\LeaseAgreementController' src/` → 0 matches.
  - `bin/console debug:router` — three admin routes remain (lease agreement now via the new module controller; handover unchanged; certificate unchanged).
  - `bin/console debug:container 'App\Component\PdfGenerator\PdfGenerator'` — still resolves (kept for the certificate flow).
  - `bin/console debug:container 'App\Module\DriverAcademy\Service\Admin\DriverCertificateService'` — still resolves with `PdfGenerator` in its constructor.
  - `bin/console cache:warmup` succeeds (no broken DI).
- **Resulting state**: the four migrated wrappers + two builders + the legacy controller + the god service are gone. The certificate flow is unchanged. `Component\PdfGenerator` retains `PdfGenerator.php`, `TwigRenderService.php`, `Pdf/PdfTemplateInterface.php`, `Pdf/LayoutConfig.php`, `Pdf/DriverCertificateTemplate.php`, plus `Object/*` and `Helper/*`.

### Commit 08 — Fix FQCN import, improve `ConfigurablePdfEngine` testability, add tests

- **Type**: review-fix + tests.
- **Goal**: tighten `ConfigurablePdfEngine` ctor to accept `PdfEngineInterface` instances (not concrete class names), wire the concretes by name in `services.yaml`, replace any `\App\…\GeneratedDocument` FQCN with a `use` import. Add `ConfigurablePdfEngineTest` covering the wkhtmltopdf route, the gotenberg route, and the unknown-engine fallback.
- **Touches**:
  - `src/Component/Document/Pdf/ConfigurablePdfEngine.php` (constructor signature).
  - `src/Module/LeaseHandover/Service/Admin/DeliveryHandoverPdfService.php` (import cleanup).
  - `config/services.yaml` (named arguments for `ConfigurablePdfEngine`).
  - `tests/Unit/Component/Document/ConfigurablePdfEngineTest.php` (new).
- **What must NOT change**: any external behaviour. Same routes, same engine selection logic.
- **Why now**: phase 5 — audit/review-driven cleanup. Worth committing separately because it is a behaviour-equivalent improvement that is reviewable in isolation.
- **Compatibility / risk**: low — this is internal typing.
- **Verification**:
  - `phpunit tests/Unit/Component/Document/ConfigurablePdfEngineTest.php` — the three test cases pass.
  - `bin/console debug:container 'App\Component\Document\Pdf\ConfigurablePdfEngine'` shows the two engine slots wired by name.
- **Resulting state**: `ConfigurablePdfEngine` is unit-testable in isolation; the dispatch logic has explicit coverage.

### Commit 09 — Remove dead `TemplateRegistry` and unused `createInlineResponse`

- **Type**: cleanup / deletion.
- **Goal**: delete the speculative API introduced in commit 1 that no real consumer wired.
- **Touches** — delete:
  - `src/Component/Document/Contract/TemplateRegistryInterface.php`
  - `src/Component/Document/Template/TemplateRegistry.php`
  - any tests written against the registry (if commit 1 added them).
  - the unused `DocumentResponseFactory::createInlineResponse(...)` method (keep `createDownloadResponse(...)`).
- **What must NOT change**: anything used. Commit 4 / 5 / 8 do not consume the registry; the deletion is safe.
- **Why now**: phase 5 — keep `Component\Document`'s public surface honest. Future readers should not see a registry abstraction without a registry consumer.
- **Compatibility / risk**: trivial — deletion of unused code.
- **Verification**:
  - `grep -rnE 'TemplateRegistry|createInlineResponse' src/ tests/` returns nothing.
  - `bin/console cache:warmup` passes.
- **Resulting state**: `Component\Document` exposes only what is consumed.

### Commit 10a — Introduce `PDF_ASSET_BASE_PATH` indirection (no template changes)

- **Type**: additive (no-op runtime change).
- **Goal**: add the env-var / parameter / DI plumbing for `assetBasePath`, plus the local font + logo binaries, **without** changing any Twig template. The new variable is threaded through both `*TemplateProvider` constructors into `templateVariables`, but no template references it yet — so the at-runtime PDF output is identical to before.
- **Touches**:
  - `src/Resources/fonts/{lato/lato-latin.woff2, caveat/caveat-latin.woff2, inter/inter.woff2, roboto-flex/roboto-flex-{light,medium,bold}.woff2}` (new binaries — synthetic placeholders).
  - `src/Resources/images/fleetbase-logo.png` (new binary — synthetic placeholder).
  - `.env.dist` (+`PDF_ASSET_BASE_PATH=file:///app/src/Resources`).
  - `.env` (mirrors).
  - `config/services.yaml` (+`pdf.asset_base_path` parameter, env default `env(PDF_ASSET_BASE_PATH): 'file:///app/src/Resources'`).
  - `src/Module/LeaseAgreement/Document/Template/LeaseAgreementTemplateProvider.php` (constructor takes `$pdfAssetBasePath`; expose via `getAssetBasePath(): string`).
  - `src/Module/LeaseHandover/Service/Document/DeliveryHandoverTemplateProvider.php` (same).
  - `src/Module/LeaseAgreement/Application/GenerateLeaseAgreementPdf/GenerateLeaseAgreementPdf.php` (add `'assetBasePath' => $templateProvider->getAssetBasePath()` to template variables).
  - `src/Module/LeaseHandover/Service/Admin/DeliveryHandoverPdfService.php` (same).
- **What must NOT change**:
  - **Twig templates**. `lease-agreement.html.twig` and `base-delivery-handover.html.twig` still hard-code `https://fonts.googleapis.com/...`, `https://cdn.fleetbase.io/...`, and `file:///app/src/Resources/...`. The new `assetBasePath` variable is wired into the templateVariables array but no template uses it. **(falls in commit 10b.)**
  - The certificate template — still has externals (falls in commit 13).
  - nginx — no `/_pdf-assets` route (commit 11).
  - `infra/docker/php/Dockerfile`, `infra/charts/fleetbase-api/values.yaml` — intentional debt #4 + #5.
- **Why now**: split out from the original commit 10. Separating the plumbing from the template substitution means a `git revert` of 10b is safe and leaves 10a's infrastructure for a second attempt.
- **Compatibility / risk**: zero behaviour change. The new `templateVariables['assetBasePath']` key is pure dead data until commit 10b consumes it.
- **Verification**:
  - `bin/console debug:container 'App\Module\LeaseAgreement\Document\Template\LeaseAgreementTemplateProvider'` shows `$pdfAssetBasePath='%pdf.asset_base_path%'`.
  - `bin/console debug:container 'App\Module\LeaseHandover\Service\Document\DeliveryHandoverTemplateProvider'` shows the same.
  - `find src/Resources/{fonts,images} -type f | wc -l` → ≥ 6.
  - `grep -rnF 'fonts.googleapis.com' src/Resources/pdf-template/` → still 1 match (unchanged).
  - `grep -rnF 'cdn.fleetbase.io' src/Resources/pdf-template/` → still 1 match.
  - `grep -rnF 'file:///app/src/Resources' src/Resources/pdf-template/` → still 4 matches in `base-delivery-handover.html.twig`.
- **Resulting state**: `assetBasePath` is wired end-to-end but no template renders against it. Default rendering is byte-identical to pre-10a.

### Commit 10b — Use `{{ assetBasePath }}` in agreement and handover templates

- **Type**: asset & template hardening.
- **Goal**: replace every external CDN URL and every `file:///app/...` literal in the agreement and handover templates with `{{ assetBasePath }}/...`. With the default `PDF_ASSET_BASE_PATH=file:///app/src/Resources` (set in 10a), wkhtmltopdf rendering is byte-identical; with `PDF_ASSET_BASE_PATH=http://api-nginx/_pdf-assets` (after commit 11), Gotenberg can fetch the same assets.
- **Touches**:
  - `src/Resources/pdf-template/lease-agreement.html.twig` (replace `https://fonts.googleapis.com/css?family=Lato` with a local `@font-face` rule pointing at `{{ assetBasePath }}/fonts/lato/lato-latin.woff2`; replace `https://cdn.fleetbase.io/images/fleetbase-logo.png` with `{{ assetBasePath }}/images/fleetbase-logo.png`).
  - `src/Resources/pdf-template/base-delivery-handover.html.twig` (replace the four `file:///app/src/Resources/fonts/...` URLs with `{{ assetBasePath }}/fonts/...`).
  - The 6 partials under `src/Resources/pdf-template/delivery-handover/` — touch only those that reference assets (verify with grep; most do not).
- **What must NOT change**:
  - Twig template variable names. The substitution is `https://...` → `{{ assetBasePath }}/...` and `file:///app/src/Resources/...` → `{{ assetBasePath }}/...`. No other refactor.
  - The certificate template — still has the external Caveat-font reference; falls in commit 13.
- **Why now**: split out from the original commit 10. The substitution is the riskiest sub-step (one typo and a font goes missing); isolating it makes the verification grep explicit per-substitution.
- **Compatibility / risk**: medium — every template touched. Risk of typos. Mitigation: post-commit greps assert zero remaining external CDN URLs and zero remaining `file:///app/src/Resources` literals across agreement+handover templates.
- **Verification**:
  - `grep -rnF 'fonts.googleapis.com' src/Resources/pdf-template/` → 0 matches (was 1 before 10b).
  - `grep -rnF 'cdn.fleetbase.io' src/Resources/pdf-template/` → 0 matches (was 1).
  - `grep -rnF 'file:///app/src/Resources' src/Resources/pdf-template/` → 0 matches (was 4 in `base-delivery-handover.html.twig`).
  - `grep -rnE '\{\{ assetBasePath \}\}' src/Resources/pdf-template/` → ≥ 4 matches.
  - The certificate template still has its external Caveat reference: `grep -nE 'fonts.googleapis.com.*Caveat' src/Resources/pdf-template/driver-certificate.html.twig` → 1 match (will fall in commit 13).
- **Resulting state**: agreement and handover templates are portable; certificate template still has the Caveat external; default rendering still works under wkhtmltopdf.

### Commit 11 — Add nginx PDF asset route and keep file-based PDF mode as default

- **Type**: runtime / nginx config.
- **Goal**: nginx serves `/_pdf-assets/(.+\.(woff2|woff|ttf|svg|png|jpg))$` from `/app/src/Resources/$1` with `Access-Control-Allow-Origin: *`. The `.env.dist` shows the two-line flip to Gotenberg mode.
- **Touches**:
  - `infra/docker/nginx/nginx-fleetbase.conf` (+7 lines for the new `location` block, before the catch-all `location /`).
  - `.env.dist` (+3 lines comment-block: how to flip to Gotenberg — `PDF_ENGINE=gotenberg` + `PDF_ASSET_BASE_PATH=http://api-nginx/_pdf-assets`).
- **What must NOT change**: default rendering. `PDF_ENGINE` default still `wkhtmltopdf`. `PDF_ASSET_BASE_PATH` default still `file:///app/src/Resources`. Helm + php Dockerfile untouched (intentional debt #4 + #5).
- **Why now**: phase 6 — completes the Gotenberg readiness story without flipping anything live.
- **Compatibility / risk**: nginx-only change; rollback by reverting the location block. Risk: misordered locations could shadow the `try_files` rule. Mitigation: place the new `location` regex before `location /`.
- **Verification**:
  - `grep -nE '/_pdf-assets/' infra/docker/nginx/nginx-fleetbase.conf` → 1 match.
  - `grep -nE 'add_header Access-Control-Allow-Origin' infra/docker/nginx/nginx-fleetbase.conf` → 1 match.
  - Manual: bring docker-compose up; `curl http://localhost:8001/_pdf-assets/fonts/lato/lato-latin.woff2 -o /dev/null -w "%{http_code}"` → `200`. `curl http://localhost:8001/_pdf-assets/index.php` → `404` (extension whitelist blocks PHP).
- **Resulting state**: Gotenberg can now fetch template assets over HTTP. Nothing forces it to.

### Commit 12 — Add Document component documentation, mark `PdfGenerator` as legacy

- **Type**: docs only.
- **Goal**: a `Component\Document` doc + a "superseded — only legacy data objects remain" notice for `Component\PdfGenerator`.
- **Touches**:
  - `synthetic-pdf-refactor-demo/docs/components/document.md` (new).
  - `synthetic-pdf-refactor-demo/docs/components/pdf_generator.md` (new — explicitly a legacy notice listing the surviving Object/Helper classes).
  - Any component-table doc the synthetic project carries (the synthetic project does not yet — this commit may add a one-line index).
- **What must NOT change**: code, config, env vars, routes — none.
- **Why now**: phase 7 — documentation lag is article-worthy. Putting docs after the asset/runtime work makes the lag visible in the commit history.
- **Compatibility / risk**: zero — docs only.
- **Verification**: files exist; markdown lints (no broken links).
- **Resulting state**: developers picking up the project can find an up-to-date description of the new component and a clear "do not add new code here" notice on the legacy one.

### Commit 13 — Driver Academy: new PDF generation

- **Type**: migration (third caller) + cleanup of the deferred commit-7 deletions.
- **Goal**: rewire `DriverCertificateService::downloadCertificate(...)` to call `DocumentRendererInterface::render(...)` and `DocumentResponseFactory::createDownloadResponse(...)`. Add `DriverCertificateTemplateProvider`. Delete the five legacy classes that commit 7 deferred (`PdfGenerator.php`, `TwigRenderService.php`, `Pdf/PdfTemplateInterface.php`, `Pdf/LayoutConfig.php`, `Pdf/DriverCertificateTemplate.php`). **Do not introduce a `DriverCertificatePayload` DTO** (intentional debt #2).
- **Touches**:
  - `src/Module/DriverAcademy/Document/Template/DriverCertificateTemplateProvider.php` (new).
  - `src/Module/DriverAcademy/Service/Admin/DriverCertificateService.php` (rewired in place — constructor swaps `PdfGenerator` for `DocumentRendererInterface`, `DocumentResponseFactory`, `DriverCertificateTemplateProvider`).
  - `src/Component/PdfGenerator/Pdf/DriverCertificateTemplate.php` (deleted).
  - `src/Component/PdfGenerator/Pdf/PdfTemplateInterface.php` (deleted — no remaining implementer).
  - `src/Component/PdfGenerator/Pdf/LayoutConfig.php` (deleted — no remaining consumer).
  - `src/Component/PdfGenerator/PdfGenerator.php` (deleted — no remaining caller).
  - `src/Component/PdfGenerator/TwigRenderService.php` (deleted — no remaining caller).
  - `config/services.yaml` (remove `App\Component\PdfGenerator\PdfGenerator` and `App\Component\PdfGenerator\TwigRenderService` service entries; the `pdf.binary` and `pdf.enable_xvfb` parameters stay because `WkhtmlToPdfEngine` consumes them).
  - `src/Resources/pdf-template/driver-certificate.html.twig` (replace `https://fonts.googleapis.com/css?family=Caveat` with a local `@font-face` rule pointing at `{{ assetBasePath }}/fonts/caveat/caveat-latin.woff2`).
- **What must NOT change**:
  - `DriverCertificateService::downloadCertificate(DriverCertificate)` signature.
  - The legacy `DriverCertificateObject` — passed straight into `templateVariables['object']` (intentional debt #2).
  - Route `admin_driver_certificate_download`.
- **Why now**: phase 6 last commit — the certificate template wrapper survived commit 7's deletion sweep because the certificate had not migrated yet. Commit 13 closes that loop. Putting it after assets means the template's external-CDN reference is removed at the same time.
- **Compatibility / risk**: medium. Single caller migration is low risk; the four legacy class deletions are higher risk because if the certificate rewire missed any reference the build breaks. Mitigation: the verification grep below catches it.
- **Verification**:
  - `find src/Component/PdfGenerator/Pdf -name '*.php' 2>/dev/null` → empty (the `Pdf/` directory is removed entirely).
  - `find src/Component/PdfGenerator -maxdepth 1 -name '*.php' 2>/dev/null` → empty (the top-level `PdfGenerator.php` and `TwigRenderService.php` are gone).
  - `find src/Component/PdfGenerator -name '*.php' 2>/dev/null | sort` shows only files under `Object/` and `Helper/`.
  - `bin/console debug:container 'App\Component\PdfGenerator\PdfGenerator'` errors with "service not found" — the legacy generator no longer exists.
  - `bin/console debug:container 'App\Module\DriverAcademy\Service\Admin\DriverCertificateService'` shows the new dependencies (`DocumentRendererInterface`, `DocumentResponseFactory`, `DriverCertificateTemplateProvider`) and the old `PdfGenerator` constructor argument is gone.
  - `grep -rnE 'App\\\\Component\\\\PdfGenerator\\\\(PdfGenerator|TwigRenderService|Pdf)' src/` → returns nothing (only `Object/*` and `Helper/*` namespaces are referenced).
  - `grep -rnF 'App\\Component\\PdfGenerator\\Object\\' src/` → still returns multiple matches (the surviving payload-builder and certificate-service references — intentional debt #1).
- **Resulting state**: closed. All three callers are on `DocumentRendererInterface`. `Component\PdfGenerator` is reduced to `Object/` + `Helper/` only. Templates are portable. Default engine is still wkhtmltopdf. Helm and php Dockerfile are intentionally untouched.

---

## E. Final notes

### What must be visually QA'd later

- The output PDFs from agreement, handover, and certificate flows
  must be visually compared between commit 0 (baseline) and commit
  13 (post-migration). The case study claims byte-identical or
  near-identical output for the wkhtmltopdf default; a quick render
  pass before/after each migration commit (4, 5, 13) catches any
  regression.
- Under `PDF_ENGINE=gotenberg` after commit 13, the same three flows
  must produce visually-equivalent PDFs (Gotenberg's Chrome will not
  produce byte-identical output to wkhtmltopdf's Qt; the comparison
  is "is this still acceptable", not "is this byte-identical").

### What is still risky

- **Commit 7** (the deletion). If commit 4 or 5 missed a caller, this
  commit breaks the build. Mitigation: the verification step's grep
  for `App\Component\PdfGenerator\(PdfGenerator|TwigRenderService|...)`
  must be run before committing.
- **Commit 10** (the asset migration). If a template typo escapes into
  `{{ assetBasePathh }}` (extra h), the template renders without that
  asset. Mitigation: the verification greps must show **zero**
  `fonts.googleapis.com`, **zero** `cdn.fleetbase.io`, **zero**
  `file:///app/src/Resources` and **multiple** `{{ assetBasePath }}`
  occurrences.
- **Commit 11** (the nginx route). A misordered location block can
  shadow `try_files`. Mitigation: place the `_pdf-assets` regex
  before `location /`.

### What must stay ugly for realism

These are required survivors from `analysis/intentional-debt.md`. The
plan must produce a final state where each of these is **still
present**:

1. `Component\PdfGenerator\Object\*` and
   `Component\PdfGenerator\Helper\FleetbaseRegionalContactsHelper`
   still imported by module-local PayloadBuilders and (for the
   certificate flow) directly by `DriverCertificateService`.
2. DriverAcademy flow has **no Payload DTO** —
   `DriverCertificateService` passes the raw `DriverCertificateObject`
   directly into `templateVariables`.
3. The new `LeaseAgreementPdfController::download` builds `Response`
   inline, not via `DocumentResponseFactory`. (The handover and
   certificate services use the factory.)
4. `infra/charts/fleetbase-api/values.yaml` still has only
   `PDF_BINARY` and `PDF_ENABLE_XVFB`. **No** `PDF_ENGINE`,
   `PDF_ASSET_BASE_PATH`, `GOTENBERG_BASE_URL`. **No** Gotenberg
   manifest.
5. `infra/docker/php/Dockerfile` still installs
   `wkhtmltopdf xvfb`.
6. `DeliveryHandoverPdfService::generate(...): string` returns raw
   bytes for the email-attachment caller. Do not change the return
   type to `GeneratedDocument`.
7. Twig templates still carry
   `{# @var report \App\Component\PdfGenerator\Object\... #}`
   docblocks. Do not rename the namespace.
9. `config/services.yaml` continues to grow with the
   `Component\Document` block inline. Do not extract it to a
   `src/Component/Document/config/services.yaml`.

If a future executor "fixes" any of these, the plan is no longer
faithful to the migration story. The case study is the *not-fixing*
of these as much as the fixing of the others.

---

## F. Sequence audit

Stress-test of the plan against the six audit questions in the Step
1.4 prompt.

### 1. Does each step leave working code?

Yes. Every commit's "Resulting state" is a project that:
- compiles (`php -l` for every `.php` under `src/`),
- boots (`bin/console --version` succeeds in `prod`),
- registers the expected admin routes (`debug:router`),
- has DI that resolves at the relevant container entries
  (`debug:container`).

The plan was originally drafted with commit 7 deleting `PdfGenerator`,
`TwigRenderService`, `PdfTemplateInterface`, and `LayoutConfig` — as
the literal `commit-timeline.md` item 7 says. The audit caught that
this would break the build at commit 7 because the certificate flow
still uses `PdfGenerator` until commit 13. The plan was updated to
**defer those four deletions to commit 13**. See "Commit-7
deletion-list divergence" below.

### 2. Are the riskiest changes late enough?

Yes.

- The engine swap (`PDF_ENGINE=gotenberg` becoming the default in any
  environment) is **not** in the plan — that flip lives outside the
  repo per intentional debt #4 + #10. The riskiest in-repo commit is
  10 (asset migration touches every template) and 13 (certificate
  migration + cleanup of the deferred deletions). Both are late.
- Cleanup of the legacy renderer is split: commits 7 and 13. The
  *visible* legacy classes survive longer than the original timeline
  states, which is the price of the working-code-after-every-commit
  rule.

### 3. Are cleanup steps late enough?

Yes.

- Commit 7 (cleanup of agreement+handover migrated wrappers) lands
  after commits 4 + 5 (the live migrations) — consistent with "delete
  the path that nothing references after every caller has been
  moved".
- Commit 9 (cleanup of speculative `TemplateRegistry`) lands after
  commit 8 (testability hardening) so the ConfigurablePdfEngineTest
  has access to the speculative API for the duration of its review.
- Commit 13 (final cleanup of the legacy renderer alongside the
  certificate migration) lands last among the code-changing commits.
- Commit 12 (docs) lands before commit 13 in the chronological
  execution order, faithful to `commit-timeline.md`.

### 4. Does the plan preserve the migration story?

Yes — with three explicit, documented divergences.

- The 13 chronicle commit *titles* and *intent* are preserved
  one-for-one; two of them split into multiple synthetic commits for
  atomicity (see "Atomicity-driven splits" below).
- The phases reflect the documented logic (additive → migrate →
  Gotenberg → cleanup → harden → assets → docs), not a tutorial
  restructuring.
- The intentional-debt survivors are all listed in § E and protected
  by the compatibility checklist.

**Divergence #1 — Commit-7 deletion-list deferral**:

| Item | `commit-timeline.md` says | Synthetic plan says | Reason |
|---|---|---|---|
| `Component\PdfGenerator\PdfGenerator.php` | deleted in commit 7 | deleted in commit 13 | `DriverCertificateService` still injects it; deleting at commit 7 breaks the build |
| `Component\PdfGenerator\TwigRenderService.php` | deleted in commit 7 | deleted in commit 13 | `PdfGenerator::generate(...)` still uses it |
| `Component\PdfGenerator\Pdf\PdfTemplateInterface.php` | deleted in commit 7 | deleted in commit 13 | `DriverCertificateTemplate` implements it; deleting at commit 7 breaks the surviving wrapper |
| `Component\PdfGenerator\Pdf\LayoutConfig.php` | deleted in commit 7 | deleted in commit 13 | returned by `PdfTemplateInterface::getLayoutConfig()` |
| `Component\PdfGenerator\Pdf\DriverCertificateTemplate.php` | deleted in commit 13 | deleted in commit 13 | unchanged |

This divergence is **necessary** for the working-code rule. The
literal `commit-timeline.md` description of commit 7 is internally
inconsistent — it claims to delete `PdfGenerator` while the
certificate flow still uses it (the certificate migration is commit
13, six commits later). For a real codebase the divergence might be
absorbed by an undocumented intermediate refactor of
`DriverCertificateService` between commit 5 and commit 7. The
synthetic plan resolves the inconsistency by deferring four
deletions to commit 13. The article angle for this is the same:
"deletion is what's left after migration, not before — and incidental
remaining survivors get cleaned up alongside the last migration".

**Divergence #2 — Atomicity-driven split of commit 6**:

The chronicle's commit 6 ("Add Gotenberg-backed PDF engine with
config-driven switch") bundles three independent ideas: the HTTP
client + remote engine adapter, the dispatch wiring, and the dev
container. The synthetic plan splits it into three separately
reviewable commits:

| Synthetic | Idea | Why split |
|---|---|---|
| 6a | Add `GotenbergClient` + `RemotePdfEngine`; explicitly alias `PdfEngineInterface → WkhtmlToPdfEngine` to keep autowiring deterministic | Adapter-first principle (same as commit 02 vs commit 03) |
| 6b | Add `ConfigurablePdfEngine`; flip the alias to `→ ConfigurablePdfEngine`; introduce `pdf.engine` parameter + `PDF_ENGINE` env var | Dispatch logic is the actual switch and deserves its own diff for review against `ConfigurablePdfEngineTest` (commit 8) |
| 6c | Add `api-gotenberg` to `docker-compose.yml` | Pure dev-environment runtime addition; keeping it separate keeps the code-change diffs in 6a + 6b free of compose noise |

This is **not** a behavioural divergence — the resulting state after
commit 6c is identical to the chronicle's commit 6 resulting state.
It is an atomicity divergence chosen to make each diff reviewable
in isolation.

**Divergence #3 — Atomicity-driven split of commit 10**:

The chronicle's commit 10 ("Stabilize PDF template assets: local
fonts, configurable base path") bundles binaries + env/parameter
plumbing + Twig substitutions across multiple templates. The
substitution is the riskiest sub-step (a single typo silently breaks
a font). The synthetic plan splits it into:

| Synthetic | Idea | Why split |
|---|---|---|
| 10a | Add `PDF_ASSET_BASE_PATH` env + `pdf.asset_base_path` parameter; thread it through both `*TemplateProvider` constructors into `templateVariables`; commit the font + logo binaries. **No template substitution.** | Pure infrastructure addition; no Twig template changes; safely revertable on its own |
| 10b | Replace external CDN URLs and `file:///app/...` literals in the agreement and handover templates with `{{ assetBasePath }}/...` | The actual template substitution; isolated diff makes the verification grep precise |

Same as Divergence #2, this is atomicity-only — the chronicle's
commit 10 resulting state equals the synthetic plan's resulting state
after commit 10b.

### 5. Does the plan avoid tutorial-style fake cleanliness?

Yes.

- Three asymmetric caller migrations (use case, wrapper rewire,
  in-place rewire) are preserved as three separate commits with
  three different shapes — not unified into one elegant
  use-case-per-flow story.
- `DeliveryHandoverPdfService::generate(): string` keeps its raw-bytes
  return type forever (intentional debt #6). The plan refuses to
  "fix" it.
- `infra/charts/fleetbase-api/values.yaml` and
  `infra/docker/php/Dockerfile` are **never edited**. The case
  study's most realistic angle ("we shipped the code change but not
  the ops change") is preserved.
- The `LeaseAgreementController` from commit 4 builds `Response`
  inline (intentional debt #3), the handover wrapper uses
  `DocumentResponseFactory`, the certificate service uses
  `DocumentResponseFactory`. Three different patterns; no
  re-unification commit.
- Commits 1 and 9 form the "speculative API → deletion" pair —
  preserving the article angle that the architecture pass produces
  what the implementation pass deletes.

### 6. Does the plan still leave room for intentional debt in the final state?

Yes. § E lists 7 must-stay-ugly items. § J of
`compatibility-checklist.md` enumerates the top-5 invariants. The
plan's final state matches the AFTER snapshot's `intentional-debt.md`
list one-for-one (debts #1, #2, #3, #4, #5, #6, #7, #9, #10 are
all preserved; debt #8 is the Behat-feature-file provenance question
which is out of scope for the synthetic plan).

### Audit summary

The plan is faithful to the migration story with three **documented**
divergences:

- **#1 (behavioural)**: commit-7 deletion-list deferral, necessary for
  the working-code rule.
- **#2 (atomicity)**: commit 6 split into 6a/6b/6c, separating
  adapter / dispatch / dev container.
- **#3 (atomicity)**: commit 10 split into 10a/10b, separating
  infrastructure plumbing from template substitution.

The two atomicity splits do not change behaviour at any phase
boundary — the final state after each split's last sub-commit equals
the chronicle's state after the original single commit.

13 chronicle commits become **16 synthetic plan commits** in
execution order: 01, 02, 03, 04, 05, 06a, 06b, 06c, 07, 08, 09, 10a,
10b, 11, 12, 13. The riskiest commits are 7, 10b, and 13 — all of
which are mid-or-late in the sequence. Every commit leaves working
code. Cleanup is split realistically across commits 7, 9, and 13.
The intentional-debt items are all preserved.

The plan is ready for Step 1.5 execution.

---

(End of refactor-plan.md.)
