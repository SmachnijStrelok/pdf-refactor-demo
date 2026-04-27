# 06 — Architecture lessons

Each lesson is grounded in one or more specific commits. None of them
are generic; each stands on evidence in the synthetic repo.

---

## Lesson 1 — The real problem was rarely just "the engine"

**Lesson statement**: when a tightly coupled subsystem feels like
"we should swap the engine", look at the assumptions the engine
hides — they are the actual work.

**Evidence**: in this case, the wkhtmltopdf swap (commit 06b,
`e3b0203`) is a 20-line `match($engine)` dispatch. The portability
work — `PDF_ASSET_BASE_PATH` indirection (10a, `b47f0d7`), template
substitution across 8 lines in 2 templates (10b, `3b99f4c`), and the
nginx `/_pdf-assets/` route (11, `8b00246`) — is bigger, more
delicate, and harder to revert.

**Why it mattered**: had the team led with "rip out wkhtmltopdf and
add Gotenberg", they would have hit `file:///app/...` and
`https://fonts.googleapis.com/...` at the same time as the dispatch
work, and the resulting PR would have been unreviewable.

**Bad alternative avoided**: the "rewrite the engine first" path,
which rolls all the asset/runtime/template work into one giant
diff.

---

## Lesson 2 — Hidden filesystem assumptions matter more than they look

**Lesson statement**: `file:///app/src/Resources/...` in a Twig
template is **not** template noise. It's a tight coupling between
the template, the wkhtmltopdf binary, the PHP container's WORKDIR,
and the choice to run rendering in the PHP-FPM image.

**Evidence**: `src/Resources/pdf-template/base-delivery-handover.html.twig`
at `4fb9759` shows `url(file:///app/src/Resources/fonts/inter/inter.woff2)`.
That works because `infra/docker/php/Dockerfile` has
`WORKDIR /app`, the same image installs `wkhtmltopdf xvfb`, and
`PdfGenerator::generate()` passes `enable-local-file-access`. Break
any of those four facts and rendering stops.

**Why it mattered**: the `{{ assetBasePath }}` indirection at 10a
chose a default of `file:///app/src/Resources` specifically to keep
the four-fact dependency intact. The default is the unobvious-but-
correct choice.

**Bad alternative avoided**: defaulting to an HTTP URL would have
required the nginx route to land first, and would have changed the
rendering path under wkhtmltopdf — a behavioural change disguised as
a refactor.

---

## Lesson 3 — Asset handling is infrastructure, not template noise

**Lesson statement**: when templates reach across the public
internet for fonts and images, **the latency, the failure mode, and
the silent degradation** belong to your service, not the CDN's.

**Evidence**: `src/Resources/pdf-template/lease-agreement.html.twig`
at `4fb9759` linked `https://fonts.googleapis.com/css?family=Lato`
and `<img src='https://cdn.fleetbase.io/...'>`. PDF latency was a
function of CDN response time. A slow CDN became a slow user-facing
PDF download. CDN unreachability produced silent logo-less PDFs.

**Why it mattered**: by commit 11 (`8b00246`), fonts and the logo
live under `src/Resources/{fonts,images}/`, served either by the PHP
container's filesystem (default wkhtmltopdf path) or by nginx at
`/_pdf-assets/` (Gotenberg path). Latency and reliability are now
internal concerns.

**Bad alternative avoided**: leaving the CDN dependency "for later"
because "we're focused on the engine swap". That would have left
the article's hardest visual problem unfixed.

---

## Lesson 4 — Don't combine the engine swap with the architectural rewrite

**Lesson statement**: introduce the new architecture additively
**before** introducing the new engine, then add the engine **without
flipping any caller**.

**Evidence**:

- Commits 01–03 (`2b43e93` → `15fb977` → `ab6b058`) establish
  `App\Component\Document` with one engine implementation
  (`WkhtmlToPdfEngine`) byte-identical to legacy. **Zero callers
  wired**.
