# Step execution template

Reusable structure for executing each commit in Step 1.5. Copy the
template below into a working note (or just walk it mentally) for
every commit in `commit-sequence.md`. Do not skip sections — the
template's value is the consistency, not the prose.

The template is intentionally short. Per-commit detail lives in
`refactor-plan.md` § D; per-commit invariants live in
`compatibility-checklist.md`.

---

## Step [N] — [title]

### 1. Goal

One sentence stating what this commit accomplishes. Copy from
`commit-sequence.md` "Purpose" column or `refactor-plan.md` § D.
Do not invent a new goal — if it is not in the plan, the plan is
wrong.

### 2. Files / directories expected to change

List exactly what is created, edited, or deleted. Pull the list from
`refactor-plan.md` § D for this commit. Anything that must change but
is missing from the list is a sign that the plan needs updating
**before** code is written.

```
Created:   <path>
           <path>

Edited:    <path>
           <path>

Deleted:   <path>
           <path>
```

### 3. What must stay untouched

List from `refactor-plan.md` § D "What must NOT change" plus relevant
items from `compatibility-checklist.md`. Examples per commit:

- The legacy `Component\PdfGenerator\PdfGenerator` (commits 1–6).
- `DeliveryHandoverEmailService::prepareAttachments(...)` (every commit).
- `Component\PdfGenerator\Object\*` (every commit).
- `infra/docker/php/Dockerfile` and `infra/charts/fleetbase-api/values.yaml`
  (every commit — intentional debt #4 + #5).

### 4. Implementation notes

Brief notes that go beyond "edit this file":

- Byte-string preservation requirements (e.g. commit 3's wkhtmltopdf
  invocation array must be character-by-character identical to the
  legacy `PdfGenerator::generate` block).
- Constructor argument order conventions (e.g. `ConfigurablePdfEngine`
  takes `string $engine` first, then the two `PdfEngineInterface`
  slots).
- Default values that must hold (e.g. `pdf.engine` parameter defaults
  to `'wkhtmltopdf'`).
- Anything ambiguous in the plan that needs a judgement call.

### 5. Verification

Run all of:

a. **Smoke check** from `compatibility-checklist.md` § I — five
   always-must-pass commands.
b. **Per-commit verification** from `refactor-plan.md` § D for this
   commit and from the corresponding entry in `commit-sequence.md`.
c. **Tests** from `compatibility-checklist.md` § H if any are added
   or expected to pass at this point.

Record the actual output of each verification step. If any step
fails, **do not commit**. Diagnose; the issue is in the
implementation or in the plan, not in skipping the check.

### 6. Compatibility check

Walk `compatibility-checklist.md` sections A–G and confirm every
applicable invariant still holds. Specifically:

- Section A: routes registered (3 baseline routes, +1 module route
  after commit 4).
- Section B: pinned signatures still present.
- Section C: parameter defaults correct.
- Section D: template asset state matches the expectation for this
  commit's stage.
- Section E: PDF engine state matches.
- Section F: template directories unchanged.
- Section G: container/runtime state matches.

### 7. Honest self-review

Answer these in plain text — not as a checklist to tick, but as a
genuine review:

1. What exactly did I change in this commit?
2. What did I intentionally NOT change?
3. Did I violate any of the "stays untouched" items?
4. Did I introduce code that the plan does not call for?
5. Did I "fix" any of the intentional-debt items?
6. Is the resulting state exactly the "Resulting state" described
   in `refactor-plan.md` § D for this commit?

If #3, #4, or #5 is yes, **revert the offending change** before
committing. If #6 is no, decide whether the plan was wrong (update
the plan) or the implementation was wrong (fix the implementation).

### 8. Commit message

Use the exact message from `commit-sequence.md`. For example, commit
01:

```
Introduce shared Document rendering contracts and DTOs

Step 1 of 13 in the synthetic PDF refactor case study. Adds the new
App\Component\Document namespace with three contracts
(DocumentRendererInterface, HtmlRendererInterface, PdfEngineInterface),
five DTOs (RenderDocumentRequest, TemplateDefinition, PageLayout,
RenderedHtml, GeneratedDocument), three exception classes, the
DocumentRenderer orchestrator, the DocumentResponseFactory, and the
speculative TemplateRegistry/Interface (deleted later in commit 9).

Zero callers wired. Legacy App\Component\PdfGenerator is the only
active PDF path.

Co-Authored-By: Claude Opus 4.7 (1M context) <noreply@anthropic.com>
```

The body is short, factual, and references the plan. The "speculative
... deleted later in commit 9" line is intentional — the case study
explicitly preserves the architecture-pass / implementation-pass
drift; the commit message acknowledges it up front.

### 9. Resulting state

Copy from `refactor-plan.md` § D for this commit. The resulting state
description is what the next commit's "Depends on" column points
back to. If the resulting state does not match the plan, do not
proceed to the next commit.

---

## Quick checklist (one-line version)

- [ ] Files changed match the plan's "Touches" list.
- [ ] Files in "What must NOT change" untouched.
- [ ] Smoke-check § I (compatibility-checklist) passes.
- [ ] Per-commit verification (commit-sequence.md) passes.
- [ ] Compatibility-checklist sections A–G hold.
- [ ] No intentional-debt items "fixed" by mistake.
- [ ] Commit message = the one in commit-sequence.md.
- [ ] Resulting state matches the plan.

If every item is checked, run `git commit` and move to the next
step. If any item fails, fix and re-run the entire template. Do not
"defer" a failure to the next commit.
