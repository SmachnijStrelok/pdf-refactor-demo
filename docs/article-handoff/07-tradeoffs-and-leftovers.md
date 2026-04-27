# 07 — Trade-offs and intentional leftovers

This file is the article's honesty backbone. The synthetic refactor
is **not perfect** at HEAD. Seven items are deliberately left ugly
in `docs/refactor/refactor-plan.md` § E. Three small adaptations
were made during execution that are documented in
`docs/execution/final-execution-review.md`.

The article must explain each of these. Pretending the final state
is clean would dishonour the case study.

---

## The seven intentional leftovers

### #1 — `Component\PdfGenerator\Object/*` view classes survive

**What**: 4 view classes under
`src/Component/PdfGenerator/Object/{LeaseAgreement,DeliveryHandover,DriverCertificate}/`
plus `Helper/FleetbaseRegionalContactsHelper.php`. They walk the
Doctrine entity graph synchronously at construction time.

**Where it survives at HEAD**:
- `find src/Component/PdfGenerator -name '*.php'` → 5 files.
- `LeaseAgreementObject` constructor still chains
  `$quote->getLease()->getLeaseRequest()->...`.

**Why it was left**: the per-flow `*PayloadBuilder` classes wrap
these objects. The wrapping isolates the entity-graph traversal
from the new pipeline, but the traversal itself is not eliminated.
Eliminating it would have meant a per-template DTO redesign — a
larger refactor than the PDF subsystem itself.

**Cost to clean further**: high. Each of the three flows would need
a true Payload DTO populated by repository queries that pre-load the
needed graph. That's a separate, larger effort.

**Why the extra cleanup wasn't worth it for this case**: the entity-
graph traversal is contained behind module-local boundaries now. It
no longer leaks across module/component lines. The smell is
**bounded**, not eliminated. Readers can attack it independently
later.

---

### #2 — DriverAcademy flow has no Payload DTO

**What**: `DriverCertificateService::downloadCertificate(...)` builds
its `RenderDocumentRequest` with
`templateVariables['object'] = new DriverCertificateObject($certificate)`.
There is no `DriverCertificatePayload` class. The legacy
`DriverCertificateObject` is the payload.

**Where it survives at HEAD**: `src/Module/DriverAcademy/Service/Admin/DriverCertificateService.php`.

**Why it was left**: the certificate flow is the smallest of the
three. A Payload DTO would have meant inventing a class to hold
~5 fields that the existing `DriverCertificateObject` already exposes.
The payload-building code would have been a 1-1 wrapper.

**Cost to clean further**: low — adding a `DriverCertificatePayload`
class is a 30-minute task.

**Why the extra cleanup wasn't worth it for this case**: it would
make the certificate flow look like the lease-agreement flow at the
cost of ~30 lines of pure ceremony, with no behavioural improvement
and no future consumer planned. The article's "three callers, three
shapes" angle depends on this asymmetry being visible.

**Article note**: this one is the easiest to mock-fix. Resist the
urge in the prose. The asymmetry is the point.

---

### #3 — `LeaseAgreementPdfController` builds `Response` inline

**What**: the new controller
(`src/Module/LeaseAgreement/Infrastructure/Http/Admin/Controller/LeaseAgreementPdfController.php`)
builds `new Response(...)` calls in its `download` method body
instead of using `DocumentResponseFactory::createDownloadResponse(...)`.

**Where it survives at HEAD**: `grep -F 'new Response(' src/Module/LeaseAgreement/`
returns matches.

**Why it was left**: the controller landed in commit 04 with the
Response-building inline because that was the simplest path to a
working first migration. By the time the audit pass (commit 08)
caught it, a `DocumentResponseFactory` was in use by handover (05)
and certificate (13 later) flows, so the inconsistency was real.
The audit chose to **document** it rather than fix it because
fixing meant editing the controller a third time after this
branch.

**Cost to clean further**: trivial — inject `DocumentResponseFactory`
and replace 2 `new Response(...)` calls.

