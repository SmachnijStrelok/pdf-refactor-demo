# Step 02 — Add `TwigHtmlRenderer` behind `HtmlRendererInterface`

## 1. Planned goal

Implement `HtmlRendererInterface` mirroring `TwigRenderService::renderTemplate`
semantics, with a per-`templateDirectory` `Twig\Environment` cache. Per
`docs/refactor/refactor-plan.md` § D commit 02.

## 2. Actual changes made

1. **New**: `src/Component/Document/Html/TwigHtmlRenderer.php`.
2. **Edited**: `src/Component/Document/Exception/DocumentRenderException.php`
   — `fromTwigError(...)` factory updated from 1-arg `(Throwable $previous)`
   to 2-arg `(string $templateName, Throwable $previous)` to match the
   call site in `TwigHtmlRenderer::render(...)`.

## 3. Files / directories changed

```
Created:   src/Component/Document/Html/TwigHtmlRenderer.php

Edited:    src/Component/Document/Exception/DocumentRenderException.php

Deleted:   (none)
```

## 4. What was intentionally not changed

- The legacy `App\Component\PdfGenerator\TwigRenderService` — still
  the active HTML renderer. Both renderers now coexist; only the
  legacy one is referenced by callers.
- `config/services.yaml` — Symfony autowiring picks up the new class
  automatically; no explicit wiring needed.
- All callers — none touched.

## 5. Verification performed

- `php -l` on every src/ file → no errors.
- `composer dump-autoload` → succeeds.
- `bin/console debug:container 'App\Component\Document\Html\TwigHtmlRenderer'`
  → resolves with `Autowired: yes`.
- `bin/console debug:container 'App\Component\PdfGenerator\TwigRenderService'`
  → still resolves (legacy renderer alive).
- `bin/console debug:container 'App\Component\Document\Contract\HtmlRendererInterface'`
  → now auto-aliased to `TwigHtmlRenderer` (the only implementer).
- `bin/console debug:router` → 3 admin routes still registered.

## 6. Compatibility check

- **§ A (routes)**: 3 admin routes preserved. ✓
- **§ B (pinned signatures)**: untouched. ✓
- **§ C (config)**: no parameter changes. ✓
- **§ D (asset mode, commits 1–10a)**: every template still hard-coded. ✓
- **§ E (PDF mode)**: legacy `PdfGenerator::generate(...)` still the only PDF render path. ✓
- **§ F (templates)**: `src/Resources/pdf-template/` unchanged. ✓
- **§ G (runtime)**: docker / nginx / helm — untouched. ✓
- **§ H (tests)**: no tests landing this commit. ✓
- **§ I (smoke check)**: 5/5 pass. ✓
- **§ J (top-5)**: all five constraints hold. ✓

## 7. Honest self-review

1. **What changed**: 1 new file (`TwigHtmlRenderer`) + 1 edit (refining
   `DocumentRenderException::fromTwigError` to take both the template
   name and the previous exception, matching the renderer's call site).
2. **What did NOT change**: every legacy code path; every existing
   route still serves the legacy stack.
3. **Match to plan**: yes. The exception-factory edit is a justified
   commit-02 addition: the architecture-pass stub from commit 01 had
   a 1-arg signature; the first real consumer (TwigHtmlRenderer)
   needs 2 args because the template name is informative for error
   messages. Keeping both edits in this commit (rather than amending
   commit 01) is the correct git hygiene per CLAUDE.md "prefer to
   create a new commit rather than amending".
4. **Did I touch future-step concerns?** No. No `WkhtmlToPdfEngine`
   (commit 03). No callers rewired.
5. **Compatibility intact?** Yes — see § 6.
6. **Realism preserved?** Yes — the architecture-pass-then-implementation
   shape is visible: commit 01 added a 1-arg stub, commit 02 needed
   2 args at the first real call site, commit 02 refined the stub.
7. **Repo still working?** Yes.
8. **Status**: COMPLETE.

## 8. Resulting state

Two parallel HTML renderers exist. `TwigHtmlRenderer` is reachable
through `HtmlRendererInterface`; legacy `TwigRenderService` is still
the only one any caller uses. The new pipeline still cannot render
PDFs because no `PdfEngineInterface` implementer exists yet (commit
03 fills that).

## 9. Commit hash

(Filled in after `git commit` lands.)

## 10. Commit message

```
Add TwigHtmlRenderer behind HtmlRendererInterface

Step 2 of 16. Implements HtmlRendererInterface mirroring the legacy
TwigRenderService semantics (FilesystemLoader-backed Twig\Environment,
template name + variables in, rendered HTML out). Caches a Twig
environment per templateDirectory so templates from different modules
don't share loader state.

Also refines DocumentRenderException::fromTwigError() from
(Throwable $previous) to (string $templateName, Throwable $previous)
— the architecture-pass stub from commit 01 didn't carry the template
name, but the renderer's call site has it and it's informative for
error messages.

Zero callers wired. The legacy App\Component\PdfGenerator\TwigRenderService
is still the only HTML renderer any caller uses.
```
