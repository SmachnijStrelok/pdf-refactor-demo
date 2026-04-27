# 09 — Do NOT overclaim

The article is going to be persuasive. Most readers won't run the
repo or check the commits. That makes overclaiming easy and
dangerous. This file is the guardrail.

For each claim category, this file specifies:
- what the repo/history actually supports,
- what is partial or inferred,
- what the article must NOT say.

If a sentence in the draft goes beyond what's supported here,
weaken it. Concrete and partial is better than abstract and
absolute.

---

## Claim category A — "We migrated the engine to Gotenberg"

### Supported
- We added `RemotePdfEngine` and `GotenbergClient` (commit 06a,
  `49f89a1`).
- We added `ConfigurablePdfEngine` with `match($engine)` dispatch
  (commit 06b, `e3b0203`).
- We added the `api-gotenberg` dev container (commit 06c,
  `c4233c8`).
- We made templates portable across engines (commits 10a + 10b +
  11).

### Partial / inferred
- We made Gotenberg **possible** in production. We did not flip
  any production environment to it.

### NOT supported / NOT to be claimed
- "We swapped wkhtmltopdf for Gotenberg in production."
- "Gotenberg is the new default."
- "wkhtmltopdf is gone."

### Correct framing
"We added Gotenberg as an opt-in second engine. Production still
runs wkhtmltopdf. The switch is a one-line env-var flip away in
any environment that wants it — but no committed config makes that
flip, and the Helm chart still doesn't expose `PDF_ENGINE`."

---

## Claim category B — "The PDF subsystem is now clean"

### Supported
- `App\Component\Document` is domain-free. Only contracts, DTOs,
  the renderer, and engine adapters.
- All three live PDF flows route through
  `DocumentRendererInterface`.
- Templates use `{{ assetBasePath }}/...` exclusively. Zero
  external CDN URLs. Zero `file:///app/...` literals.

### Partial / inferred
- The legacy "Object" view classes still walk the entity graph
  synchronously at construction time (intentional debt #1, 4 files
  + 1 helper at HEAD).
