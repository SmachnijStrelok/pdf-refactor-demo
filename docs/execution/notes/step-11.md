# Step 11 — Add nginx PDF asset route

## 1. Planned goal

nginx serves `/_pdf-assets/(.+\.(woff2|woff|ttf|svg|png|jpg))$` from
`/app/src/Resources/$1` with `Access-Control-Allow-Origin: *`. Adds
the "uncomment to flip" hint in `.env.dist`.

## 2. Actual changes made

```
Edited:    infra/docker/nginx/nginx-fleetbase.conf
            (+ /_pdf-assets/... location, before the catch-all `location /`)
            (FIDELITY note rewritten for post-11 state)
           .env.dist
            (+ commented #PDF_ENGINE=gotenberg + #PDF_ASSET_BASE_PATH=http://api-nginx/_pdf-assets)
```

## 3. What was intentionally not changed

- Default rendering. `PDF_ENGINE` default still `wkhtmltopdf`.
  `PDF_ASSET_BASE_PATH` default still `file:///app/src/Resources`.
- `infra/docker/php/Dockerfile` — still installs wkhtmltopdf
  (intentional debt #5).
- `infra/charts/fleetbase-api/values.yaml` — untouched (intentional
  debt #4).

## 4. Verification performed

- `grep -nE '/_pdf-assets/' infra/docker/nginx/nginx-fleetbase.conf` → 1 match.
- `grep -nE 'Access-Control-Allow-Origin' …` → 1 match.
- `.env.dist` shows the two-line uncomment-to-flip example.
- `cache:warmup` succeeds (no app code touched).

## 5. Compatibility check

- All sections green; default rendering unchanged; nginx config
  ordering correct (asset regex before the catch-all `try_files` rule).

## 6. Honest self-review

1. **Match to plan**: exact.
2. **Realism preserved?** Yes — completes the runtime story for
   Gotenberg without flipping anything live.
3. **Status**: COMPLETE.

## 7. Resulting state

Gotenberg can now fetch template assets over HTTP. Nothing forces it
to. The plan still does **not** contain a commit that flips
`PDF_ENGINE=gotenberg` in any committed config — that lives outside
this repo per intentional debt #4.

## 8. Commit hash

(Filled after commit lands.)

## 9. Commit message

```
Add nginx PDF asset route and document the gotenberg flip

Step 11 of 16 (Phase 6 — runtime). Adds an nginx location block at
/_pdf-assets/(.+\.(woff2|woff|ttf|svg|png|jpg))$ that aliases to
/app/src/Resources/$1 with Access-Control-Allow-Origin: * . The
extension whitelist blocks PHP execution.

Adds two commented lines to .env.dist showing how to flip a
development environment to Gotenberg mode:
  PDF_ENGINE=gotenberg
  PDF_ASSET_BASE_PATH=http://api-nginx/_pdf-assets

Default rendering is unchanged. infra/docker/php/Dockerfile still
installs wkhtmltopdf (intentional debt #5); the helm chart still has
only PDF_BINARY + PDF_ENABLE_XVFB (intentional debt #4).
```
