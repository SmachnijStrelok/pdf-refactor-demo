# Step 06c — Add Gotenberg dev container

## 1. Planned goal

Add `api-gotenberg` to `infra/docker/docker-compose.yml` so developers
can exercise `RemotePdfEngine` end-to-end against a local Gotenberg
instance. No code change.

## 2. Actual changes made

- **Edited**: `infra/docker/docker-compose.yml` — adds `api-gotenberg`
  service (`gotenberg/gotenberg:8`, exposes port 3000, on the `php`
  network).

## 3. Files / directories changed

```
Edited:    infra/docker/docker-compose.yml
```

## 4. What was intentionally not changed

- Code, `.env*`, `services.yaml` — none.
- `infra/docker/php/Dockerfile` — still installs wkhtmltopdf
  (intentional debt #5).
- `infra/charts/fleetbase-api/values.yaml` — untouched (intentional
  debt #4).

## 5. Verification performed

- `grep -nE 'api-gotenberg' infra/docker/docker-compose.yml` → 2
  matches (service key + container_name).
- `bin/console debug:router` — 4 routes (unchanged from 06b).

## 6. Compatibility check

- All compatibility-checklist sections green; default rendering
  unchanged.

## 7. Honest self-review

1. **What changed**: 1 yaml block in dev compose.
2. **Match to plan**: exact.
3. **Status**: COMPLETE.

## 8. Resulting state

Phase 3 is complete. Dev compose has Gotenberg; nothing exercises it
unless `PDF_ENGINE=gotenberg` is explicitly set. The synthetic plan
has **no commit that flips that env var** — that lives outside this
repo per intentional debt #4.

## 9. Commit hash

(Filled after commit lands.)

## 10. Commit message

```
Add Gotenberg dev container

Step 6c of 16 (Phase 3 close). Adds the api-gotenberg service to
infra/docker/docker-compose.yml (gotenberg/gotenberg:8, on the php
network, exposes port 3000) so developers can exercise the Gotenberg
path end-to-end against a local container.

No code change. infra/docker/php/Dockerfile still installs wkhtmltopdf
(intentional debt #5). The helm chart still has only PDF_BINARY +
PDF_ENABLE_XVFB (intentional debt #4).
```