- `DriverCertificateService` has no Payload DTO (intentional debt
  #2).
- `LeaseAgreementPdfController` builds `Response` inline
  (intentional debt #3).

### NOT supported / NOT to be claimed
- "The PDF subsystem is now clean."
- "All entity-graph traversal at PDF-build time is gone."
- "All three callers look the same now."

### Correct framing
"The PDF subsystem is now **bounded**. The entity-graph traversal
is contained behind module-local boundaries; the engine is
swappable; the templates are portable. The seven items in
`refactor-plan.md` § E remain dirty on purpose."

---

## Claim category C — "Three callers were unified"

### Supported
- All three callers route through `DocumentRendererInterface`.
- All three eventually call `WkhtmlToPdfEngine` (or
  `RemotePdfEngine` if `PDF_ENGINE=gotenberg`).

### Partial / inferred
- Three callers, three shapes, **preserved deliberately**:
  - lease agreement: Application use case + new controller +
    inline `Response`
  - handover: stable wrapper API
  - certificate: in-place rewire, no Payload DTO

### NOT supported / NOT to be claimed
- "Three callers were unified."
- "All callers now look identical."
- "We standardized the migration shape."

### Correct framing
"Three callers, three shapes, preserved deliberately. Forcing
uniformity would have been busywork. The asymmetry is the point of
the case study, not its loose end."

---

## Claim category D — "We removed wkhtmltopdf from the PHP image"

### Supported
- We added `api-gotenberg` to `docker-compose.yml` (dev container).
- We added the nginx `/_pdf-assets/` route (commit 11).

### Partial / inferred
- The capability to remove wkhtmltopdf exists. The removal hasn't
  shipped.

### NOT supported / NOT to be claimed
- "We removed wkhtmltopdf from the PHP image."
- "The PHP image is smaller now."
- "PDF rendering moved out of PHP."

### Correct framing
"`infra/docker/php/Dockerfile` still installs `wkhtmltopdf xvfb`
(intentional debt #5). Removing them is a follow-up PR coupled to
the production engine flip, which lives outside this refactor's
scope."

---

## Claim category E — "We rewrote the architecture"

### Supported
- We introduced `App\Component\Document` with three contracts and
  five DTOs.
- We migrated three live PDF flows.
- We deleted the legacy `App\Component\PdfGenerator\PdfGenerator`,
  `TwigRenderService`, `Pdf\PdfTemplateInterface`,
  `Pdf\LayoutConfig`, `Pdf\DriverCertificateTemplate`, the four
  `Pdf\*Template` wrappers, the two `Service\*Builder` classes, and
  the legacy admin lease-agreement controller and route.

### Partial / inferred
- We **did not** rewrite. We refactored incrementally. Every
  commit left the build green; no two commits combined a behavioural
  change with an architectural change.

### NOT supported / NOT to be claimed
- "We rewrote the PDF subsystem."
- "We threw out the old code."
- "We started from scratch."

### Correct framing
"We refactored the PDF subsystem in 16 atomic commits, with the
old engine and the old code paths alive next to the new ones until
each caller had migrated. The legacy `PdfGenerator` only fully
disappeared in commit 13 — and even then,
`Component\PdfGenerator\Object/*` and `Helper/` survive
permanently as intentional debt."

---

## Claim category F — "The migration was risk-free"

### Supported
- Every commit passes the 5-command smoke check from
  `compatibility-checklist.md` § I.
- The wkhtmltopdf invocation byte-string was preserved across
  commit 03 (the new adapter is byte-identical to legacy when
  `PageLayout::default()` is used).
- The default `PDF_ASSET_BASE_PATH=file:///app/src/Resources`
  preserves byte-identical wkhtmltopdf rendering before and after
  10a.
- Public method signatures were preserved across the email seam
  (intentional debt #6).

### Partial / inferred
- "Risk-free" is overclaim. The work was **risk-bounded**: each
  commit had a small revert footprint and a single concern.
- Tests cannot run on the dev host (PHP extension gap); they will
  run on the project's Docker image. This is a documented
  testing-environment gap.

### NOT supported / NOT to be claimed
- "The migration was risk-free."
- "There were no behavioural changes."
- "Production traffic was unaffected end-to-end."

### Correct framing
"The migration was **risk-bounded**: the 5-command smoke check
passes at every commit boundary; the wkhtmltopdf invocation
byte-string was preserved; the email seam was preserved. We did
not deploy this incrementally to production — the article
describes the engineering shape, not a production rollout."

---

## Claim category G — "This is the right way to refactor"

### Supported
- For **this case** (three callers with asymmetric shapes; an
  email seam; ops boundary; engine + asset coupling), incremental
  refactor was the cheaper path.

### Partial / inferred
- The pattern of "additive prep → migrate → delete → audit →
  asset/runtime → docs → final cut-over" generalises **only** when
  the case has similar asymmetries. Most case studies don't.

### NOT supported / NOT to be claimed
- "This is the right way to refactor any legacy subsystem."
- "Always do additive prep first."
- "Big-bang rewrites are wrong."
- "16 atomic commits is the right number."

### Correct framing
"This is what worked for **this** case. The asymmetries — three
callers, an email seam, an ops boundary — made incremental refactor
cheaper than rewrite. A different case (e.g. a single caller, no
ops coupling) would have warranted a different shape."

---

## Bonus — phrases to ban from the article

| Banned | Reason | Replace with |
|---|---|---|
| "best practice" | unanchored authority | (delete; describe what we did and why) |
| "clean architecture" | trademarked-feeling theory | "the new component is domain-free" |
| "enterprise-grade" | empty | (delete) |
| "future-proof" | future-claiming | "leaves the next reader fewer obstacles" |
| "we solved" | overclaim | "we bounded" / "we contained" |
| "fully decoupled" | overclaim | "decoupled from X; coupled to Y because Z" |
| "we eliminated technical debt" | hubris | "we documented seven items as intentional debt" |
| "this is the modern way" | trend authority | (delete) |

If any banned phrase appears in a draft, replace it with concrete
language tied to a commit or a file path.

---

## Final guardrail

The article's strongest claim is also its safest:

> "Real refactors converge slowly, and that's a feature."

That's defensible from the repo. Anything stronger is at risk of
overclaim.
