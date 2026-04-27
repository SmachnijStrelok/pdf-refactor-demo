# 08 — Article outline

A practical structure with sections, subpoints, and per-section
references back into the synthetic repo. This is **not** the article;
it's the skeleton a future writing session can flesh out.

Working title (placeholder): **"How we untangled a five-year-old PDF
subsystem in 16 commits — and what we deliberately left ugly."**

Target length: 2500–3500 words. Eight quotable code blocks (per
the index in `05-code-example-index.md` § "How to use this index").

---

## Section 1 — Setup: what we walked into

**What this section must say**:
- The system: a Symfony backend with a single `App\Component\PdfGenerator`
  technical component handling three live admin PDF flows (lease
  agreement, delivery handover, driver certificate).
- The component knew about lease entities, vehicles, drivers,
  template page sizes, the wkhtmltopdf binary, the Google Fonts
  CDN, and the company logo CDN, all at once.
- One concrete `PdfGenerator::generate(...)` method. One conflated
  three-method `PdfTemplateInterface`. Three callers, three shapes.
- Templates with `https://fonts.googleapis.com/...` and
  `file:///app/src/Resources/...` baked in.

**Repo references**:
- `docs/preserved-smells.md` — the 11 BEFORE-state smells with grep
  evidence.
- `4fb9759` — the BEFORE-state commit; quotable for any "old shape"
  excerpt.
- Code examples 1.1, 1.2, 1.6, 1.7 from
  `05-code-example-index.md`.

**Avoid saying**:
- "The previous developer was bad." The component is five years old
  and was reasonable when written.
- "This is a tutorial about how to write a PDF subsystem from
  scratch."

**Key takeaway**: this is a real production-shaped subsystem, not a
strawman. Every smell is reproducible from the repo.

---

## Section 2 — The decision NOT to rewrite

**What this section must say**:
- Three callers, three shapes. An email-attachment seam. Helm and
  PHP image expecting wkhtmltopdf. CDN-coupled templates.
- A single rewrite PR would have failed code review or failed in
  production.
- The decision: 13 atomic commits (later 16) with the build green
  at every commit and clear revert targets.
- "Atomic" means each commit passes the 5-command smoke check.

**Repo references**:
- `docs/refactor/refactor-plan.md` — the plan with sections A–F.
- `docs/refactor/compatibility-checklist.md` § I (the 5-command
  smoke check).
- `docs/execution/execution-log.md` — one-line-per-commit chronicle.

**Avoid saying**:
- "Big-bang rewrites are always wrong." They aren't. This case
  *happened* not to be one.
- "Atomic commits are the only correct way." Use the framing the
  team actually used: "we wanted bisect to be cheap and review to
  be tractable."

**Key takeaway**: the choice between rewrite and refactor depends on
the asymmetries you actually have. Here, three callers and an ops
boundary made refactor the cheaper path.

---

## Section 3 — Adapter-first: writing the new pipeline before flipping anyone

**What this section must say**:
- Commits 01–03 introduce `App\Component\Document` with three
  contracts, five DTOs, an orchestrator, and a `WkhtmlToPdfEngine`
  byte-identical to the legacy invocation.
- **Zero callers wired** through commit 03. The new pipeline is
  fully wirable; nothing asks it for anything.
- Mention the "speculative API" temptation: commit 01 introduced
  `TemplateRegistry` that no migration ended up needing. Commit 09
  deleted it.

**Repo references**:
- `2b43e93`, `15fb977`, `ab6b058` (the additive prep trio).
- `4501aeb` (the speculative-API delete) — mention now, return in
  Section 7.
- Code examples 2.1, 2.2, 2.3 from `05-code-example-index.md`.

**Avoid saying**:
- "We knew exactly what shape we needed." The team didn't. The
  speculative-API delete proves this. **Honesty matters here.**
- "Always introduce contracts before implementations." Generic
  advice without grounding.

**Key takeaway**: when introducing a new architecture, write it
additively. Defer wiring callers. The new pipeline can sit dead on
disk for as many commits as it takes.

---

## Section 4 — First migration with tests (commit 04)

**What this section must say**:
- Commit 04 (`f16de0f`) cuts over the lease-agreement flow.
- New admin route at `/admin/lease-agreement/{quoteId}/download`.
  Legacy route at `/admin/leases/{quoteId}/lease-agreement` **still
  alive**.
- Tests land here, alongside the first migration. Not with the
  contracts in commit 01.
- Why? Because tests written against contracts test the contracts;
  tests written alongside the first caller test the **integration**.

**Repo references**:
- `f16de0f` — the first cut-over.
- `tests/Unit/Component/Document/{PageLayout, DocumentResponseFactory, DocumentRenderer}Test.php`.
- `tests/Unit/Module/LeaseAgreement/GenerateLeaseAgreementPdfTest.php`.
- Code examples 3.3 (coexisting routes) from
  `05-code-example-index.md`.

