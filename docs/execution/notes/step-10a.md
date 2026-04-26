# Step 10a — Introduce `PDF_ASSET_BASE_PATH` indirection (no template changes)

## 1. Planned goal

Add the env var, parameter, font/logo binaries, and thread `assetBasePath`
through both `*TemplateProvider` constructors and into `templateVariables`.
**No Twig template touches.**

## 2. Actual changes made

```
Created:   src/Resources/fonts/{lato,inter,roboto-flex,caveat}/*.woff2 (synthetic)
           src/Resources/images/fleetbase-logo.png (synthetic)

Edited:    config/services.yaml
            (+pdf.asset_base_path parameter, +env(PDF_ASSET_BASE_PATH) default,
             +$pdfAssetBasePath arg on both *TemplateProviders)
           .env.dist, .env (+PDF_ASSET_BASE_PATH=file:///app/src/Resources)
           src/Module/LeaseAgreement/Document/Template/LeaseAgreementTemplateProvider.php
            (+$pdfAssetBasePath ctor arg, +getAssetBasePath())
           src/Module/LeaseHandover/Service/Document/DeliveryHandoverTemplateProvider.php
            (+$pdfAssetBasePath ctor arg, +getAssetBasePath())
           src/Module/LeaseAgreement/Application/GenerateLeaseAgreementPdf/GenerateLeaseAgreementPdf.php
            (+'assetBasePath' => $templateProvider->getAssetBasePath() merged into templateVariables)
           src/Module/LeaseHandover/Service/Admin/DeliveryHandoverPdfService.php
            (+same in private generateDocument())
```

## 3. What was intentionally not changed

**Twig templates** — `lease-agreement.html.twig`,
`base-delivery-handover.html.twig`, `driver-certificate.html.twig`,
the handover partials. They still hard-code
`https://fonts.googleapis.com/...`, `https://cdn.fleetbase.io/...`,
and `file:///app/src/Resources/...`. The new `assetBasePath`
variable is in the templateVariables array but **no template uses
it yet**. Falls in commit 10b.

## 4. Verification performed

- `php -l` clean.
- `cache:warmup` succeeds.
- `bin/console debug:container 'LeaseAgreementTemplateProvider' --show-arguments`
  shows kernel root dir + `env(PDF_ASSET_BASE_PATH)` env hash.
- `find src/Resources/{fonts,images} -type f | wc -l` → 7.
- `grep -rnF 'fonts.googleapis.com' src/Resources/pdf-template/` → 3 (unchanged).
- `grep -rnF 'cdn.fleetbase.io' src/Resources/pdf-template/` → 2 (unchanged).
- `grep -rnF 'file:///app/src/Resources' src/Resources/pdf-template/` → 5 (unchanged).

## 5. Compatibility check

- Templates unchanged → wkhtmltopdf rendering byte-identical to pre-10a. ✓
- All sections green.

## 6. Honest self-review

1. **What changed**: 7 binary files + 4 PHP edits + 1 yaml + 2 env files.
2. **What did NOT change**: any Twig template; any test result; any runtime behaviour.
3. **Match to plan**: exact (this is the deliberate split — plumbing only).
4. **Status**: COMPLETE.

## 7. Resulting state

`assetBasePath` is wired end-to-end but no template renders against it.
Default rendering byte-identical to pre-10a. The next commit (10b)
substitutes the template references.

## 8. Commit hash

(Filled after commit lands.)

## 9. Commit message

```
Introduce PDF_ASSET_BASE_PATH indirection (no template changes)

Step 10a of 16 (Phase 6, atomicity split first half). Adds
PDF_ASSET_BASE_PATH env var + pdf.asset_base_path Symfony parameter
(default 'file:///app/src/Resources' for byte-identical wkhtmltopdf
rendering). Threads $pdfAssetBasePath through both
LeaseAgreementTemplateProvider and DeliveryHandoverTemplateProvider
constructors; adds 'assetBasePath' => $templateProvider->getAssetBasePath()
to the templateVariables in the use case and the handover service.

Commits the synthetic font + logo binaries under src/Resources/
{fonts,images}/.

Twig templates are NOT touched in this commit. They still hard-code
their baseline asset references; the new templateVariables key is
unused by Twig until commit 10b. The split keeps revertability cheap
on the higher-risk template substitution.
```
