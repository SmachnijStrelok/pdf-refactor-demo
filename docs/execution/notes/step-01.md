# Step 01 — Introduce shared Document rendering contracts and DTOs

## 1. Planned goal

Establish the target shape (three contracts, ports & adapters, DTOs,
exceptions, the `DocumentRenderer` orchestrator,
`DocumentResponseFactory`, plus the speculative
`TemplateRegistry`/`TemplateRegistryInterface` that will be deleted in
commit 9) without coupling it to anything. Per
`docs/refactor/refactor-plan.md` § D commit 01.

## 2. Actual changes made

15 new files under `src/Component/Document/`. No edits to anything
existing.

## 3. Files / directories changed

```
Created:   src/Component/Document/Contract/DocumentRendererInterface.php
           src/Component/Document/Contract/HtmlRendererInterface.php
           src/Component/Document/Contract/PdfEngineInterface.php
           src/Component/Document/Contract/TemplateRegistryInterface.php
           src/Component/Document/Dto/GeneratedDocument.php
           src/Component/Document/Dto/PageLayout.php
           src/Component/Document/Dto/RenderDocumentRequest.php
           src/Component/Document/Dto/RenderedHtml.php
           src/Component/Document/Dto/TemplateDefinition.php
           src/Component/Document/Exception/DocumentRenderException.php
           src/Component/Document/Exception/PdfEngineException.php
           src/Component/Document/Exception/TemplateNotFoundException.php
           src/Component/Document/Service/DocumentRenderer.php
           src/Component/Document/Service/DocumentResponseFactory.php
           src/Component/Document/Template/TemplateRegistry.php

Edited:    (none)

Deleted:   (none)
```

## 4. What was intentionally not changed

- The legacy `App\Component\PdfGenerator\*` namespace — still the
  active PDF rendering path. `PdfGenerator`, `TwigRenderService`,
  the four `Pdf/*Template` wrappers, both Service builders, all
  `Object/*` view classes — untouched.
- The three caller services (`LeaseService`,
  `DeliveryHandoverPdfService`, `DriverCertificateService`) and their
  controllers — untouched.
- `config/services.yaml` — no edits. The new component is picked up
  by the existing `App\:` resource glob; no explicit wiring needed
  (yet).
- All Twig templates, all infrastructure config (`docker-compose.yml`,
  `php/Dockerfile`, `nginx-fleetbase.conf`, `helm-values.yaml`),
  `.env*` — untouched.

The plan said `Template/{TemplateRegistry, TemplateRegistryInterface}.php`
but the chronicle's commit 9 deletion list says
`Contract/TemplateRegistryInterface.php` + `Template/TemplateRegistry.php`.
I followed the chronicle's location: the interface goes in `Contract/`
(matches the convention of the other 3 contracts), the implementation
goes in `Template/`. The plan is silently corrected in execution; no
behavioural change.

## 5. Verification performed

All seven checks pass:

1. `find src/Component/Document -name '*.php' | wc -l` → **15** (expected 15).
2. `find src -name '*.php' -exec php -l {} \;` → no syntax errors.
3. `composer dump-autoload` → succeeds.
4. `APP_ENV=prod APP_DEBUG=0 bin/console --version` → `Symfony 6.4.36`.
5. `grep -rE 'App\\Component\\Document' src/Module src/Service src/Controller` → **0 matches** (zero callers wired).
6. `bin/console debug:router | grep -cE 'admin_(lease_agreement|delivery_handover|driver_certificate)_download'` → **3** (baseline routes preserved).
7. `bin/console debug:container 'App\Component\Document\Service\DocumentRenderer'` → resolves; `App\Component\Document\Contract\DocumentRendererInterface` listed as a "Usages" back-reference (autowiring registered the alias). Construction is lazy — the missing `HtmlRendererInterface`/`PdfEngineInterface` implementations would fail only if someone actually instantiated `DocumentRenderer`, which no caller does.

## 6. Compatibility check

Walked `docs/refactor/compatibility-checklist.md`:

- **§ A (routes)**: 3 admin routes registered. ✓
- **§ B (pinned signatures)**: `DeliveryHandoverPdfService::getResponse / generate / buildFileName` and `DeliveryHandoverEmailService::prepareAttachments` — untouched. ✓
- **§ C (config)**: `pdf.binary` and `pdf.enable_xvfb` parameters present; no new parameters introduced. ✓
- **§ D (asset mode, commits 1–10a)**: every template still has its baseline asset references (`fonts.googleapis.com`, `cdn.fleetbase.io`, `file:///app/src/Resources`). ✓
- **§ E (PDF mode)**: `App\Component\PdfGenerator\PdfGenerator::generate(...)` is still the only render path; new component is dead code on disk. ✓
- **§ F (templates)**: `src/Resources/pdf-template/` unchanged. ✓
- **§ G (runtime)**: docker, nginx, helm — untouched. ✓
- **§ H (tests)**: no tests landing this commit (per plan, tests arrive at commit 4). ✓
- **§ I (smoke check)**: 5/5 pass. ✓
- **§ J (top-5)**: all five constraints hold. ✓

## 7. Honest self-review

1. **What changed**: 15 new PHP files under a new namespace `App\Component\Document`. Pure additions to the autoloader graph.
2. **What did NOT change**: every legacy code path. Every existing route serves the legacy stack.
3. **Match to plan**: yes, with one minor location correction — `TemplateRegistryInterface` lives in `Contract/` not `Template/` (chronicle-faithful; the plan had a typo).
4. **Did I touch future-step concerns?** No. No `TwigHtmlRenderer` (commit 02). No `WkhtmlToPdfEngine` (commit 03). No callers rewired. No engine selection. No assets.
5. **Compatibility intact for this stage?** Yes — see § 6.
6. **Realism preserved?** Yes — the speculative `TemplateRegistry` lands here as ordinary-looking code, not flagged. The article will tell the "speculative API → deletion" story when commit 9 lands.
7. **Repo still working?** Yes (commands 2–7 above).
8. **Status**: COMPLETE.

## 8. Resulting state

Project boots. Old PDF flows still go through legacy `PdfGenerator`.
The new `App\Component\Document` namespace is on disk as 15 files
with **zero callers**. The component can be reviewed in isolation
without reading any production caller code.

## 9. Commit hash

(To be filled in after `git commit` lands; recorded in
`docs/execution/execution-log.md`.)

## 10. Commit message

```
Introduce shared Document rendering contracts and DTOs

Step 1 of 16 in the synthetic PDF refactor case study. Adds the new
App\Component\Document namespace with three contracts
(DocumentRendererInterface, HtmlRendererInterface, PdfEngineInterface),
five DTOs (RenderDocumentRequest, TemplateDefinition, PageLayout,
RenderedHtml, GeneratedDocument), three exception classes, the
DocumentRenderer orchestrator, the DocumentResponseFactory (with both
download- and inline-disposition variants), and the speculative
TemplateRegistry/Interface (deleted later in commit 9 — see
docs/refactor/refactor-plan.md § F divergence #1).

Zero callers wired. Legacy App\Component\PdfGenerator is the only
active PDF render path.
```
