# Execution log — synthetic PDF refactor

Top-level chronological execution log for Step 1.5 of the case-study
workflow. Each row corresponds to one executed commit from the plan
in `docs/refactor/commit-sequence.md`. Rows are appended as commits
land.

The plan is **16 commits** (the chronicle's 13, with commit 6 split
into 6a/6b/6c and commit 10 split into 10a/10b — see
`docs/refactor/refactor-plan.md` § F).

## Log

| Step | Planned | Hash | Type | Working code? | Compatibility | Plan match |
|---|---|---|---|---|---|---|
| (none) | (baseline) | `4fb9759` | baseline | yes | n/a (Step 1.3) | n/a |
| (none) | (plan) | `88d2331` | plan | yes | n/a (Step 1.4) | n/a |
| (none) | (plan refine) | `87ec559` | plan | yes | n/a (Phase A of Step 1.5) | n/a |
| 01 | Commit 01 | `2b43e93` | additive (contracts/DTOs/orchestrator) | yes | preserved (§ A–J all green) | exact match (with `TemplateRegistryInterface` location corrected to `Contract/` — see step-01 note) |
| 02 | Commit 02 | `15fb977` | additive (TwigHtmlRenderer) | yes | preserved (§ A–J all green) | exact match + small refinement to `DocumentRenderException::fromTwigError` signature (architecture-pass stub → first call site) |
| 03 | Commit 03 | `<HASH-03>` | additive (WkhtmlToPdfEngine + services.yaml wiring) | yes | preserved (§ A–J all green) | exact match — byte-identical wkhtmltopdf invocation when callers use `PageLayout::default()` |

(rows appended below as Step 1.5 commits land)

## Status

- **Plan size**: 16 commits.
- **Executed**: 3 / 16.
- **Phase 1 (additive prep) complete**: new pipeline is fully wirable end-to-end; no caller wired yet.
- **Working code at every commit**: yes.

## Per-step note files

- `docs/execution/notes/step-XX.md` — one detailed note per executed
  commit, structured per `docs/refactor/step-execution-template.md`.

## Final review

Written at the end of execution: `docs/execution/final-execution-review.md`.
Currently a placeholder.
