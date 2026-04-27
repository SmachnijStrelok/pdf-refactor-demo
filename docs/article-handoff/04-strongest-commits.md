# 04 — Strongest commits (article anchors)

A focused list of commit anchors. These are the commits an article
draft should quote, screenshot, or diff. The rest of the 16-commit
chain is supporting cast.

## Anchor 1 — `2b43e93` "Introduce shared Document rendering contracts and DTOs" (Plan 01)

- **Why it matters**: this is the architecture pass landing as code.
  Three contracts, five DTOs, three exceptions, an orchestrator.
  **Zero callers wired**. The article's "you don't need to migrate
  anything yet to introduce the new shape" angle is here.
- **Concept demonstrated**: additive prep. The new pipeline exists;
  nothing depends on it.
- **Good for code examples**: yes — the three interfaces side by side
  show how `PdfTemplateInterface` (one method conflating three
  concerns) was decomposed.
- **Tension captured**: speculative API gets introduced here —
  `TemplateRegistry` and `createInlineResponse` — both deleted in
  commit 09. The article should call this out **as the same commit
  pair**, not as a "we made a mistake" footnote.

## Anchor 2 — `f16de0f` "Refactor LeaseAgreement PDF flow to DocumentRenderer" (Plan 04)

- **Why it matters**: first live cut-over. The legacy path is alive
  next to the new path. Both routes coexist.
- **Concept demonstrated**: gradual migration. New code in
  production; old code still serving traffic.
- **Good for code examples**: yes — the legacy
  `LeaseService::getLeaseAgreementPdf` (god service building Response
  inline) vs. the new `LeaseAgreementPdfController::download` →
  `GenerateLeaseAgreementPdf::execute` flow. Strong before/after.
- **Tension captured**: tests land **here**, with the first
  migration, not with the contracts in commit 01. The article should
  make the case for that timing.

## Anchor 3 — `b1b629b` "Refactor DeliveryHandover PDF flow to DocumentRenderer" (Plan 05)

- **Why it matters**: the **wrapper-stable-API trick**. Three public
  methods on `DeliveryHandoverPdfService` — `generate(): string`,
  `buildFileName(): string`, `getResponse(): Response` — keep their
  signatures. The class internals are gutted. The email seam at
  `DeliveryHandoverEmailService::prepareAttachments` is not edited.
- **Concept demonstrated**: stable-API refactoring. You can rewire
  internals across an API boundary without touching anything on the
  other side.
- **Good for code examples**: yes — the diff shows the `getResponse`
  signature unchanged but the body now goes through
  `DocumentRenderer` + `DocumentResponseFactory::createDownloadResponse`.
- **Tension captured**: `generate(): string` returns raw bytes — that's
  intentional debt #6. The article must call this out: the seam is
  preserved on purpose, even though it's ugly, because the email flow
  doesn't deserve to be edited as part of this refactor.

## Anchor 4 — `e3b0203` "Wire ConfigurablePdfEngine dual-mode dispatch" (Plan 06b)

- **Why it matters**: this is the **default-off feature switch**.
  `match($engine)` with a default arm that falls through to
  `WkhtmlToPdfEngine`. **Output byte-identical** to 06a unless a
  human explicitly sets `PDF_ENGINE=gotenberg`, which the committed
  config never does.
