# Step 12 — Add Document component documentation, mark `PdfGenerator` as legacy

## 1. Planned goal

Document the new component and mark the legacy as superseded.

## 2. Actual changes made

```
Created:   docs/components/document.md
           docs/components/pdf_generator.md (legacy notice)
```

## 3. What was intentionally not changed

Code, config, templates — none. Docs only.

## 4. Verification

Files exist; markdown lints clean (no broken links).

## 5. Compatibility check

Trivial — docs only.

## 6. Status

COMPLETE.

## 7. Resulting state

Future contributors picking up the project see the `Component\Document`
description and a clear "do not add new code here" notice on the
legacy. Documentation lag visible in the commit history (commit 12
lands after the cleanup but before the final certificate migration).

## 8. Commit hash

(Filled after commit lands.)

## 9. Commit message

```
Add Document component documentation, mark PdfGenerator as legacy

Step 12 of 16 (Phase 7 — docs). Adds:
  docs/components/document.md  — describes the new shared component
  docs/components/pdf_generator.md — legacy notice listing the
                                     surviving Object/Helper classes

The doc lands after the migration, the cleanup, and the asset
hardening — that order is what migration-decisions.md calls "the
documentation lag". The certificate migration in commit 13 will need
a one-line update to pdf_generator.md after it deletes the remaining
classes.
```
