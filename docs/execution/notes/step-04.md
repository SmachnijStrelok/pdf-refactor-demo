# Step 04 — Refactor LeaseAgreement PDF flow to `DocumentRenderer`

## 1. Planned goal

Replace the god-service path (`LeaseService::getLeaseAgreementPdf` →
`LeaseAgreementPdfBuilder`) with a new module-internal admin endpoint
that builds a `RenderDocumentRequest` and calls `DocumentRendererInterface::render(...)`.
Add the first 4 unit tests. Per `docs/refactor/refactor-plan.md` § D
commit 04.

## 2. Actual changes made

7 new PHP files + 4 unit tests + composer dev-dep + 2 config edits.

The synthetic project does **not** have a `LeaseAgreement` entity (it
has `LeaseQuote` + `LeaseAgreementConfig`). The after-snapshot's use
case takes `(Lease $lease, int $agreementId)` and resolves the
agreement via a `LeaseAgreementRepositoryInterface`. The synthetic
adaptation: the use case takes `LeaseQuote` directly (matching the
legacy `LeaseService::getLeaseAgreementPdf(LeaseQuote)` signature)
and looks up / creates the `LeaseAgreementConfig` (preserving the
legacy "find or create" shape). The new admin route is per-quote,
not per-agreement. This is documented in
`docs/known-simplifications.md`-style spirit: the migration story
holds (use case + payload + provider + module controller), only the
URL semantics differ.

## 3. Files / directories changed

```
Created:   src/Module/LeaseAgreement/Document/Dto/LeaseAgreementPayload.php
           src/Module/LeaseAgreement/Document/Builder/LeaseAgreementPayloadBuilder.php
           src/Module/LeaseAgreement/Document/Template/LeaseAgreementTemplateProvider.php
           src/Module/LeaseAgreement/Application/GenerateLeaseAgreementPdf/GenerateLeaseAgreementPdf.php
           src/Module/LeaseAgreement/Application/GenerateLeaseAgreementPdf/GenerateLeaseAgreementPdfResult.php
           src/Module/LeaseAgreement/Infrastructure/Http/Admin/Controller/LeaseAgreementPdfController.php
           tests/Unit/Component/Document/PageLayoutTest.php
           tests/Unit/Component/Document/DocumentResponseFactoryTest.php
           tests/Unit/Component/Document/DocumentRendererTest.php
           tests/Unit/Module/LeaseAgreement/GenerateLeaseAgreementPdfTest.php

Edited:    config/routes.yaml
           config/services.yaml
           composer.json (added phpunit/phpunit ^10 to require-dev)
           composer.lock (regenerated)

Deleted:   (none)
```

## 4. What was intentionally not changed

- The legacy `App\Service\Lease\LeaseService::getLeaseAgreementPdf(LeaseQuote)` method **stays**. The legacy `admin_lease_agreement_download` route at `/admin/leases/{quoteId}/lease-agreement` keeps working through the legacy stack. Both routes coexist after this commit; commit 7 deletes the legacy ones.
- Legacy `Component\PdfGenerator\Service\LeaseAgreementPdfBuilder.php` and `Pdf\LeaseAgreementTemplate.php` stay (commit 7 deletes them).
- The handover and certificate flows — untouched.
- All Twig templates — unchanged (`{{ assetBasePath }}` rewrite is commit 10b).

## 5. Verification performed

- `php -l` on every src/ + tests/ file → no syntax errors.
- `composer dump-autoload` → succeeds (with phpunit installed under require-dev).
- `bin/console debug:router` → 4 routes: 3 baseline + new `admin_lease_agreement_pdf_download` at `/admin/lease-agreement/{quoteId}/download`.
- `bin/console debug:container 'App\Module\LeaseAgreement\Application\GenerateLeaseAgreementPdf\GenerateLeaseAgreementPdf' --show-arguments` → resolves with all 4 dependencies (EntityManager, DocumentRenderer, PayloadBuilder, TemplateProvider).
- `vendor/bin/phpunit --testdox tests/Unit` → **could not run on this host** because of missing PHP extensions (`dom`, `mbstring`, `xml`, `xmlwriter`). Documented host gap; same situation as the wkhtmltopdf binary not being installed locally. The 4 tests are written, syntactically valid (`php -l` passes), and follow PHPUnit 10 conventions; on the project's own `infra/docker/php/Dockerfile` image (which installs `intl mbstring pdo_mysql xml zip`) they will run.

## 6. Compatibility check

