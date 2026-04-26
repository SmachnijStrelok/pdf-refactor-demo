# Step 09 — Remove dead `TemplateRegistry` and unused `createInlineResponse`

## 1. Planned goal

Delete the speculative API introduced in commit 1 that no real
consumer wired. Per `docs/refactor/refactor-plan.md` § D commit 09.

## 2. Actual changes made

```
Deleted:   src/Component/Document/Contract/TemplateRegistryInterface.php
           src/Component/Document/Template/TemplateRegistry.php

Edited:    src/Component/Document/Service/DocumentResponseFactory.php
            (removed createInlineResponse method)
           tests/Unit/Component/Document/DocumentResponseFactoryTest.php
            (removed testCreateInlineResponseSetsInlineDisposition)
```

## 3. What was intentionally not changed

`TemplateNotFoundException` stays — even though the registry that
referenced it is gone, leaving the exception in place mirrors the
after-snapshot exactly (it was never referenced by the registry's
deletion in the chronicle either).

## 4. Verification performed

- `php -l` clean.
- `composer dump-autoload` clean.
- `cache:warmup` succeeds.
- `grep -rE 'TemplateRegistry|createInlineResponse' src/ tests/` → 0.

## 5. Compatibility check

- All sections green; no behavioural change.

## 6. Honest self-review

1. Speculative-API deletion lands per the architecture-pass /
   implementation-pass article angle. No surprises.
2. **Status**: COMPLETE.

## 7. Resulting state

Phase 5 is complete. `Component\Document` exposes only what is
consumed.

## 8. Commit hash

(Filled after commit lands.)

## 9. Commit message

```
Remove dead TemplateRegistry and unused createInlineResponse

Step 9 of 16 (Phase 5 close). Deletes the speculative API introduced
by commit 1 that no real consumer wired:

  Component\Document\Contract\TemplateRegistryInterface
  Component\Document\Template\TemplateRegistry
  Component\Document\Service\DocumentResponseFactory::createInlineResponse

The architecture-pass produced a registry abstraction in case multiple
modules ended up sharing the same Twig templates. None of the four
migrations needed it — template selection ended up in per-flow
*TemplateProvider classes that return a TemplateDefinition directly.
Same story for createInlineResponse: the after-snapshot's call sites
all use createDownloadResponse.

Article angle: the architecture-pass produces speculative API; the
implementation-pass deletes it. Prune within the same branch before
review.
```
