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
| 03 | Commit 03 | `ab6b058` | additive (WkhtmlToPdfEngine + services.yaml wiring) | yes | preserved (§ A–J all green) | exact match — byte-identical wkhtmltopdf invocation when callers use `PageLayout::default()` |
| 04 | Commit 04 | `1136476` | migration (first cut-over) + tests | yes | preserved (§ A–J all green; both legacy + new routes coexist) | adapted — use case takes `LeaseQuote` instead of after-snapshot's `(Lease, int $agreementId)` because synthetic baseline lacks a `LeaseAgreement` entity. Migration shape preserved. |
| 05 | Commit 05 | `ca0b8f3` | migration (second cut-over) | yes | preserved (§ A–J all green; email seam intact, route URL unchanged, `generate(): string` preserved) | exact match — wrapper API stable, internals rewired, intentional debt #6 honoured |
| 06a | Commit 06a | `5c7768e` | additive (Gotenberg client + remote engine + explicit alias) | yes | preserved (all behavioural; alias keeps WkhtmlToPdfEngine active) | exact match |
| 06b | Commit 06b | `365490d` | additive switch (ConfigurablePdfEngine + alias flip + PDF_ENGINE) | yes | preserved (default 'wkhtmltopdf' falls through match default; output byte-identical to 06a) | exact match |
| 06c | Commit 06c | `16f8e00` | runtime (api-gotenberg dev container) | yes | preserved (no code change; container unused unless caller flips env var) | exact match |
| 07 | Commit 07 | `ed80e84` | cleanup (8 deletions: 4 wrappers + 2 builders + god service + legacy controller) | yes | preserved (handover unchanged, email seam intact, certificate flow keeps using legacy PdfGenerator until commit 13) | divergence #1 — 5 legacy classes deferred to commit 13 |
| 08 | Commit 08 | `a8aabe3` | hardening (test-only — audit fixes were preemptively in place) | yes | preserved | reduced — see step-08 note |
| 09 | Commit 09 | `e269009` | cleanup (TemplateRegistry/Interface + createInlineResponse) | yes | preserved | exact match |
| 10a | Commit 10a | `48ce19e` | additive (assetBasePath plumbing + binaries; no template changes) | yes | preserved (templates unchanged → wkhtml byte-identical) | exact match |
| 10b | Commit 10b | `ce97bd0` | asset (template substitution: agreement + handover) | yes | preserved (default PDF_ASSET_BASE_PATH gives byte-identical-equivalent wkhtml output) | exact match |
| 11 | Commit 11 | `e8e238a` | runtime (nginx /_pdf-assets/ + .env.dist gotenberg flip hint) | yes | preserved (default rendering unchanged) | exact match |
| 12 | Commit 12 | `e255a0c` | docs (component documentation) | yes | preserved | exact match |
| 13 | Commit 13 | `<HASH-13>` | migration (third caller) + deferred deletions + certificate template substitution | yes | preserved (all 7 must-stay-ugly survivors intact) | exact match — closes divergence #1 |

## Status

- **Plan size**: 16 commits.
- **Executed**: 16 / 16. **Step 1.5 EXECUTION COMPLETE.**
- **Working code at every commit**: yes.

See `docs/execution/final-execution-review.md` for the post-execution audit.

## Per-step note files

- `docs/execution/notes/step-XX.md` — one detailed note per executed
  commit, structured per `docs/refactor/step-execution-template.md`.

## Final review

Written at the end of execution: `docs/execution/final-execution-review.md`.
Currently a placeholder.
