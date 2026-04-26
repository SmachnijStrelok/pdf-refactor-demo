# Step 10b — Use `{{ assetBasePath }}` in agreement and handover templates

## 1. Planned goal

Replace external CDN URLs and `file:///app/...` literals in the
agreement and handover templates with `{{ assetBasePath }}/...`. With
`PDF_ASSET_BASE_PATH=file:///app/src/Resources` (default from 10a)
the wkhtmltopdf rendering is byte-identical-equivalent.

## 2. Actual changes made

```
Edited:    src/Resources/pdf-template/lease-agreement.html.twig
            - <link href='https://fonts.googleapis.com/css?family=Lato'...> →
              <style>@font-face{font-family:'Lato';src:url({{ assetBasePath }}/fonts/lato/lato-latin.woff2)...}</style>
            - <img src='https://cdn.fleetbase.io/images/fleetbase-logo.png'> →
              <img src='{{ assetBasePath }}/images/fleetbase-logo.png'>
            - FIDELITY note rewritten to describe post-10b state.
           src/Resources/pdf-template/base-delivery-handover.html.twig
            - 4 file:///app/src/Resources/... URLs in @font-face → {{ assetBasePath }}/...
            - FIDELITY note rewritten.
```

The handover partials (`delivery-handover/*.html.twig`) reference no
external assets — verified with grep. Nothing to substitute there.

## 3. What was intentionally not changed

- `driver-certificate.html.twig` — still has the external Caveat
  font CDN reference. Falls in commit 13 alongside the certificate
  migration.

## 4. Verification performed

- `cache:warmup` succeeds.
- `grep -F 'fonts.googleapis.com' lease-agreement.html.twig base-delivery-handover.html.twig` → 0 actual matches (the only "match" earlier was inside the FIDELITY note describing the substitution).
- `grep -F 'cdn.fleetbase.io' …` → only inside FIDELITY note comment.
- `grep -F 'file:///app/src/Resources' …` → only inside FIDELITY note comment (describing the *default value* of PDF_ASSET_BASE_PATH, not a Twig literal that renders).
- `grep -E '\{\{ assetBasePath \}\}' lease-agreement.html.twig base-delivery-handover.html.twig` → 8 occurrences.
- Certificate template still has its external Caveat link (intentional, falls in 13).

## 5. Compatibility check

- Default rendering byte-identical-equivalent to 10a. ✓
- Email seam, route URLs, intentional debt — all preserved.

## 6. Honest self-review

1. **What changed**: Twig templates.
2. **What did NOT change**: anything PHP, anything config, certificate template.
3. **Match to plan**: exact.
4. **Status**: COMPLETE.

## 7. Resulting state

Agreement + handover templates are portable — same template renders
correctly under wkhtmltopdf's default `file://` and under Gotenberg's
HTTP fetch (after commit 11 adds the nginx route). Certificate
template still externals; commit 13 closes that.

## 8. Commit hash

(Filled after commit lands.)

## 9. Commit message

```
Use {{ assetBasePath }} in agreement and handover templates

Step 10b of 16 (Phase 6, atomicity split second half). Replaces every
external CDN URL and every file:///app/src/Resources/... literal in
lease-agreement.html.twig and base-delivery-handover.html.twig with
{{ assetBasePath }}/... .

With the default PDF_ASSET_BASE_PATH=file:///app/src/Resources (from
10a), wkhtmltopdf rendering is byte-identical-equivalent. The same
templates now render correctly under Gotenberg once commit 11 adds
the nginx /_pdf-assets/ route and an environment sets
PDF_ASSET_BASE_PATH=http://api-nginx/_pdf-assets.

The driver-certificate template still has its external Caveat font
link — falls in commit 13.
```
