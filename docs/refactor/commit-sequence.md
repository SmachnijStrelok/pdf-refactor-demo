# Commit sequence — operational view

Concise one-page version of the 16-commit refactor plan, optimised for
execution in Step 1.5. Full detail per commit is in
`refactor-plan.md` § D. Per-commit invariants are in
`compatibility-checklist.md`. Per-commit execution structure is in
`step-execution-template.md`.

The chronicle's 13 commits become **16 synthetic plan commits**: the
chronicle's commit 6 splits into 6a/6b/6c and the chronicle's commit
10 splits into 10a/10b. The reason for both splits is documented in
`refactor-plan.md` § F (Divergences #2 and #3).

| # | Type | Phase | Title | Working code after? | Depends on |
|---|---|---|---|---|---|
| 01 | additive | 1 | Introduce shared Document rendering contracts and DTOs | yes | (baseline 4fb9759) |
| 02 | additive | 1 | Add TwigHtmlRenderer behind HtmlRendererInterface | yes | 01 |
| 03 | additive | 1 | Add WkhtmlToPdfEngine behind PdfEngineInterface | yes | 01, 02 |
| 04 | migration | 2 | Refactor LeaseAgreement PDF flow to DocumentRenderer | yes | 01, 02, 03 |
| 05 | migration | 2 | Refactor DeliveryHandover PDF flow to DocumentRenderer | yes | 01, 02, 03 |
| 06a | additive | 3 | Add Gotenberg HTTP client and remote PDF engine adapter | yes | 03 |
| 06b | additive switch | 3 | Wire ConfigurablePdfEngine dual-mode dispatch | yes (default off) | 06a |
| 06c | runtime | 3 | Add Gotenberg dev container | yes | 06b |
| 07 | cleanup | 4 | Remove dead legacy PDF services and template wrappers | yes | 04, 05 |
| 08 | hardening | 5 | Fix FQCN import, improve ConfigurablePdfEngine testability, add tests | yes | 06b |
| 09 | cleanup | 5 | Remove dead TemplateRegistry and unused createInlineResponse | yes | 04, 05, 08 |
| 10a | additive | 6 | Introduce PDF_ASSET_BASE_PATH indirection (no template changes) | yes | 04, 05 |
| 10b | asset | 6 | Use {{ assetBasePath }} in agreement and handover templates | yes | 10a |
| 11 | runtime | 6 | Add nginx PDF asset route and keep file-based PDF mode as default | yes | 10b |
| 12 | docs | 7 | Add Document component documentation, mark PdfGenerator as legacy | yes | 04, 05, 07, 09, 10b, 11 |
| 13 | migration | 6 | Driver Academy: new PDF generation | yes | 06b, 10b |

**Working code after every step? Yes — for all 16.** No commit should
leave the project unbuildable. The Phase 0 baseline confirmation is
itself a precondition, not a commit.

---

## Per-commit operational summary

Each commit lists: suggested commit message, 1–2-sentence purpose,
dependencies, and a short verification list. **All verification
commands assume `cd ~/projects/pdf-module-refactoring/synthetic-pdf-refactor-demo`
and `APP_ENV=prod APP_DEBUG=0` for `bin/console` invocations.**

### Commit 01

- **Message**: `Introduce shared Document rendering contracts and DTOs`
- **Purpose**: land the target shape (3 contracts + DTOs + exceptions
  + `DocumentRenderer` orchestrator + `DocumentResponseFactory`)
  without coupling to anything.
- **Depends on**: baseline commit `4fb9759`.
- **Verification**:
  - `bin/console debug:router` lists 3 admin routes (legacy ones).
  - `find src/Component/Document -name '*.php' | wc -l` → 15.
  - `grep -rE 'App\\\\Component\\\\Document' src/Module src/Service src/Controller` → 0 matches (no caller wired).

### Commit 02

- **Message**: `Add TwigHtmlRenderer behind HtmlRendererInterface`
- **Purpose**: implement the HTML side of the new pipeline, mirroring
  legacy `TwigRenderService::renderTemplate` semantics.
- **Depends on**: 01.
- **Verification**:
  - `bin/console debug:container 'App\Component\Document\Html\TwigHtmlRenderer'` resolves.
  - Legacy `bin/console debug:container 'App\Component\PdfGenerator\TwigRenderService'` still resolves.

### Commit 03

- **Message**: `Add WkhtmlToPdfEngine behind PdfEngineInterface`
- **Purpose**: byte-for-byte adapter that lets the new pipeline render
  through wkhtmltopdf with identical invocation as the legacy code.
- **Depends on**: 01, 02.
- **Verification**:
  - `bin/console debug:container 'App\Component\Document\Pdf\WkhtmlToPdfEngine'` resolves.
  - `diff` of the wkhtmltopdf option array between legacy `PdfGenerator::generate` and new `WkhtmlToPdfEngine::generate` shows only namespace/structural differences — the option-string content is identical (`-s A4`, `-O Portrait`, `--zoom 1.3`, `enable-local-file-access`, the xvfb path string).

### Commit 04

- **Message**: `Refactor LeaseAgreement PDF flow to DocumentRenderer`
- **Purpose**: first live cut-over — agreement flow goes through new
  use case + payload + template provider + DocumentRenderer.
- **Depends on**: 01, 02, 03.
- **Verification**:
  - `bin/console debug:router` shows both the legacy
    `admin_lease_agreement_download` and the new module-internal
    LeaseAgreement controller route.
  - `phpunit tests/Unit/Component/Document/{DocumentRendererTest,DocumentResponseFactoryTest,PageLayoutTest}.php` and
    `phpunit tests/Unit/Module/LeaseAgreement/GenerateLeaseAgreementPdfTest.php` — all green.
  - Manual render via the new endpoint produces a non-empty `%PDF-` payload (or, with mocked engine, the test asserts the result `*Result` DTO).

### Commit 05

- **Message**: `Refactor DeliveryHandover PDF flow to DocumentRenderer`
- **Purpose**: rewire `DeliveryHandoverPdfService` internals; keep
  `generate(): string` and `buildFileName()` unchanged so the email
  seam is untouched.
- **Depends on**: 01, 02, 03.
- **Verification**:
  - `grep -nE 'pdfService->generate|pdfService->buildFileName' src/Module/LeaseHandover/Service/Admin/DeliveryHandoverEmailService.php` → still 2 matches.
  - `bin/console debug:container 'App\Module\LeaseHandover\Service\Admin\DeliveryHandoverPdfService'` shows new
    constructor arguments (`PayloadBuilder`, `TemplateProvider`,
    `FilenameBuilder`, `DocumentRenderer`, `DocumentResponseFactory`)
    and no `DeliveryHandoverPdfBuilder` argument.

### Commit 06a

- **Message**: `Add Gotenberg HTTP client and remote PDF engine adapter`
- **Purpose**: introduce `GotenbergClient` (multipart cURL POST helper)
  and `RemotePdfEngine` (`PdfEngineInterface` impl that delegates to
  `GotenbergClient`). Add `gotenberg.base_url` parameter and
  `GOTENBERG_BASE_URL` env var. Pin `PdfEngineInterface →
  WkhtmlToPdfEngine` with an explicit alias to avoid autowiring
  ambiguity now that two implementers exist.
- **Depends on**: 03.
- **Verification**:
  - `bin/console debug:container 'App\Component\Document\Pdf\GotenbergClient'` resolves with `$gotenbergBaseUrl='%gotenberg.base_url%'`.
  - `bin/console debug:container 'App\Component\Document\Pdf\RemotePdfEngine'` resolves.
  - `bin/console debug:container 'App\Component\Document\Contract\PdfEngineInterface'` still resolves to `WkhtmlToPdfEngine` (just explicitly aliased).
  - `grep -nE 'GOTENBERG_BASE_URL' .env.dist` → 1 match.

### Commit 06b

- **Message**: `Wire ConfigurablePdfEngine dual-mode dispatch`
- **Purpose**: introduce `ConfigurablePdfEngine`, repoint the
  `PdfEngineInterface` alias at it, add `pdf.engine` parameter and
  `PDF_ENGINE` env default `'wkhtmltopdf'`.
- **Depends on**: 06a.
- **Verification**:
  - `bin/console debug:container 'App\Component\Document\Pdf\ConfigurablePdfEngine'` shows `$engine='%pdf.engine%'` plus the two engine slots wired by name.
  - `bin/console debug:container 'App\Component\Document\Contract\PdfEngineInterface'` now resolves to `ConfigurablePdfEngine`.
  - `grep -nE 'PDF_ENGINE' .env.dist` → 1 match.

### Commit 06c

- **Message**: `Add Gotenberg dev container`
- **Purpose**: add the `api-gotenberg` service to
  `infra/docker/docker-compose.yml` so developers can exercise
  `RemotePdfEngine` against a local Gotenberg instance. No code
  change.
- **Depends on**: 06b.
- **Verification**:
  - `grep -nE 'api-gotenberg' infra/docker/docker-compose.yml` → 2 matches (`api-gotenberg:` service key + `container_name: api-gotenberg`).
  - `docker compose -f infra/docker/docker-compose.yml config` lists `api-gotenberg`.

### Commit 07

- **Message**: `Remove dead legacy PDF services and template wrappers`
- **Purpose**: delete the four migrated `Pdf/*Template` wrappers, the
  two domain-named builders, the legacy controller, and the god
  service. **Keep** `PdfGenerator`, `TwigRenderService`,
  `PdfTemplateInterface`, `LayoutConfig`, and
  `Pdf/DriverCertificateTemplate.php` alive — the certificate flow
  still depends on all five (synthetic-plan divergence from the
  literal `commit-timeline.md` item 7; see `refactor-plan.md` § F).
- **Depends on**: 04, 05.
- **Verification**:
  - `find src/Component/PdfGenerator -name '*.php' | sort` shows
    `Object/*`, `Helper/*`, `Pdf/DriverCertificateTemplate.php`,
    `Pdf/PdfTemplateInterface.php`, `Pdf/LayoutConfig.php`,
    `PdfGenerator.php`, `TwigRenderService.php`.
  - `bin/console cache:warmup` succeeds.
  - `bin/console debug:router` still lists 3 admin routes
    (lease agreement now via the module controller).
  - `bin/console debug:container 'App\Module\DriverAcademy\Service\Admin\DriverCertificateService'`
    still resolves with `PdfGenerator` in its constructor.

### Commit 08

- **Message**: `Fix FQCN import, improve ConfigurablePdfEngine testability, add tests`
- **Purpose**: tighten `ConfigurablePdfEngine` ctor types; add unit
  test covering the three dispatch branches.
- **Depends on**: 06b.
- **Verification**:
  - `phpunit tests/Unit/Component/Document/ConfigurablePdfEngineTest.php` — green.
  - `grep -nE '\\\\App\\\\Component\\\\Document' src/Module/LeaseHandover/Service/Admin/DeliveryHandoverPdfService.php` → 0 matches (the FQCN was replaced by a `use` import).

### Commit 09

- **Message**: `Remove dead TemplateRegistry and unused createInlineResponse`
- **Purpose**: delete the speculative API from commit 1 that no real
  consumer used.
- **Depends on**: 04, 05, 08.
- **Verification**:
  - `grep -rnE 'TemplateRegistry|createInlineResponse' src/ tests/` → 0 matches.

### Commit 10a

- **Message**: `Introduce PDF_ASSET_BASE_PATH indirection (no template changes)`
- **Purpose**: add the env var, parameter, font/logo binaries, and
  thread `assetBasePath` through both template providers and into
  `templateVariables`. No Twig template touches yet — the new variable
  is unused in the templates.
- **Depends on**: 04, 05.
- **Verification**:
  - `bin/console debug:container 'App\Module\LeaseAgreement\Document\Template\LeaseAgreementTemplateProvider'` shows `$pdfAssetBasePath='%pdf.asset_base_path%'`.
  - `bin/console debug:container 'App\Module\LeaseHandover\Service\Document\DeliveryHandoverTemplateProvider'` shows the same.
  - `find src/Resources/{fonts,images} -type f | wc -l` → ≥ 6.
  - `grep -rnF 'fonts.googleapis.com' src/Resources/pdf-template/` → still 1 match (templates not yet touched).
  - `grep -rnF 'cdn.fleetbase.io' src/Resources/pdf-template/` → still 1 match.
  - `grep -rnF 'file:///app/src/Resources' src/Resources/pdf-template/` → still 4 matches.

### Commit 10b

- **Message**: `Use {{ assetBasePath }} in agreement and handover templates`
- **Purpose**: replace external CDN URLs and `file:///app/...`
  literals in `lease-agreement.html.twig` and
  `base-delivery-handover.html.twig` (and any handover partials that
  reference assets) with `{{ assetBasePath }}/...`.
- **Depends on**: 10a.
- **Verification**:
  - `grep -rnF 'fonts.googleapis.com' src/Resources/pdf-template/` → 0 matches in agreement+handover (was 1).
  - `grep -rnF 'cdn.fleetbase.io' src/Resources/pdf-template/` → 0 matches (was 1).
  - `grep -rnF 'file:///app/src/Resources' src/Resources/pdf-template/` → 0 matches (was 4).
  - `grep -rnE '\{\{ assetBasePath \}\}' src/Resources/pdf-template/` → ≥ 4 matches.
  - The certificate template still has its external Caveat reference: `grep -nE 'fonts.googleapis.com.*Caveat' src/Resources/pdf-template/driver-certificate.html.twig` → 1 match (will fall in commit 13).

### Commit 11

- **Message**: `Add nginx PDF asset route and keep file-based PDF mode as default`
- **Purpose**: nginx serves `/_pdf-assets/(.+\.(woff2|woff|ttf|svg|png|jpg))$` from
  `/app/src/Resources/$1`; `.env.dist` shows the two-line flip to
  Gotenberg mode.
- **Depends on**: 10b.
- **Verification**:
  - `grep -nE '_pdf-assets' infra/docker/nginx/nginx-fleetbase.conf` → 1 match.
  - `grep -nE 'PDF_ENGINE=gotenberg' .env.dist` → 1 match (commented or as a how-to flip example).
  - Bringing docker-compose up: `curl -s -o /dev/null -w "%{http_code}" http://localhost:8001/_pdf-assets/fonts/lato/lato-latin.woff2` → `200`; `curl http://localhost:8001/_pdf-assets/index.php` → `404`.

### Commit 12

- **Message**: `Add Document component documentation, mark PdfGenerator as legacy`
- **Purpose**: documentation lag — describe `Component\Document` and
  reduce `Component\PdfGenerator` doc to "superseded; only Object/Helper survive".
- **Depends on**: 04, 05, 07, 09, 10b, 11.
- **Verification**: files exist; no broken markdown links.

### Commit 13

- **Message**: `Driver Academy: new PDF generation`
- **Purpose**: rewire `DriverCertificateService` to `DocumentRenderer`;
  add `DriverCertificateTemplateProvider`; delete the certificate
  template wrapper **and** the four legacy classes deferred from
  commit 7 (`PdfGenerator`, `TwigRenderService`,
  `Pdf/PdfTemplateInterface`, `Pdf/LayoutConfig`). **No Payload DTO.**
  Migrate the certificate template to `{{ assetBasePath }}` for its
  Caveat font.
- **Depends on**: 06b, 10b.
- **Verification**:
  - `find src/Component/PdfGenerator/Pdf -name '*.php' 2>/dev/null` → empty.
  - `find src/Component/PdfGenerator -maxdepth 1 -name '*.php' 2>/dev/null` → empty.
  - `find src/Component/PdfGenerator -name '*.php' | sort` shows only `Object/*` and `Helper/*` files.
  - `bin/console debug:container 'App\Component\PdfGenerator\PdfGenerator'` errors with "service not found".
  - `bin/console debug:router` — three admin routes; certificate route URL unchanged.
  - The certificate flow still passes the raw `DriverCertificateObject`
    directly into `templateVariables['object']` (intentional debt #2 preserved).

---

## Risk-ranked summary

- **Riskiest**: 07 (the consequence-bearing deletion), 10b (template
  substitution — one typo silently breaks a font), 13 (combines the
  certificate migration with the deletion of five deferred legacy
  classes plus a template asset change).
- **Purely additive (no behaviour change possible)**: 01, 02, 03,
  06a, 06b (the engine is added but the default keeps everything
  wkhtmltopdf), 06c (dev-container only, no code change), 10a (env
  + parameter plumbing only, templates unchanged).
- **Engine/runtime switches**: none. There is **no commit in this
  plan that flips `PDF_ENGINE` to `gotenberg`** in any committed
  config. The flip is a per-environment runtime change that lives
  outside this repo (helm/CI), per intentional debt #4 + #10.
- **Cleanup-only**: 07 (legacy renderer), 09 (speculative API).
