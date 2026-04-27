# 01 — Article scope

## What this article IS

A practical, commit-by-commit case study about safely untangling a
five-year-old PDF subsystem in a Symfony codebase, while keeping
working code at every commit.

The case is grounded in a synthetic Symfony 6.4 / PHP 8.3 project at
`~/projects/pdf-module-refactoring/synthetic-pdf-refactor-demo/`,
derived from a real production migration. The synthetic repo is the
article-facing source of truth — every claim quotable from a real
commit, real file path, or real grep target.

The article focuses on:

- moving from a tightly coupled "God component" to a thin shared
  rendering subsystem with a swappable engine, **without rewriting**
  the world;
- preserving public method signatures across migration boundaries
  even when callers are asymmetric;
- treating runtime/asset assumptions (CDN fonts, `file://` URLs,
  wkhtmltopdf in the PHP image) as **first-class refactor work**, not
  template noise;
- introducing a second engine (Gotenberg) **additively, default-off**,
  so the code change ships without the ops change;
- doing a deliberately uneven cleanup — some debt left in on purpose
  because the economics of removing it weren't worth it.

## What this article IS NOT

- **Not** a generic "clean architecture" sermon. There is no lecture
  about layers, ports, hexagons, or onion diagrams as theory.
- **Not** a Symfony tutorial. The reader is assumed to know
  controllers, services, DI, and basic Twig.
- **Not** a Gotenberg tutorial. Gotenberg is one engine swapped in;
  its API is mentioned only at the level of the multipart POST.
- **Not** a DDD article. The repo uses module-shaped folders (Domain
  / Application / Infrastructure) where that helps, and bypasses them
  where it doesn't. The article doesn't argue for DDD.
- **Not** a triumphant "before / after" rewrite story. The final
  state has named, documented, intentional ugliness.

## Intended audience

Mid-to-senior backend engineers who:

- have inherited a legacy subsystem in a real codebase,
- are skeptical of big-bang rewrites,
- want concrete patterns for "ship small, keep working", and
- appreciate honesty about what gets left dirty.

## What parts of the repo history are central

The 16 plan-execution commits between `2b43e93` (Plan 01 — contracts)
and `7ca2eca` (Plan 13 — final cut-over). The commit titles already
read as a timeline; the bodies already explain the "why".

The strongest sub-anchors:

- the additive-prep trio: `2b43e93` → `15fb977` → `ab6b058`
- the first cut-over with tests: `f16de0f` (Plan 04)
- the wrapper-stable-API trick for the email seam: `b1b629b` (Plan 05)
- the engine swap split into 3: `49f89a1` → `e3b0203` → `c4233c8`
  (06a / 06b / 06c)
- the consequence-bearing deletion: `12f2cc2` (Plan 07)
- the speculative-API delete: `4501aeb` (Plan 09)
- the asset indirection split into 2: `b47f0d7` → `3b99f4c` (10a / 10b)
- the runtime/ops boundary: `8b00246` (Plan 11)
- the documentation lag: `2b903f6` (Plan 12)
- the deferred-deletion + final cut-over: `7ca2eca` (Plan 13)

## What parts of the repo history are secondary

- The pre-execution scaffolding commits (`4fb9759`, `88d2331`,
  `87ec559`). They explain the project's case-study workflow but are
  not interesting to article readers; mention only as "the plan
  existed before any code moved".
- The unit-test commits (`f16de0f` includes tests; `946bbb8` is
  test-only). Mention to make the point about "tests land with the
  first migration, not with the contracts", but don't dwell.

## Guardrail

If the article starts sounding like consultant theory, stop and
quote a commit message instead. Every section must be defensible
from the commit log.