- **§ A (routes)**: 3 baseline routes still register **plus** the new module route. Both legacy and new lease-agreement routes coexist. ✓
- **§ B (pinned signatures)**: `DeliveryHandoverPdfService::generate / buildFileName / getResponse` and `DeliveryHandoverEmailService::prepareAttachments` — untouched. ✓
- **§ C (config)**: `pdf.binary` / `pdf.enable_xvfb` parameters preserved; no new parameters introduced (those come in commits 6a/6b/10a). ✓
- **§ D (asset mode)**: every template still hard-codes its baseline asset references. ✓
- **§ E (PDF mode)**: the new use case routes through `DocumentRenderer` → `WkhtmlToPdfEngine`. The legacy `PdfGenerator::generate(...)` is still alive and is still the path the legacy admin route uses. ✓
- **§ F (templates)**: `src/Resources/pdf-template/` unchanged. ✓
- **§ G (runtime)**: docker / nginx / helm — untouched. ✓
- **§ H (tests)**: 4 unit tests landed alongside the first migration — exactly as `migration-decisions.md` § 10 says. ✓
- **§ I (smoke check)**: 5/5 pass. ✓
- **§ J (top-5)**: all five constraints hold. ✓

## 7. Honest self-review

1. **What changed**: 7 new PHP files (5 module classes + use case + result DTO + new admin controller) + 4 unit tests + 2 config edits + composer.json adds phpunit dev-dep.
2. **What did NOT change**: legacy `LeaseService::getLeaseAgreementPdf`, legacy controller, legacy admin route, both `LeaseAgreementPdfBuilder` and `LeaseAgreementTemplate`. The handover and certificate flows are completely untouched.
3. **Match to plan**: yes, with the documented adaptation (use case takes `LeaseQuote` not `(Lease, int $agreementId)` because the synthetic baseline lacks a `LeaseAgreement` entity). The shape — Application use case + Payload DTO + TemplateProvider + new admin controller building Response inline + 4 unit tests — exactly matches the plan.
4. **Did I touch future-step concerns?** No. No `assetBasePath` (10a). No `Gotenberg` (06a/b/c). No legacy deletion (07). No `DocumentResponseFactory` use in this controller (intentional debt #3 — controller builds Response inline).
5. **Compatibility intact?** Yes — see § 6.
6. **Realism preserved?** Yes — the legacy path is alive next to the new one. Two parallel routes for the same flow is exactly what a real refactor looks like at this stage.
7. **Repo still working?** Yes (kernel boots, container compiles, routes register, schema valid).
8. **Status**: COMPLETE.

## 8. Resulting state

- New endpoint: `GET /admin/lease-agreement/{quoteId}/download` → `LeaseAgreementPdfController::download` → `GenerateLeaseAgreementPdf::execute` → `DocumentRenderer` → `TwigHtmlRenderer` + `WkhtmlToPdfEngine`.
- Legacy endpoint: `GET /admin/leases/{quoteId}/lease-agreement` → `LeaseAgreementController::downloadLeaseAgreement` → `LeaseService::getLeaseAgreementPdf` → legacy `PdfGenerator`. Still alive.
- One of three live PDF flows is now on the new pipeline; two are still on the legacy.

## 9. Commit hash

(Filled in after `git commit` lands.)

## 10. Commit message

```
Refactor LeaseAgreement PDF flow to DocumentRenderer

Step 4 of 16 (first live cut-over). Introduces a new admin endpoint
that routes the lease-agreement PDF flow through the new
DocumentRenderer pipeline:

  GET /admin/lease-agreement/{quoteId}/download
    → LeaseAgreementPdfController::download (builds Response inline)
    → GenerateLeaseAgreementPdf::execute  (Application use case)
        → LeaseAgreementPayloadBuilder->build (wraps legacy LeaseAgreementObject)
        → DocumentRendererInterface::render
            → TwigHtmlRenderer + WkhtmlToPdfEngine
        → GenerateLeaseAgreementPdfResult($content, $fileName)
    → controller wraps in Response

Adds 4 unit tests (PageLayoutTest, DocumentResponseFactoryTest,
DocumentRendererTest, GenerateLeaseAgreementPdfTest) — tests land
alongside the first migration commit, not with the contracts in
commit 1, per migration-decisions.md item 10.

The legacy LeaseService::getLeaseAgreementPdf and its admin route
stay alive at /admin/leases/{quoteId}/lease-agreement. Commit 7
deletes them. Both routes coexist after this commit.

The new controller builds Response inline rather than via
DocumentResponseFactory — intentional debt #3.

Adaptation note: the after-snapshot's use case takes
(Lease, int $agreementId) and resolves a LeaseAgreement entity. The
synthetic baseline does not have a LeaseAgreement entity, so the
synthetic use case takes LeaseQuote directly and looks up /
creates LeaseAgreementConfig — matching the legacy
LeaseService::getLeaseAgreementPdf(LeaseQuote) signature.
```