**Why the extra cleanup wasn't worth it for this case**: it would
have added a third edit to a controller that already moved twice in
this branch (created in 04, audited in 08). Saved for a future
unrelated touch on this controller — first reader to need to
change the controller cleans it up.

**Article note**: this is a great "reasonable inconsistency" example.
The article should defend the choice without endorsing inconsistency
as a permanent state.

---

### #4 — Helm chart unchanged

**What**: `infra/charts/fleetbase-api/values.yaml` has only
`PDF_BINARY: /usr/bin/wkhtmltopdf` and `PDF_ENABLE_XVFB: true` under
`env.php`. No `PDF_ENGINE`, no `GOTENBERG_BASE_URL`, no
`PDF_ASSET_BASE_PATH`. No Gotenberg manifest in the chart.

**Where it survives at HEAD**:
`grep -E 'PDF_(ENGINE|ASSET_BASE_PATH)|GOTENBERG' infra/charts/fleetbase-api/values.yaml`
returns empty.

**Why it was left**: the production engine flip belongs to the ops
team, not the refactor. Ops owns helm; the refactor PR shouldn't
auto-merge ops decisions about which engine production uses.

**Cost to clean further**: medium — requires coordination with ops
on rollout strategy, environment-by-environment activation, and
rollback plan.

**Why the extra cleanup wasn't worth it for this case**: it would
have entangled the architectural rewrite review with a deploy
strategy review. Keeping them separate is the point.

**Article note**: this is **the** "shipped the code change without
the ops change" anchor. The article should foreground it.

---

### #5 — PHP Dockerfile still installs `wkhtmltopdf xvfb`

**What**: `infra/docker/php/Dockerfile` still has
`apt-get install -y wkhtmltopdf xvfb`.

**Where it survives at HEAD**:
`grep wkhtmltopdf infra/docker/php/Dockerfile` returns matches.

**Why it was left**: this is the **deferred** part of "PDF rendering
shouldn't live in the PHP image". The `api-gotenberg` dev container
exists (commit 06c). The image migration depends on flipping
`PDF_ENGINE=gotenberg` in production, which depends on intentional
debt #4. Same deferral, different layer.

**Cost to clean further**: low once #4 lands — delete the apt-get
line, rebuild image. The image will be measurably smaller.

**Why the extra cleanup wasn't worth it for this case**: removing
wkhtmltopdf from the image **before** flipping the engine breaks
production. Removing it as part of the engine flip belongs to the
flip's PR, not this refactor.

---

### #6 — `DeliveryHandoverPdfService::generate(): string` returns raw bytes

**What**: the wrapper service exposes `generate(): string` returning
raw PDF bytes. The caller
`DeliveryHandoverEmailService::prepareAttachments(...)` wraps the
bytes in `EmailAttachmentByteString`.

**Where it survives at HEAD**: `src/Module/LeaseHandover/Service/Admin/DeliveryHandoverPdfService.php`
public method `generate(): string`.

**Why it was left**: changing the return type from `string` to a
typed object (e.g. `GeneratedDocument`) would force editing
`DeliveryHandoverEmailService::prepareAttachments` to unpack the new
shape — and that touches the email flow's seam, which is intentionally
out of scope.

**Cost to clean further**: medium. Touches the email sender, the
attachment value object, and possibly downstream queue/serialization.

**Why the extra cleanup wasn't worth it for this case**: the email
flow is a separate concern. The PDF refactor should not edit it.
The seam at `generate(): string` is the contract; preserving it is
the article's strongest "stable wrapper API" example.

**Article note**: pair this with the wrapper-stable-API trick from
commit 05. The two together make the case for keeping seams when
they're not the subject of the refactor.

---

### #9 — `config/services.yaml` grew inline

**What**: 5 PDF parameters and the new component's wiring all live
in the central `config/services.yaml` (~96 lines).
The project's own architecture rules (CLAUDE.md item 16 in the
source project) prescribe per-module/per-component config files.

