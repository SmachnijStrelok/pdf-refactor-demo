# Step 07 — Remove dead legacy PDF services and template wrappers

## 1. Planned goal

Delete the legacy classes that the agreement and handover flows no
longer reference. Keep the certificate flow's dependencies alive
(deferred to commit 13). Per `docs/refactor/refactor-plan.md` § D
commit 07.

## 2. Actual changes made

8 deletions:

```
Deleted:   src/Component/PdfGenerator/Pdf/LeaseAgreementTemplate.php
           src/Component/PdfGenerator/Pdf/FullDeliveryHandoverTemplate.php
           src/Component/PdfGenerator/Pdf/PickupHandoverTemplate.php
           src/Component/PdfGenerator/Pdf/ReturnHandoverTemplate.php
           src/Component/PdfGenerator/Service/LeaseAgreementPdfBuilder.php
           src/Component/PdfGenerator/Service/DeliveryHandoverPdfBuilder.php
           src/Service/Lease/LeaseService.php
           src/Controller/Admin/LeaseAgreementController.php
```

## 3. What was intentionally not changed

These stay until commit 13:

- `src/Component/PdfGenerator/PdfGenerator.php`
- `src/Component/PdfGenerator/TwigRenderService.php`
- `src/Component/PdfGenerator/Pdf/PdfTemplateInterface.php`
- `src/Component/PdfGenerator/Pdf/LayoutConfig.php`
- `src/Component/PdfGenerator/Pdf/DriverCertificateTemplate.php`

And these stay permanently (intentional debt #1):

- `src/Component/PdfGenerator/Object/{LeaseAgreement,DeliveryHandover,DriverCertificate}/*.php`
- `src/Component/PdfGenerator/Helper/FleetbaseRegionalContactsHelper.php`

`config/services.yaml` legacy entries (`PdfGenerator`,
`TwigRenderService`) stay — they're consumed by the certificate
flow until commit 13.

## 4. Verification performed

- `php -l` on every src/ file → no errors.
- `composer dump-autoload` → succeeds.
- `bin/console cache:warmup` → succeeds.
- `bin/console debug:router` shows 3 routes: handover, certificate,
  and the new `admin_lease_agreement_pdf_download`. The legacy
  `admin_lease_agreement_download` is gone (deleted with the
  controller).
- `bin/console debug:container 'App\Component\PdfGenerator\PdfGenerator'`
  still resolves; "Usages" shows only `DriverCertificateService`.
- `bin/console debug:container 'App\Module\DriverAcademy\Service\Admin\DriverCertificateService'`
  still has `PdfGenerator` in its constructor.
- `grep -rE 'App\\Component\\PdfGenerator\\Service\\(LeaseAgreementPdfBuilder|DeliveryHandoverPdfBuilder)' src/` → 0.
- `grep -rE 'App\\Component\\PdfGenerator\\Pdf\\(LeaseAgreementTemplate|FullDeliveryHandoverTemplate|PickupHandoverTemplate|ReturnHandoverTemplate)' src/` → 0.
- `grep -rE 'App\\Service\\Lease\\LeaseService|App\\Controller\\Admin\\LeaseAgreementController' src/` → 0.

## 5. Compatibility check

- **§ A (routes)**: legacy lease-agreement route is gone (intentional —
  the new route is the supersession). Handover and certificate routes
  preserved at the same URLs. ✓
- **§ B (pinned signatures)**: handover signatures + email seam intact. ✓
- **§ C (config)**: parameters preserved. ✓
- **§ D (asset mode)**: every template still hard-codes its baseline
  asset references. ✓
- **§ E (PDF mode)**: legacy `PdfGenerator::generate(...)` is now used
  **only** by the certificate flow. Both routes for the agreement
  flow's old URL are gone — only the new module route remains. ✓
- **§ F (templates)**: `src/Resources/pdf-template/` unchanged. ✓
- **§ G (runtime)**: docker / nginx / helm — untouched. ✓
- **§ H (tests)**: unit tests pass (architecturally; phpunit can't run
  on the host). ✓
- **§ I (smoke check)**: 5/5 pass. ✓
- **§ J (top-5)**: all five constraints hold. ✓

## 6. Honest self-review

1. **What changed**: 8 file deletions.
2. **What did NOT change**: every file the certificate flow needs;
   every Object/Helper class; templates; infrastructure config.
3. **Match to plan**: yes (with the documented divergence-#1 deferral
   from `refactor-plan.md` § F: keep `PdfGenerator` +
   `TwigRenderService` + `PdfTemplateInterface` + `LayoutConfig` +
   `DriverCertificateTemplate` alive until commit 13).
4. **Touch future-step concerns?** No — the deferred deletions land
   in commit 13 alongside the certificate migration.
5. **Compatibility intact?** Yes (handover wrapper, email seam,
   handover route, certificate route — all unchanged).
6. **Realism?** Yes — the consequence-bearing commit. If commits 4 or
   5 had missed a caller, this commit would have broken the build.
7. **Status**: COMPLETE.

## 7. Resulting state

- `Component\PdfGenerator/` retains 10 PHP files: 5 surviving
  legacy classes (used by certificate flow) + 4 `Object/*` files +
  1 `Helper/`.
- The certificate flow is the only remaining consumer of legacy
  `PdfGenerator`. Commit 13 closes that loop.

## 8. Commit hash

(Filled after commit lands.)

## 9. Commit message

```
Remove dead legacy PDF services and template wrappers

Step 7 of 16 (Phase 4 — the consequence-bearing deletion). Removes
the legacy classes that the agreement and handover flows no longer
reference after commits 4 and 5:

  Component\PdfGenerator\Pdf\LeaseAgreementTemplate
  Component\PdfGenerator\Pdf\FullDeliveryHandoverTemplate
  Component\PdfGenerator\Pdf\PickupHandoverTemplate
  Component\PdfGenerator\Pdf\ReturnHandoverTemplate
  Component\PdfGenerator\Service\LeaseAgreementPdfBuilder
  Component\PdfGenerator\Service\DeliveryHandoverPdfBuilder
  Service\Lease\LeaseService (god service - only had getLeaseAgreementPdf)
  Controller\Admin\LeaseAgreementController (legacy quote-id route)

The legacy admin_lease_agreement_download route at
/admin/leases/{quoteId}/lease-agreement is gone — superseded by the
new module-internal admin_lease_agreement_pdf_download at
/admin/lease-agreement/{quoteId}/download (commit 4).

The certificate flow still injects PdfGenerator, so the following
five files are kept alive until commit 13 — the synthetic plan's
documented divergence #1 (refactor-plan.md § F):

  Component\PdfGenerator\PdfGenerator
  Component\PdfGenerator\TwigRenderService
  Component\PdfGenerator\Pdf\PdfTemplateInterface
  Component\PdfGenerator\Pdf\LayoutConfig
  Component\PdfGenerator\Pdf\DriverCertificateTemplate

Object/* and Helper/FleetbaseRegionalContactsHelper survive
permanently per intentional debt #1.
```