**Avoid saying**:
- "Tests should always land with the contracts." This is a
  judgment call.

**Key takeaway**: the first migration is the validation pass. Tests
that prove the new pipeline works against a real caller belong here.

---

## Section 5 — The wrapper-stable-API trick (commit 05)

**What this section must say**:
- Commit 05 (`b1b629b`) rewires `DeliveryHandoverPdfService`
  internals.
- All three public methods (`generate(): string`,
  `buildFileName(): string`, `getResponse(): Response`) keep their
  signatures.
- `DeliveryHandoverEmailService::prepareAttachments` is **not
  edited**.
- The raw-bytes return type is intentional debt #6 — preserved
  because the email flow is **not the subject** of this refactor.

**Repo references**:
- `b1b629b`.
- Code example 3.1 from `05-code-example-index.md`.

**Avoid saying**:
- "All wrapper APIs should preserve raw-bytes returns." That's
  case-specific.
- "Always edit every caller for consistency." That's where over-
  reaching refactors come from.

**Key takeaway**: when a refactor borders an unrelated seam, the
right move is often to keep the seam stable and gut the internals
behind it.

---

## Section 6 — Adding a second engine without flipping anyone

**What this section must say**:
- Commits 06a + 06b + 06c (`49f89a1`, `e3b0203`, `c4233c8`) add
  `GotenbergClient`, `RemotePdfEngine`, `ConfigurablePdfEngine`,
  and the `api-gotenberg` dev container.
- The dispatch is `match($engine)` with a default arm to
  `WkhtmlToPdfEngine`. **Output byte-identical to pre-06b** unless
  someone explicitly sets `PDF_ENGINE=gotenberg`.
- No committed config sets it. Helm chart unchanged. PHP image
  unchanged.
- This is the "shipped the code change without the ops change"
  moment.

**Repo references**:
- `49f89a1`, `e3b0203`, `c4233c8`.
- Code example 3.2 from `05-code-example-index.md` (the
  `ConfigurablePdfEngine` class).
- Verification command:
  `grep -E 'PDF_(ENGINE|ASSET_BASE_PATH)|GOTENBERG' infra/charts/fleetbase-api/values.yaml`
  → empty.

**Avoid saying**:
- "And then we flipped to Gotenberg." We didn't. **Be honest.**
- "Default-off feature flags solve everything." They don't; they
  defer activation, which can be the right thing or the wrong
  thing.

**Key takeaway**: capability ≠ activation. Code can ship the
capability while ops decides activation. This is a feature, not a
bug.

---

## Section 7 — The consequence-bearing deletion (commit 07)

**What this section must say**:
- Commit 07 (`12f2cc2`) deletes 8 legacy files. The build either
  passes or it doesn't.
- 5 files are deferred to commit 13 because the certificate flow
  still uses them. This is plan divergence #1, documented in
  `docs/refactor/refactor-plan.md` § F.
- Not all deletion has to happen at once. "Delete what's clearly
  dead now; finish the job in commit 13" is a real engineering
  decision.

**Repo references**:
- `12f2cc2`.
- The 5 deferred files: `Component\PdfGenerator\PdfGenerator`,
  `TwigRenderService`, `Pdf\PdfTemplateInterface`,
  `Pdf\LayoutConfig`, `Pdf\DriverCertificateTemplate`.

**Avoid saying**:
- "Always delete everything in one commit." That's how builds
  break.
- "Deferring deletions is technical debt." It isn't, when it's a
  documented choice with an eviction commit lined up.

**Key takeaway**: cleanup is the test, not the cleanup. Stage it.

---

## Section 8 — Architecture pass produces what implementation pass deletes

**What this section must say**:
- Commit 01 introduced `TemplateRegistryInterface`,
  `TemplateRegistry`, and `DocumentResponseFactory::createInlineResponse`.
- None of the four migrations needed them.
- Commit 09 (`4501aeb`) deletes them — within the same branch,
  before review.
- This is **healthy**. First-pass speculation gets pruned by
  second-pass evidence.

**Repo references**:
- `2b43e93` ↔ `4501aeb` (the introduce-and-delete pair).
- `docs/execution/notes/step-09.md` for the rationale.

**Avoid saying**:
- "This was a mistake." Speculative API was a reasonable bet that
  didn't pay off.
- "Never introduce abstractions you don't yet need." Sometimes
  the architecture pass legitimately can't tell.

**Key takeaway**: prune your own design within the same branch.
Don't ship speculative API to readers who will inherit it.

---

## Section 9 — The hard part: templates and runtime (commits 10a + 10b + 11)

**What this section must say**:
- The engine swap is small. **The templates are the work.**
- 10a (`b47f0d7`): `PDF_ASSET_BASE_PATH` indirection, default
  `file:///app/src/Resources` to keep wkhtmltopdf rendering byte-
  identical. **No Twig changes** in this commit.
