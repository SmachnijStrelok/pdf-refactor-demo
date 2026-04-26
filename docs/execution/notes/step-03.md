# Step 03 — Add `WkhtmlToPdfEngine` behind `PdfEngineInterface`

## 1. Planned goal

Adapter that wraps `mikehaertl\wkhtmlto\Pdf` with the byte-for-byte
identical invocation as the legacy `PdfGenerator::generate(...)` so
the new pipeline can render PDFs identically when wired
end-to-end. Per `docs/refactor/refactor-plan.md` § D commit 03.

## 2. Actual changes made

1. **New**: `src/Component/Document/Pdf/WkhtmlToPdfEngine.php`.
2. **Edited**: `config/services.yaml` — explicit service entry
   wiring `$binary: '%pdf.binary%'` and `$enableXvfb: '%pdf.enable_xvfb%'`
   (same parameters the legacy `PdfGenerator` consumes).

## 3. Files / directories changed

```
Created:   src/Component/Document/Pdf/WkhtmlToPdfEngine.php

Edited:    config/services.yaml

Deleted:   (none)
```

## 4. What was intentionally not changed

- The legacy `App\Component\PdfGenerator\PdfGenerator` and its
  service entry — still wired and consuming `$binary` /
  `$enableXvfb` from the same `pdf.binary` / `pdf.enable_xvfb`
  parameters. Both engines share the same env-var-derived params.
- All callers — none touched.
- All Twig templates, all infrastructure config — untouched.

## 5. Verification performed

- `php -l` on every src/ file → no errors.
- `composer dump-autoload` → succeeds.
- `bin/console debug:container 'App\Component\Document\Pdf\WkhtmlToPdfEngine' --show-arguments`
  → resolves with the two env-var-derived arguments (same hash IDs
  as the legacy `PdfGenerator`'s arguments — proving they share the
  same `pdf.binary` / `pdf.enable_xvfb` parameters).
- `bin/console debug:container 'App\Component\Document\Contract\PdfEngineInterface'`
  → now auto-aliased to `WkhtmlToPdfEngine` (the only implementer).
- `bin/console debug:container 'App\Component\PdfGenerator\PdfGenerator'`
  → still resolves; "Usages" still includes `DeliveryHandoverPdfBuilder`
  and the other two legacy callers.
- Byte-string preservation grep: both files contain
  `enable-local-file-access`, `--zoom 1.3`, and `'xvfbRunBinary' => '/usr/bin/xvfb-run'`.
  The new adapter parameterises `paperSize` and `orientation` via
  `PageLayout`; with `PageLayout::default()` the resulting wkhtmltopdf
  invocation string is byte-identical to the legacy hardcoded
  `'-s A4 -O Portrait --zoom 1.3'`.
- `bin/console debug:router` → 3 admin routes still registered.

## 6. Compatibility check

- **§ A (routes)**: 3 baseline admin routes preserved. ✓
- **§ B (pinned signatures)**: untouched. ✓
- **§ C (config)**: `pdf.binary` / `pdf.enable_xvfb` parameters
  still present (now consumed by both legacy and new engines). No
  new parameters introduced (those come in commits 6a/6b for the
  Gotenberg side). ✓
- **§ D (asset mode, commits 1–10a)**: every template still has its
  baseline asset references. ✓
- **§ E (PDF mode)**: legacy `PdfGenerator::generate(...)` is still
  the only PDF render path that any caller actually exercises. New
  `WkhtmlToPdfEngine` exists but no caller calls it yet. ✓
- **§ F (templates)**: `src/Resources/pdf-template/` unchanged. ✓
- **§ G (runtime)**: docker / nginx / helm — untouched. ✓
- **§ H (tests)**: no tests landing this commit (per plan, tests
  arrive at commit 4). ✓
- **§ I (smoke check)**: 5/5 pass. ✓
- **§ J (top-5)**: all five constraints hold. ✓

## 7. Honest self-review

1. **What changed**: 1 new adapter + 1 services.yaml entry.
2. **What did NOT change**: every legacy code path; every existing
   route still serves the legacy stack.
3. **Match to plan**: yes. The plan's "byte-for-byte identical"
   requirement is satisfied modulo the `PageLayout` parameterisation
   of paper size + orientation, which only differs from the legacy
   string when a caller passes a non-default `PageLayout` (and no
   caller does until commit 5, where the handover flow uses 2cm/3cm
   margins — unrelated to paper size or orientation).
4. **Did I touch future-step concerns?** No. No callers rewired
   (commit 04). No `RemotePdfEngine` (commit 06a). No
   `ConfigurablePdfEngine` (commit 06b). No `PDF_ENGINE` env var.
5. **Compatibility intact?** Yes — see § 6.
6. **Realism preserved?** Yes — the adapter copies the legacy
   wkhtmltopdf invocation including the `--zoom 1.3` and the xvfb-run
   path string. The "we wrote an adapter for the OLD engine first to
   prove byte-identity before flipping any caller" is preserved
   verbatim.
7. **Repo still working?** Yes.
8. **Status**: COMPLETE.

## 8. Resulting state

The new pipeline is **fully wirable end-to-end**:
`DocumentRenderer(TwigHtmlRenderer, WkhtmlToPdfEngine)` would
render PDFs byte-identically to the legacy flow if any caller asked
for it. **No caller asks for it yet.** Commit 04 is the first live
cut-over.

Two parallel PDF render paths exist on disk; the legacy one is the
only production path.

## 9. Commit hash

(Filled in after `git commit` lands.)

## 10. Commit message

```
Add WkhtmlToPdfEngine behind PdfEngineInterface

Step 3 of 16. PdfEngineInterface implementation that wraps
mikehaertl\wkhtmlto\Pdf with the byte-identical invocation as the
legacy App\Component\PdfGenerator\PdfGenerator: same --zoom 1.3, same
enable-local-file-access, same xvfb-run path. Paper size and
orientation are parameterised via PageLayout (PageLayout::default()
returns A4/Portrait, byte-identical to the legacy hardcoded string).

Wired in config/services.yaml from the same pdf.binary /
pdf.enable_xvfb parameters the legacy generator consumes.

After this commit the new pipeline is fully wirable end-to-end:
DocumentRenderer(TwigHtmlRenderer, WkhtmlToPdfEngine) would render
PDFs byte-identically to the legacy flow if any caller asked for it.
No caller asks for it yet. Phase 1 (additive prep) is complete; the
first live cut-over is commit 04.
```
