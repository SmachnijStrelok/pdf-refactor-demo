# 10 — Paste-into-new-chat briefing

Compact handoff for a future writing session. Copy from the line
below into a new AI chat to start drafting the article.

---

## (paste-from-here)

You are drafting a technical article based on a real, commit-by-
commit Symfony refactor case study. The case lives in a synthetic
repo at `~/projects/pdf-module-refactoring/synthetic-pdf-refactor-demo/`.

**Topic**: how a five-year-old PDF subsystem in a Symfony codebase
was untangled in 16 atomic commits — and what was deliberately left
ugly.

**The system before**: a single `App\Component\PdfGenerator`
"technical" component that knew about `Lease`, `LeaseQuote`,
`LeaseVehicle`, `DeliveryHandover`, `DriverCertificate`, the
wkhtmltopdf binary (with hardcoded `--zoom 1.3`,
`enable-local-file-access`, xvfb-run path), `PdfTemplateInterface`
(with three concerns conflated into three methods), Doctrine
entity-graph traversal at PDF-build time, `https://fonts.googleapis.com/...`
fonts, `https://cdn.fleetbase.io/...` logos, `file:///app/...`
font URLs, and three callers with three different shapes.

**The migration**: 16 atomic commits between `2b43e93` (Plan 01,
contracts) and `7ca2eca` (Plan 13, final cut-over). Build green at
every commit. Three callers migrate **asymmetrically** — lease
agreement gets a use case + new controller; handover gets a
stable wrapper API; certificate gets in-place rewire with no
Payload DTO.

**The new shape**: `App\Component\Document` with three contracts
(`DocumentRendererInterface`, `HtmlRendererInterface`,
`PdfEngineInterface`), five DTOs, `WkhtmlToPdfEngine` byte-
identical to legacy, `RemotePdfEngine` for Gotenberg, and
`ConfigurablePdfEngine` dispatching on `PDF_ENGINE` with a
default-off match. Templates use `{{ assetBasePath }}/...`
exclusively.

**What was deliberately left ugly** (seven items at HEAD):
1. `Component\PdfGenerator\Object/*` view classes still walk the
   entity graph (5 files survive).
2. Driver certificate has no Payload DTO.
3. `LeaseAgreementPdfController` builds `Response` inline.
4. Helm chart has only `PDF_BINARY` + `PDF_ENABLE_XVFB`. No
   `PDF_ENGINE`. No `GOTENBERG_BASE_URL`.
5. PHP Dockerfile still installs `wkhtmltopdf xvfb`.
6. `DeliveryHandoverPdfService::generate(): string` still leaks raw
   bytes to the email seam.
7. `config/services.yaml` grew to ~96 lines instead of being
   extracted to a per-component config.

**What kind of article is needed**: a practical case study, not a
clean-architecture sermon. Concrete, commit-anchored, partial,
honest. Target 2500-3500 words. 8 quotable code blocks (paths in
the index file).

**What files to inspect first** (in order):
1. `docs/article-handoff/02-storyline.md` — the engineering
   narrative.
2. `docs/article-handoff/04-strongest-commits.md` — the 10 commit
   anchors.
3. `docs/article-handoff/07-tradeoffs-and-leftovers.md` — the
   honesty backbone.
4. `docs/article-handoff/05-code-example-index.md` — the code-
   example map.
5. `docs/article-handoff/08-article-outline.md` — the structure
   to write to.
6. `docs/article-handoff/09-do-not-overclaim.md` — the guardrails
   on what claims the repo supports.

**Themes that matter most**:
- The real problem was rarely the engine; it was the assumptions
  the engine hid (CDN fonts, `file://` URLs, wkhtmltopdf in the
  PHP image).
- Three callers migrated in three different shapes — preserved
  deliberately.
- The architecture pass produced what the implementation pass
  deleted (`TemplateRegistry` introduced in commit 01, deleted in
  commit 09 — same branch, before review).
- Cleanup belongs late. Commit 07 (deletion) is the test of
  commits 04 + 05 (migrations). 5 deletions deferred to commit 13.
- Code change shipped; ops change didn't. `PDF_ENGINE=gotenberg`
  is never set in any committed config. Helm chart unchanged.

**What to avoid**:
- "We swapped wkhtmltopdf for Gotenberg." We didn't. We made it
  possible.
- "The PDF subsystem is now clean." It's bounded, not clean.
- "All callers were unified." They weren't, on purpose.
- "We removed wkhtmltopdf from the PHP image." We didn't.
- Phrases: "best practice", "clean architecture", "enterprise-
  grade", "future-proof", "we solved".

**Strongest commit anchors** (use these 5-7 for code examples):
- `2b43e93` (Plan 01) — three contracts + five DTOs + speculative
  TemplateRegistry.
- `f16de0f` (Plan 04) — first cut-over, both routes coexist,
  tests land here.
- `b1b629b` (Plan 05) — wrapper-stable-API at the email seam.
- `e3b0203` (Plan 06b) — `ConfigurablePdfEngine` `match($engine)`
  default-off dispatch.
- `12f2cc2` (Plan 07) — consequence-bearing deletion of 8 files;
  5 deferred.
- `4501aeb` (Plan 09) — speculative-API delete (architecture-pass
  → implementation-pass prune).
- `3b99f4c` + `8b00246` (Plans 10b + 11) — template substitution
  + nginx asset route.
- `7ca2eca` (Plan 13) — final cut-over, no Payload DTO for
  certificate, 5 deferred legacy classes deleted.

**Strongest code examples** (paths in
`05-code-example-index.md`):
- Old smell: `lease-agreement.html.twig` before vs. after 10b
  (Google Fonts link → local `@font-face`).
- New shape: the three `App\Component\Document\Contract\*Interface`
  files side by side.
- Wrapper trick: `DeliveryHandoverPdfService::getResponse()` body
  before vs. after 05 (signature unchanged; body now uses
  `DocumentRenderer` + `DocumentResponseFactory`).
- Default-off engine: `ConfigurablePdfEngine` whole class.
- Honesty: `infra/charts/fleetbase-api/values.yaml` (5 lines, no
  `PDF_ENGINE` in sight).
- Honesty: `DriverCertificateService::downloadCertificate` body
  showing `templateVariables['object'] = $certificateObject`.

**Tone**: confident about what was done; honest about what wasn't;
specific about why. Quote commits and grep results, not theory.

**Closing claim** (the only "general" claim this case strongly
supports): real refactors converge slowly, and that's a feature.

## (paste-to-here)

---

## How long is this in the new chat?

About 800 tokens. Pasteable.

## When this file is out of date

If commit hashes change (e.g. another rebase), regenerate the
"Strongest commit anchors" section with the new hashes. Everything
else is stable.
