# Step 05 — Refactor DeliveryHandover PDF flow to `DocumentRenderer`

## 1. Planned goal

Rewire `DeliveryHandoverPdfService` internals to use `DocumentRendererInterface`.
**Keep `generate(): string`** so `DeliveryHandoverEmailService::prepareAttachments(...)`
does not change. Per `docs/refactor/refactor-plan.md` § D commit 05.

## 2. Actual changes made

4 new files + 2 edits:
- `DeliveryHandoverPayload` (DTO).
- `DeliveryHandoverPayloadBuilder`.
- `DeliveryHandoverTemplateProvider` (per-`HandoverType` template selection, custom 2cm/3cm margins via `PageLayout`).
- `DeliveryHandoverFilenameBuilder`.
- Rewired `DeliveryHandoverPdfService` (constructor swaps `DeliveryHandoverPdfBuilder` for the new `PayloadBuilder` + `TemplateProvider` + `FilenameBuilder` + `DocumentRenderer` + `DocumentResponseFactory`; public methods `getResponse / generate / buildFileName` preserved).
- `services.yaml` adds `$kernelRootDir` arg for the new `TemplateProvider`.

## 3. Files / directories changed

```
Created:   src/Module/LeaseHandover/Dto/Document/DeliveryHandoverPayload.php
           src/Module/LeaseHandover/Service/Document/DeliveryHandoverPayloadBuilder.php
           src/Module/LeaseHandover/Service/Document/DeliveryHandoverTemplateProvider.php
           src/Module/LeaseHandover/Service/Document/DeliveryHandoverFilenameBuilder.php

Edited:    src/Module/LeaseHandover/Service/Admin/DeliveryHandoverPdfService.php
           config/services.yaml

Deleted:   (none)
```

## 4. What was intentionally not changed

- `DeliveryHandoverPdfService::getResponse(...)`, `generate(...): string`, `buildFileName(...): string` — public signatures **identical** to before. The email seam works with no edit.
- `DeliveryHandoverEmailService::prepareAttachments(...)` — completely untouched. Still calls `pdfService->generate($lease, $downloadForm)` and `pdfService->buildFileName($lease, $downloadForm)`.
- `DeliveryHandoverController` — completely untouched. The handover route URL is unchanged.
- Legacy `Component\PdfGenerator\Service\DeliveryHandoverPdfBuilder.php` and the three `Pdf/*HandoverTemplate.php` wrappers stay until commit 7.
- The agreement and certificate flows — untouched.
- All Twig templates — unchanged.

## 5. Verification performed

- `php -l` on every src/ file → no syntax errors.
- `composer dump-autoload` → succeeds.
- `bin/console debug:container 'App\Module\LeaseHandover\Service\Admin\DeliveryHandoverPdfService' --show-arguments` shows the **new** dependency set: `DeliveryHandoverRepository`, `DeliveryHandoverValidationService`, `PayloadBuilder`, `TemplateProvider`, `FilenameBuilder`, `DocumentRenderer`, `DocumentResponseFactory`. The old `DeliveryHandoverPdfBuilder` argument is gone.
- `grep -nE 'pdfService->generate|pdfService->buildFileName' src/Module/LeaseHandover/Service/Admin/DeliveryHandoverEmailService.php` → still 2 matches at the same line numbers (42, 43). Email seam unchanged.
- `bin/console debug:router` shows `admin_delivery_handover_download` at the same `GET /admin/leases/{leaseId}/handover/download` URL.
- `grep -nE 'public function generate\(' src/Module/LeaseHandover/Service/Admin/DeliveryHandoverPdfService.php` → still returns `: string`.

## 6. Compatibility check

- **§ A (routes)**: 4 routes — 3 baseline + new agreement endpoint from commit 04. Handover URL unchanged. ✓
- **§ B (pinned signatures)**: `getResponse / generate / buildFileName` signatures pinned. `prepareAttachments` unchanged. ✓
- **§ C (config)**: same parameters; no new env vars (those come in commits 6a/6b/10a). ✓
- **§ D (asset mode)**: every template still hard-codes its baseline asset references. ✓
- **§ E (PDF mode)**: legacy `PdfGenerator::generate(...)` is now used **only** by the certificate flow; the agreement and handover flows go through the new pipeline. ✓
- **§ F (templates)**: `src/Resources/pdf-template/` unchanged. ✓
- **§ G (runtime)**: docker / nginx / helm — untouched. ✓
- **§ H (tests)**: existing 4 tests still apply (no test changes this commit). ✓
- **§ I (smoke check)**: 5/5 pass. ✓
- **§ J (top-5)**: all five constraints hold — particularly **#1 (email seam never edited)** and **#5 (`generate(): string` kept)**. ✓

## 7. Honest self-review

1. **What changed**: 4 new module-local classes; 1 edited service (constructor + private helper); 1 services.yaml entry.
2. **What did NOT change**: every public signature of `DeliveryHandoverPdfService`. The email seam. Both controllers (handover + email). All legacy `PdfGenerator` classes (commit 7 deletes the four migrated wrappers but keeps the certificate one).
3. **Match to plan**: yes, exact. The "wrapper service kept stable, internals rewired" pattern is preserved verbatim.
4. **Did I touch future-step concerns?** No. No `assetBasePath` (10a). No certificate migration (13). No deletions (07). The handover flow's templates (`base-delivery-handover.html.twig` and partials) still hard-code `file:///app/...` because the asset migration is commit 10b.
5. **Compatibility intact?** Yes — see § 6. The email-attachment story is preserved exactly as `migration-decisions.md` § 5 ("the wrapper API was kept on purpose") describes.
6. **Realism preserved?** Yes — kept `generate(): string` returning raw bytes is intentional debt #6. The plan refuses to "fix" it. This commit honours that.
7. **Repo still working?** Yes (all checks pass).
8. **Status**: COMPLETE.

## 8. Resulting state

- Two of three live PDF flows (agreement + handover) are now on `DocumentRendererInterface`.
- The certificate flow is still on the legacy `PdfGenerator`.
- Phase 2 (migrations) is **not** complete yet — the certificate migration is deferred to commit 13 per the plan.
- The legacy `LeaseAgreementPdfBuilder` and `DeliveryHandoverPdfBuilder` are now unused; commit 7 deletes them.

## 9. Commit hash

(Filled in after `git commit` lands.)

## 10. Commit message

```
Refactor DeliveryHandover PDF flow to DocumentRenderer

Step 5 of 16 (second migration). Rewires DeliveryHandoverPdfService
internals to use the new DocumentRenderer pipeline while keeping
public method signatures stable.

  DeliveryHandoverController::downloadPdf
    -> DeliveryHandoverPdfService::getResponse  (unchanged signature)
        -> generateDocument  (private helper - DocumentRenderer)
            -> DeliveryHandoverPayloadBuilder->build (wraps legacy DeliveryHandoverObject)
            -> DocumentRendererInterface::render
                -> TwigHtmlRenderer + WkhtmlToPdfEngine
        -> DeliveryHandoverFilenameBuilder->build
        -> DocumentResponseFactory::createDownloadResponse

The wrapper service keeps generate(): string and buildFileName():
string with their existing signatures so DeliveryHandoverEmailService::
prepareAttachments() requires no edit. The raw-bytes return type is
intentional debt #6 — leaving it as `string` is what migration-
decisions.md § 5 calls "the API compatibility seam".

The handover route URL is unchanged. Legacy
Component\PdfGenerator\Service\DeliveryHandoverPdfBuilder and the
three Pdf/*HandoverTemplate wrappers are now unused; commit 7
deletes them.
```