- Commits 04 + 05 (`f16de0f`, `b1b629b`) migrate two of three
  callers to the new pipeline, still on wkhtmltopdf.
- Commits 06a + 06b + 06c (`49f89a1` → `e3b0203` → `c4233c8`) add
  the second engine, the dispatch, and the dev container. **Default
  arm of the dispatch still routes to wkhtmltopdf**. No caller
  flips engines.

**Why it mattered**: commit 07 (`12f2cc2`) deletes 8 legacy files
without breaking the build because the migrations from 04 + 05 had
already done their job. By the time Gotenberg lands, the
architectural work is already past.

**Bad alternative avoided**: introducing `RemotePdfEngine` and
flipping the alias in the same commit, which would have made the
engine swap and the architectural rewrite coupled at the diff level.

---

## Lesson 5 — Cleanup belongs late

**Lesson statement**: the deletion commit is the **test** of the
migration. Run it after every caller is migrated, not before.

**Evidence**: commit 07 (`12f2cc2`, "the consequence-bearing
deletion") deletes 8 files. The build either passes or it doesn't.
By that point, commits 04 + 05 have moved both reachable callers off
the deleted classes.

The certificate flow is **not** migrated by commit 07 — so 5
classes (`PdfGenerator`, `TwigRenderService`, `PdfTemplateInterface`,
`LayoutConfig`, `DriverCertificateTemplate`) are **deferred to
commit 13** (`7ca2eca`). The plan's divergence #1 documents this
deferral honestly: "delete what's clearly dead now; finish the job
in commit 13".

**Why it mattered**: any earlier deletion of those 5 classes would
have broken the build. Any later deletion would have left dead code
visible to readers between commit 07 and commit 13.

**Bad alternative avoided**: deleting everything in commit 07 and
"fixing the build later". That's where deletions go wrong.

---

## Lesson 6 — Some uniformity is fake; preserve real asymmetry

**Lesson statement**: three callers do not have to migrate
identically. Forcing them into the same shape is busywork.

**Evidence**:

- **Lease agreement** (commit 04, `f16de0f`) gets a new admin
  controller + Application use case + Payload DTO + TemplateProvider.
  The controller builds `Response` inline (intentional debt #3).
- **Delivery handover** (commit 05, `b1b629b`) keeps its
  `getResponse(): Response`, `generate(): string`, `buildFileName(): string`
  signatures. The internals are gutted; the wrapper is stable.
  `DeliveryHandoverEmailService::prepareAttachments` is not edited.
- **Driver certificate** (commit 13, `7ca2eca`) gets an in-place
  rewire of `DriverCertificateService`. **No Payload DTO**
  (intentional debt #2). The legacy `DriverCertificateObject` is
  passed straight into `templateVariables['object']`.

**Why it mattered**: each caller's shape was determined by what was
on the **other side** of its boundary — a god service for lease
agreement, an email seam for handover, a small admin route for
certificate. Forcing all three into a use-case + Payload-DTO shape
would have meant editing the email service for handover (no good
reason) and inventing a Payload DTO for certificate (no business
reason).

**Bad alternative avoided**: a "uniform" refactor that looks
elegant in a slide deck and creates 80% of the diff for 20% of the
benefit.

---

## Lesson 7 — The architecture pass produces what the implementation pass deletes

**Lesson statement**: it's normal — and good — for a first pass to
introduce abstractions that turn out not to be needed. The honest
move is to delete them in the same branch, before review.

**Evidence**: commit 01 (`2b43e93`) introduces
`TemplateRegistryInterface`, `TemplateRegistry`, and
`DocumentResponseFactory::createInlineResponse`. The architecture
pass thought these would be useful when multiple modules shared
templates and when responses needed to support `inline` disposition.

By commit 09 (`4501aeb`), all three are deleted. None of the four
migrations (commits 04, 05, 13 — three callers and the in-place
rewire) needed them. Template selection ended up in per-flow
`*TemplateProvider` classes.

**Why it mattered**: shipping the speculative API would have
imposed it on every later reader. Deleting it before review keeps
the surface honest.

**Bad alternative avoided**: leaving `TemplateRegistry` in because
"someone might use it someday". That's how architectures rot from
unused abstractions.

---

## Lesson 8 — Ship the code change without the ops change, then say so

**Lesson statement**: when a refactor enables an option but doesn't
require it (e.g. switching engines, switching asset bases), it's
fine to ship the option without flipping it — but the article must
say so honestly.

**Evidence**:

- `e3b0203` (06b) introduces `PDF_ENGINE` with
  `match($engine) { 'wkhtmltopdf' => ..., 'gotenberg' => ..., default => 'wkhtmltopdf' }`.
- `8b00246` (11) adds the nginx asset route.
- `c4233c8` (06c) adds the `api-gotenberg` dev container.
- **No commit flips `PDF_ENGINE=gotenberg` in any committed config.**
- **`infra/charts/fleetbase-api/values.yaml`** still has only
  `PDF_BINARY` and `PDF_ENABLE_XVFB`. No `PDF_ENGINE`, no
  `GOTENBERG_BASE_URL`, no `PDF_ASSET_BASE_PATH`. (Intentional
  debt #4.)
- **`infra/docker/php/Dockerfile`** still installs `wkhtmltopdf xvfb`.
  (Intentional debt #5.)

**Why it mattered**: the production engine swap belongs in helm/CI,
not in the code refactor's branch. The team chose to land the code
change and let ops own the activation. The article should respect
this — and not pretend the swap shipped end-to-end.

**Bad alternative avoided**: bundling the helm change into the same
PR, which would have entangled code review with deploy mechanics.

---

## Lesson 9 — Keep working code at every commit, even if the plan splits

**Lesson statement**: an "atomic refactor commit" is one that leaves
the build passing. Split a commit when atomicity demands it; never
across atomicity boundaries.

**Evidence**: the chronicle's commit 6 (engine + dispatch + dev
container) was split to 06a + 06b + 06c. The chronicle's commit 10
(asset plumbing + template substitution) was split to 10a + 10b.
Each sub-commit has its own:

- `php -l` clean,
- `composer dump-autoload` clean,
- `bin/console --version` boots in prod,
- `bin/console debug:router | grep admin_` shows the right route
  count for that point in history,
- `bin/console doctrine:schema:create --dump-sql` succeeds.

**Why it mattered**: split-by-atomicity makes review tractable and
bisect cheap. The 5-command smoke check from
`docs/refactor/compatibility-checklist.md` § I passes at every
commit boundary in the 16-commit chain.

**Bad alternative avoided**: one big "engine + dispatch + dev
container" commit. Reviewers complain; reverts get expensive.

---

## Lesson 10 — Document by leaving the ugly visible, not by writing it down

**Lesson statement**: the strongest documentation of "what we
deliberately didn't fix" is the still-present-after-13 grep target,
not a TODO comment.

**Evidence**: every intentional-debt item in
`docs/refactor/refactor-plan.md` § E is verifiable by grep at HEAD:

- Intentional debt #1: `find src/Component/PdfGenerator -name '*.php'`
  → 5 files (4 Object/* + 1 Helper/).
- Intentional debt #2:
  `grep -F "templateVariables['object']" src/Module/DriverAcademy/`
  → present.
- Intentional debt #4: `grep PDF_ENGINE infra/charts/fleetbase-api/values.yaml`
  → empty.
- Intentional debt #5: `grep wkhtmltopdf infra/docker/php/Dockerfile`
  → present.

**Why it mattered**: the article's claim of honesty depends on
verifiable evidence. "We left this dirty" is checkable, not just
asserted.

**Bad alternative avoided**: a TODO-comment graveyard. Comments rot;
file paths are checked when the next reader greps.
