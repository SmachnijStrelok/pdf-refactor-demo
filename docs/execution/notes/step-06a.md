# Step 06a — Add Gotenberg HTTP client and remote PDF engine adapter

## 1. Planned goal

Introduce `GotenbergClient` and `RemotePdfEngine` as dead code; pin
`PdfEngineInterface → WkhtmlToPdfEngine` with an explicit alias to
avoid Symfony autowiring ambiguity now that two implementers exist.

## 2. Actual changes made

- **New**: `GotenbergClient.php`, `RemotePdfEngine.php`.
- **Edited**: `config/services.yaml` — adds `gotenberg.base_url`
  parameter, `env(GOTENBERG_BASE_URL)` default, `GotenbergClient`
  service entry, explicit `PdfEngineInterface → WkhtmlToPdfEngine`
  alias.
- **Edited**: `.env.dist` and `.env` — add `GOTENBERG_BASE_URL`.

## 3. Files / directories changed

```
Created:   src/Component/Document/Pdf/GotenbergClient.php
           src/Component/Document/Pdf/RemotePdfEngine.php

Edited:    config/services.yaml
           .env.dist
           .env

Deleted:   (none)
```

## 4. What was intentionally not changed

- `ConfigurablePdfEngine` — does not exist yet (commit 06b).
- `PDF_ENGINE` env var — does not exist yet (commit 06b).
- `docker-compose.yml` — no `api-gotenberg` container yet (commit 06c).
- All callers, all templates, all infrastructure config (`Dockerfile`,
  helm) — untouched.

## 5. Verification performed

- `php -l` on every src/ file → no errors.
- `composer dump-autoload` → succeeds.
- `bin/console debug:container 'App\Component\Document\Pdf\GotenbergClient'`
  resolves with `$gotenbergBaseUrl='%gotenberg.base_url%'`.
- `bin/console debug:container 'App\Component\Document\Pdf\RemotePdfEngine'`
  resolves.
- `bin/console debug:container 'App\Component\Document\Contract\PdfEngineInterface'`
  resolves to **`WkhtmlToPdfEngine`** (the explicit alias keeps the
  pre-06a behaviour while two implementers exist).

## 6. Compatibility check

- All compatibility-checklist sections green; no behavioural change.

## 7. Honest self-review

1. **What changed**: 2 new classes + service wiring + 1 env var.
2. **What did NOT change**: any behaviour. With `PdfEngineInterface`
   still aliased to `WkhtmlToPdfEngine`, every consumer behaves
   exactly as after commit 03.
3. **Match to plan**: exact.
4. **Touch future-step concerns?** No — split commit 06 specifically
   to keep this step adapter-only.
5. **Compatibility intact?** Yes.
6. **Realism preserved?** Yes — the explicit alias is the kind of
   artefact you only see when two implementers coexist temporarily.
   It will be replaced in 06b when `ConfigurablePdfEngine` becomes
   the alias target.
7. **Repo working?** Yes.
8. **Status**: COMPLETE.

## 8. Resulting state

Two `PdfEngineInterface` implementers exist (`WkhtmlToPdfEngine`,
`RemotePdfEngine`). The explicit alias keeps `WkhtmlToPdfEngine` the
active one. `GotenbergClient` is wired but unused.

## 9. Commit hash

(Filled in after `git commit` lands.)

## 10. Commit message

```
Add Gotenberg HTTP client and remote PDF engine adapter

Step 6a of 16 (Phase 3 — additive engine introduction). Adds
GotenbergClient (multipart cURL POST helper for the Gotenberg
HTML-to-PDF endpoint) and RemotePdfEngine (PdfEngineInterface
implementation that delegates to GotenbergClient).

Both classes are dead code on disk: nothing routes through them yet.
The dispatch logic that activates them lands in commit 6b.

Adds gotenberg.base_url parameter and GOTENBERG_BASE_URL env var
(default 'http://api-gotenberg:3000', meaningful inside the dev
docker-compose network in commit 6c).

Pins PdfEngineInterface → WkhtmlToPdfEngine with an explicit alias.
Without it, Symfony autowiring would fail on ambiguity now that two
implementers exist. The alias is replaced in commit 6b.
```
