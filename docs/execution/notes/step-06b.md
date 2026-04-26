# Step 06b — Wire `ConfigurablePdfEngine` dual-mode dispatch

## 1. Planned goal

Add `ConfigurablePdfEngine` and flip the `PdfEngineInterface` alias to
it. Add `pdf.engine` parameter and `PDF_ENGINE` env var with default
`'wkhtmltopdf'`. Default rendering is byte-identical to 06a.

## 2. Actual changes made

- **New**: `ConfigurablePdfEngine.php`.
- **Edited**: `config/services.yaml` — adds `pdf.engine` parameter,
  `env(PDF_ENGINE)` default, `ConfigurablePdfEngine` service entry,
  flips the `PdfEngineInterface` alias from `WkhtmlToPdfEngine` to
  `ConfigurablePdfEngine`.
- **Edited**: `.env.dist` and `.env` — add `PDF_ENGINE=wkhtmltopdf`.

## 3. Files / directories changed

```
Created:   src/Component/Document/Pdf/ConfigurablePdfEngine.php

Edited:    config/services.yaml
           .env.dist
           .env

Deleted:   (none)
```

## 4. What was intentionally not changed

- `infra/docker/docker-compose.yml` — `api-gotenberg` still absent;
  arrives in 06c.
- All callers, all templates, all infrastructure (php Dockerfile,
  helm) — untouched.
- Default behaviour: `match($engine)` falls through to `default` arm
  with `PDF_ENGINE=wkhtmltopdf`; output byte-identical to 06a.

## 5. Verification performed

- `php -l` on every src/ file → no errors.
- `bin/console debug:container 'App\Component\Document\Pdf\ConfigurablePdfEngine' --show-arguments`
  shows `$engine='%pdf.engine%'`, both engines wired by name.
- `bin/console debug:container 'App\Component\Document\Contract\PdfEngineInterface'`
  resolves to **`ConfigurablePdfEngine`** (alias updated from 06a's
  `WkhtmlToPdfEngine`).

## 6. Compatibility check

- All compatibility-checklist sections green. Default rendering
  behaviour unchanged.

## 7. Honest self-review

1. **What changed**: 1 new class + 3 services.yaml entries + 1 env var.
2. **Match to plan**: exact.
3. **Touch future-step concerns?** No — split commit 06 specifically
   to keep this step dispatch-only.
4. **Compatibility intact?** Yes — default arm of `match` keeps
   `WkhtmlToPdfEngine` active.
5. **Realism?** Yes — the alias flip from one concrete to another is
   exactly the kind of artefact you only see when adding a switch.
6. **Status**: COMPLETE.

## 8. Resulting state

`PdfEngineInterface` resolves to `ConfigurablePdfEngine`, which
dispatches based on `PDF_ENGINE`. Default `'wkhtmltopdf'` keeps every
existing environment behaving exactly as before.

## 9. Commit hash

(Filled after `git commit` lands.)

## 10. Commit message

```
Wire ConfigurablePdfEngine dual-mode dispatch

Step 6b of 16 (Phase 3). Introduces ConfigurablePdfEngine, which
match($engine)-dispatches between WkhtmlToPdfEngine and
RemotePdfEngine based on the PDF_ENGINE env var. Default
'wkhtmltopdf' keeps every environment behaving exactly as before.

Adds pdf.engine parameter and env(PDF_ENGINE) default. Flips the
PdfEngineInterface alias from WkhtmlToPdfEngine (set in 6a) to
ConfigurablePdfEngine.

Default arm of the match falls through to WkhtmlToPdfEngine —
output byte-identical to 6a. The Gotenberg path is dead until
someone explicitly sets PDF_ENGINE=gotenberg, which intentional
debt #4 keeps out of this repo (helm/CI concern).
```