**Where it survives at HEAD**: `wc -l config/services.yaml` and
`grep -c '\$pdf\.' config/services.yaml`.

**Why it was left**: extracting wiring to a per-component
`src/Component/Document/config/services.yaml` is mechanical but
touches every environment's service-container compile path. The
refactor team chose to follow the same convention as the legacy
`PdfGenerator` (whose wiring also lived inline) rather than land a
config-organization change at the same time.

**Cost to clean further**: low — extract, import.

**Why the extra cleanup wasn't worth it for this case**: it's a
separate, unrelated good idea. The article should mention it as a
"good idea, deliberately not in this PR".

---

## The three executed-time compromises

These are documented in `docs/execution/final-execution-review.md`.
Smaller in scope than the seven intentional leftovers but worth
mentioning for honesty.

### Compromise A — LeaseAgreement use case takes `LeaseQuote`, not `(Lease, int $agreementId)`

**Where**: commit 04 (`f16de0f`),
`src/Module/LeaseAgreement/Application/GenerateLeaseAgreementPdf/GenerateLeaseAgreementPdf.php`.

**Why**: the synthetic baseline lacks a `LeaseAgreement` entity.
The after-snapshot's use case takes `(Lease $lease, int $agreementId)`
and resolves a `LeaseAgreement`. The synthetic adaptation: take
`LeaseQuote` directly, look up / create `LeaseAgreementConfig`.
Migration shape preserved; URL semantics differ.

**Article impact**: minimal. Mention only if quoting the use case's
constructor — flag that the "shape is the lesson, the entity name
is incidental".

### Compromise B — `DocumentRenderException::fromTwigError(...)` signature evolved between commits 01 and 02

**Where**: from 1-arg `fromTwigError(Throwable)` (introduced in
`2b43e93`) to 2-arg `fromTwigError(string $templateName, Throwable)`
(refined in `15fb977`).

**Why**: the architecture-pass stub didn't carry the template name;
the renderer's call site has it and it's informative for error
messages.

**Article impact**: minimal. Mention only if showing both commits.
A small "first-pass guesses, second-pass refines" example.

### Compromise C — Commit 08 reduced to test-only

**Where**: commit 08 (`946bbb8`).

**Why**: the audit-fix items the plan called for (constructor type
tightening, named-arg wiring, FQCN cleanup) were **already in place**
from earlier commits (06b for constructor + named wiring, 05 for
the FQCN cleanup using `use` imports from the start). What
remained was the test addition.

**Article impact**: zero. Don't even mention unless explicitly
discussing the audit-pass workflow.

---

## What is "good enough" at HEAD

- Three contracts decompose the legacy three-method `PdfTemplateInterface` cleanly.
- Two Twig templates (lease-agreement, base-delivery-handover) and
  the certificate template all use `{{ assetBasePath }}/...`
  exclusively. **Zero** external CDN URLs across the template tree.
  **Zero** `file:///app/...` literals.
- Three live PDF flows route through `DocumentRendererInterface`.
- The Gotenberg engine is wired and dispatchable from a single env
  var. The fall-through default keeps existing environments byte-
  identical.
- nginx serves `/_pdf-assets/` with an extension whitelist.
- Documentation lands at `docs/components/{document, pdf_generator}.md`.

## What is future work, NOT article failure

- The Helm `PDF_ENGINE` activation and the `wkhtmltopdf` removal
  from the PHP image (a coordinated ops PR).
- A real `DriverCertificatePayload` DTO (~30 minutes of mechanical
  work).
- Switching `LeaseAgreementPdfController` to
  `DocumentResponseFactory` (next time the controller is touched).
- Extracting `config/services.yaml` PDF wiring to a per-component
  file.
- Eliminating entity-graph traversal in `Component\PdfGenerator\Object/*`
  (large effort; not in this case-study's scope).

The article should mention these as **explicitly out of scope** for
the refactor, not as oversights. They are the next reader's targets,
not this article's loose ends.