- **Concept demonstrated**: shipping the code change without the ops
  change. The capability exists; the activation lives elsewhere
  (helm/CI — intentional debt #4).
- **Good for code examples**: yes — the entire `ConfigurablePdfEngine`
  class is small and quotable, including the `match` default arm.
- **Tension captured**: `intentional debt #4` at HEAD verifies the
  Helm chart **does not** know about `PDF_ENGINE`. The
  Gotenberg path is unreachable from any committed environment. The
  article should be honest: the second engine isn't really live.

## Anchor 5 — `12f2cc2` "Remove dead legacy PDF services and template wrappers" (Plan 07)

- **Why it matters**: **the consequence-bearing commit**. If commits
  04 + 05 had missed a caller, the build breaks here. **Cleanup
  belongs late**, after the cut-overs prove the migration.
- **Concept demonstrated**: deletion as the test. You can't delete
  until you migrated. You can't migrate confidently until the new
  pipeline exists. Therefore: prep → migrate → delete, in that order.
- **Good for code examples**: not really — it's an 8-file deletion.
  The commit message itself is the artifact: 8 names listed; 5 names
  **deferred**.
- **Tension captured**: the deferred 5. The article needs to explain
  why deletions sometimes happen in two stages, and why "delete what
  you can now, finish in commit 13" is a real engineering decision.

## Anchor 6 — `4501aeb` "Remove dead TemplateRegistry and unused createInlineResponse" (Plan 09)

- **Why it matters**: **the architecture-pass produces speculative
  API; the implementation-pass deletes it**. Within the same branch,
  before review.
- **Concept demonstrated**: prune your own design. The first pass
  thought `TemplateRegistry` would be useful when multiple modules
  shared templates. None of the four migrations needed it. The
  honest move is to delete.
- **Good for code examples**: yes — `TemplateRegistry` and
  `TemplateRegistryInterface` are quotable as "the API that almost
  was". The deletion can be paired with the original commit
  (`2b43e93`) for a "we wrote this; we deleted this two days later"
  moment.
- **Tension captured**: the article shouldn't pretend the speculative
  API was a "mistake". It was a reasonable shape that turned out not
  to be needed. Deleting it is the right move; not introducing it
  would have required clairvoyance.

## Anchor 7 — `b47f0d7` "Introduce PDF_ASSET_BASE_PATH indirection (no template changes)" (Plan 10a)

- **Why it matters**: **the engine swap is not the hard part — the
  templates are**. This commit is half of the asset-portability
  work, deliberately split so the high-risk part (the Twig
  substitution in 10b) can revert cheaply.
- **Concept demonstrated**: separate plumbing from substitution.
  Atomicity split where one half is trivially safe and the other
  half is risky.
- **Good for code examples**: medium — the `pdf.asset_base_path`
  parameter declaration is small; the constructor threading is
  small; the per-template `getAssetBasePath()` is small.
- **Tension captured**: the default value `file:///app/src/Resources`
  exists **specifically** to keep wkhtmltopdf rendering byte-
  identical. The article should explain why "the right default" was
  the unobvious-but-correct choice.

## Anchor 8 — `3b99f4c` "Use {{ assetBasePath }} in agreement and handover templates" (Plan 10b)

- **Why it matters**: **8 substitutions across 2 templates** that
  unlock cross-engine portability. Up to this commit, the templates
  hard-coded their assumptions (CDN URLs and `file://` URLs); after,
  they don't.
- **Concept demonstrated**: portability earned by template changes.
  The same Twig now renders under wkhtmltopdf (default `file://`)
  and under Gotenberg (HTTP, after commit 11).
- **Good for code examples**: yes — the diff is the article. Show
  one font `@font-face` before and after; show one
  `<img src='https://cdn.fleetbase.io/...'>` before and after.
- **Tension captured**: certificate template still has its external
  Caveat font link **on purpose** until commit 13. The article
  shouldn't pretend portability is whole here — it's two-thirds of
  the way.

## Anchor 9 — `8b00246` "Add nginx PDF asset route and document the gotenberg flip" (Plan 11)

- **Why it matters**: this is the **runtime/ops boundary**. nginx
  serves `/_pdf-assets/`. The helm chart and PHP image **stay
  unchanged**. The .env.dist has commented hint lines for the flip.
- **Concept demonstrated**: the code change ships; the ops change
  doesn't. The infra story is half-done on purpose.
- **Good for code examples**: yes — the nginx `location` block with
  the extension whitelist is small and quotable. So is the
  `.env.dist` hint.
- **Tension captured**: this is the article's **honesty moment**.
  Production still uses wkhtmltopdf. Helm doesn't expose
  `PDF_ENGINE`. The article shouldn't claim the swap is done.

## Anchor 10 — `7ca2eca` "Refactor DriverCertificate PDF flow to DocumentRenderer" (Plan 13)

- **Why it matters**: the **final cut-over** — and it deletes the 5
  classes deferred from commit 07. The certificate flow is the
  awkward one: **no Payload DTO** (intentional debt #2), in-place
  rewire of `DriverCertificateService`. Three callers, three shapes,
  preserved to the end.
- **Concept demonstrated**: not every caller has to migrate
  uniformly. Lease agreement got a use case + new controller;
  handover got a stable-API wrapper; certificate got an in-place
  rewire. The article's "uniform refactors look elegant in slides;
  real refactors converge slowly" angle is concrete here.
- **Good for code examples**: yes — `DriverCertificateService`'s
  constructor diff is short; the no-Payload-DTO line
  (`templateVariables['object'] = $certificateObject`) is one line
  and emblematic.
- **Tension captured**: the asymmetry is **deliberate**. The article
  must defend it. Forcing certificate into the lease-agreement shape
  would have been make-work.

## Honorable mentions (use sparingly)

- `49f89a1` (Plan 06a — adapter introduced as dead code): mention
  to make the point that engine adapters can ship before the
  dispatch is wired.
- `c4233c8` (Plan 06c — `api-gotenberg` dev container): mention
  for the docker-compose excerpt; small.
- `2b903f6` (Plan 12 — docs commit before final migration): mention
  for the documentation lag angle.

## Anti-anchors (do NOT use as examples)

- `4fb9759` "Create synthetic Symfony baseline" — case-study
  scaffolding, not the refactor.
- `88d2331` "Add atomic refactor plan" — meta. Mention only as
  "the plan was written before any code moved".
- `87ec559` "Refine refactor plan: split commits 06 and 10" —
  meta. Mention only as "atomicity matters at review time".
- `946bbb8` (Plan 08 — test-only) — useful structurally but not
  an article highlight.
- `6964e0b` "Finalize Step 1.5 execution log" — housekeeping.
