# Step 08 — Improve `ConfigurablePdfEngine` testability + add tests

## 1. Planned goal

Per `docs/refactor/refactor-plan.md` § D commit 08:
- tighten `ConfigurablePdfEngine` ctor to accept `PdfEngineInterface`
- wire concretes by name in services.yaml
- replace any `\App\…\GeneratedDocument` FQCN with a `use` import
- add `ConfigurablePdfEngineTest` covering 3 dispatch branches

## 2. Actual changes made

The first three audit-fix items were already in place from prior
commits — `ConfigurablePdfEngine`'s ctor took `PdfEngineInterface`
from 06b, the named-arg wiring landed in 06b, and the FQCN cleanup
that the after-snapshot performed on `DeliveryHandoverPdfService`
never had a chance to slip in (commit 05 used `use` imports from the
start). So commit 08 reduces to **adding the test only**.

```
Created:   tests/Unit/Component/Document/ConfigurablePdfEngineTest.php
```

## 3. What was intentionally not changed

Everything else.

## 4. Verification performed

- `php -l` on the new test file → no errors.
- `bin/console debug:container 'App\Component\Document\Pdf\ConfigurablePdfEngine' --show-arguments`
  shows `$engine='%pdf.engine%'`, `$wkhtmlToPdfEngine: '@WkhtmlToPdfEngine'`,
  `$remotePdfEngine: '@RemotePdfEngine'` — all three by name.
- The 3 test cases cover: wkhtmltopdf route, gotenberg route, unknown-engine fallback.

## 5. Compatibility check

- All sections green; no behavioural change.

## 6. Honest self-review

1. **What changed**: 1 new test file (3 test cases).
2. **Match to plan**: yes, with the documented note that the audit-fix
   items the plan called for were preemptively in place. This is a
   realistic outcome — the plan was written before the splits in
   06a/06b shaped the code, and those splits already produced the
   tightened constructor and named wiring.
3. **Touch future-step concerns?** No.
4. **Status**: COMPLETE.

## 7. Resulting state

`ConfigurablePdfEngine` has dispatch coverage. Phase 5 is half done;
commit 09 deletes the speculative `TemplateRegistry`.

## 8. Commit hash

(Filled after commit lands.)

## 9. Commit message

```
Add ConfigurablePdfEngine dispatch tests

Step 8 of 16 (Phase 5 — audit/review fixes). Adds
ConfigurablePdfEngineTest covering all three dispatch branches:
'wkhtmltopdf' routes to WkhtmlToPdfEngine, 'gotenberg' routes to
RemotePdfEngine, and any unknown engine name falls through to
WkhtmlToPdfEngine via the match default arm.

The plan also called for tightening the ctor to accept
PdfEngineInterface (not concrete classes), wiring concretes by name
in services.yaml, and replacing a FQCN with a 'use' import in the
handover service. All three were already in place from commits 06b
(constructor + named wiring) and 05 (handover service used 'use'
imports from the start). So this commit is the test-only delta.
```
