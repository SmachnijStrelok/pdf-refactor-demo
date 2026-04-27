# Article handoff package

Source material for the future technical article about the
synthetic PDF refactor case study. Created in Step 1.6.

This package is **not** the article. It's the briefing material a
future writing session can use to draft the article without
rediscovering the case from scratch.

## What kind of article this supports

A practical, commit-by-commit Symfony refactor case study about
untangling a five-year-old PDF subsystem in 16 atomic commits. The
article is grounded in the synthetic repo at the project root; every
claim is supposed to be quotable from a real commit, file path, or
grep target.

The article is **not**:

- a clean-architecture sermon,
- a Symfony tutorial,
- a Gotenberg tutorial,
- a DDD article,
- a triumphant rewrite story.

## Where to inspect the synthetic repo

The synthetic repo IS this repo. Key surfaces for the article:

```
docs/baseline-notes.md                    # Step 1.3 scope contract
docs/preserved-smells.md                  # 11 smells with grep evidence
docs/known-simplifications.md             # what was reduced and why
docs/refactor/refactor-plan.md            # the 16-commit plan, sections A–F
docs/refactor/commit-sequence.md          # operational view per commit
docs/refactor/compatibility-checklist.md  # invariants + 5-cmd smoke check
docs/execution/execution-log.md           # one-line-per-commit chronicle
docs/execution/final-execution-review.md  # post-execution audit
docs/execution/notes/step-XX.md           # 16 step notes (one per commit)
docs/components/document.md               # new component description
docs/components/pdf_generator.md          # legacy notice
git log --oneline 4fb9759..HEAD           # the 16-commit chain + scaffolding
```

## Files in this package

| File | Purpose |
|---|---|
| `01-article-scope.md` | what the article IS / IS NOT, audience, focus |
| `02-storyline.md` | the engineering narrative — backbone of the future article |
| `03-timeline.md` | stage-by-stage timeline, all 16 plan commits |
| `04-strongest-commits.md` | 10 commit anchors for code examples |
| `05-code-example-index.md` | code-example map (5 buckets, 18 examples) |
| `06-architecture-lessons.md` | 10 lessons, each grounded in commits |
| `07-tradeoffs-and-leftovers.md` | 7 intentional debt items + 3 execution compromises |
| `08-article-outline.md` | 12-section article structure with code-block budget |
| `09-do-not-overclaim.md` | guardrail on what claims the repo supports |
| `10-paste-into-new-chat.md` | compact ~800-token briefing for a fresh chat |

## Reading order

For a fresh writer:

1. **`02-storyline.md`** first — get the case in one read.
2. **`07-tradeoffs-and-leftovers.md`** second — get the
   honesty constraints before drafting anything.
3. **`04-strongest-commits.md`** + **`05-code-example-index.md`**
   — pick the commit anchors and code examples to quote.
4. **`08-article-outline.md`** — the structure to fill in.
5. **`06-architecture-lessons.md`** — the lessons to thread
   through the prose.
6. **`09-do-not-overclaim.md`** — the final pass before
   submission.

For a fresh AI session: paste **`10-paste-into-new-chat.md`**.

## Most important files

The five most load-bearing in this package:

1. **`07-tradeoffs-and-leftovers.md`** — without this, the article
   sounds fake.
2. **`02-storyline.md`** — the narrative arc.
3. **`05-code-example-index.md`** — concrete code references for
   examples.
4. **`09-do-not-overclaim.md`** — protects against drift.
5. **`10-paste-into-new-chat.md`** — the portable handoff.

## Strongest commit anchors

Used across multiple files in this package:

| Hash | Title | Why it matters |
|---|---|---|
| `2b43e93` | Plan 01 — contracts + DTOs | architecture pass landing as code |
| `f16de0f` | Plan 04 — first cut-over | new code in production, old still alive |
| `b1b629b` | Plan 05 — handover wrapper | stable-API across email seam |
| `e3b0203` | Plan 06b — `ConfigurablePdfEngine` | default-off dispatch |
| `12f2cc2` | Plan 07 — 8-file deletion | the consequence-bearing commit |
| `4501aeb` | Plan 09 — `TemplateRegistry` delete | speculative-API prune |
| `3b99f4c` | Plan 10b — `{{ assetBasePath }}` | template portability |
| `8b00246` | Plan 11 — nginx + .env hint | runtime/ops boundary |
| `7ca2eca` | Plan 13 — final cut-over | no Payload DTO; deferred deletions |

## Status

Step 1.6 — **COMPLETE**.