- 10b (`3b99f4c`): 8 substitutions across 2 templates. Every
  external CDN URL and every `file:///app/...` literal becomes
  `{{ assetBasePath }}/...`.
- 11 (`8b00246`): nginx `/_pdf-assets/` with extension whitelist.
  PHP execution blocked. `Access-Control-Allow-Origin: *` for the
  Gotenberg path.
- Why the split? So 10b — the higher-risk Twig substitution — can
  revert cheaply.

**Repo references**:
- `b47f0d7`, `3b99f4c`, `8b00246`.
- Code examples 1.4, 1.5 (template before/after) and 4.4 (nginx
  block).

**Avoid saying**:
- "Twig changes are easy." They aren't, when you have to keep
  rendering byte-identical under one engine and HTTP-fetched under
  another.
- "Asset handling is just template work." It's infrastructure.

**Key takeaway**: when refactoring infrastructure-coupled subsystems,
the hardest work is rarely the new code. It's the template /
config / runtime substitution.

---

## Section 10 — Documentation lag, then closing the loop (commits 12 + 13)

**What this section must say**:
- Commit 12 (`2b903f6`) lands the docs **before** the certificate
  flow migrates. Documentation lag is real; that's fine if it lands
  before the next reader hits the area.
- Commit 13 (`7ca2eca`) migrates the certificate flow and deletes
  the 5 deferred legacy classes.
- The certificate flow has **no Payload DTO** (intentional debt
  #2). The asymmetry vs. lease agreement and handover is
  preserved.

**Repo references**:
- `2b903f6`, `7ca2eca`.
- Code example 5.1 (the no-Payload-DTO line).

**Avoid saying**:
- "Documentation should always land first." It often doesn't, and
  that's fine.
- "All callers should look the same after the refactor." They
  shouldn't. **Preserve the asymmetry.**

**Key takeaway**: the final cut-over does three things at once
(migrate + clean + portable templates). It's the article's strongest
"asymmetric callers stay asymmetric" commit.

---

## Section 11 — What we deliberately did NOT do

**What this section must say**:

This is the article's honesty section. Walk through the seven
intentional leftovers in `07-tradeoffs-and-leftovers.md`. For each:

- What was left.
- Why.
- What it would cost to clean.
- Why that cost wasn't worth it for this case.

The article must NOT skip this section, soften it, or hide the
items behind euphemisms.

**Repo references**:
- `docs/refactor/refactor-plan.md` § E (the "must-stay-ugly"
  invariants).
- `07-tradeoffs-and-leftovers.md`.
- Code examples 5.1 (no Payload DTO), 5.2 (Response inline), 5.4
  (Helm chart), 5.5 (PHP Dockerfile) from
  `05-code-example-index.md`.

**Avoid saying**:
- "The final state is clean." It isn't.
- "We'll fix this later." That's a TODO, not a justification.

**Key takeaway**: real refactors leave deliberate ugliness when the
economics of removing it are bad. That's not a failure; it's a
choice.

---

## Section 12 — Closing: what the article is really about

**What this section must say**:
- Five-year-old subsystems are not refactored by being *bold*; they
  are refactored by being *patient*.
- 16 atomic commits. Build green at every commit. Three callers,
  three shapes, preserved deliberately.
- Engine swap as code change; engine activation as ops change.
- The strongest piece of the case isn't the new code; it's the
  documented seven things that stayed ugly.

**Repo references**:
- `docs/execution/final-execution-review.md` — the case-study's
  own self-audit.
- The git log itself — 16 commits, readable in 5 minutes.

**Avoid saying**:
- "We solved legacy." We didn't. We **bounded** it.
- "This is the right way to refactor." It was the right way **for
  this case**.

**Key takeaway**: incremental refactors look slower in the moment
and cleaner in retrospect. The discipline is the payoff.

---

## Suggested code-block budget

| Section | Code blocks | Source |
|---|---|---|
| 1 (setup) | 1 (template before) | example 1.4 or 1.5 |
| 3 (adapter-first) | 1 (three contracts) | example 2.1 |
| 5 (wrapper trick) | 1 (handover signatures + body) | example 3.1 |
| 6 (engine swap) | 1 (`ConfigurablePdfEngine`) | example 3.2 |
| 9 (hard part: templates) | 2 (template after + nginx) | examples 1.4 after, 4.4 |
| 11 (deliberately not done) | 2 (no-Payload-DTO + Helm chart) | examples 5.1, 5.4 |

Total: 8 code blocks. Article stays readable.

## Sentences to avoid wholesale

- "best practice"
- "clean architecture"
- "enterprise-grade"
- "future-proof"
- "we solved"
- "this is the right way"

If any of these creep in, replace with concrete language tied to
the repo.
