# Known simplifications

This document records every place where the synthetic baseline
deliberately reduces something that exists in the
`docs/pdf-refactor-anonymized/source-snapshots/before/` snapshot. Each
entry is a place where an honest reader of the future case-study
article would otherwise rightfully ask "is this faithful?".

The rule for inclusion: if a future commit-by-commit refactor would
have to *touch* the omitted thing, it has to be present here in some
form. If the omitted thing is orthogonal to the smell story, it is
allowed to be reduced — but listed below.

## 1. `LeaseService` is reduced to one method

**Anonymized snapshot.** `before/component/src/Service/Lease/LeaseService.php`
has a `FIDELITY NOTE` flagging that the real class is ~1500 lines of
unrelated god-service surface (CRUD, pricing, status transitions,
admin operations, etc.).

**Synthetic baseline.** Only `getLeaseAgreementPdf()` and the
`findOrCreateLeaseAgreementConfig()` helper are reconstructed. The
1500 lines of unrelated surface are not present.

**Why it's fine.** The smell ("a god service builds the Symfony
`Response` inline for one PDF flow") is fully reproducible from this
single method. The surrounding bulk would only make the file harder
to quote in the article.

**FIDELITY NOTE in the file.** Yes — head of the synthetic file has
the same shape as the anonymized one.

## 2. `DeliveryHandoverObject` has a representative subset of fields

**Anonymized snapshot.** `~250 lines, ~60 typed fields walking the
DeliveryHandover entity graph` per the `FIDELITY NOTE`.

**Synthetic baseline.** ~30 representative fields reconstructed. The
shape of the constructor (deep entity-graph reads, lazy-collection
walks) is preserved, including the `MAPS_URL` constant and the
`str_replace('{address}', ...)` URL build.

**Why it's fine.** The smell ("entity-graph traversal at PDF-build
time") is fully reproducible from any subset that walks at least
2-3 deep associations. Including all 60 would not deepen the case
study.

**FIDELITY NOTE in the file.** Yes — preserved from the anonymized
copy.

## 3. `LeaseAgreementObject::getDefaults()` legal-clause text

**Anonymized snapshot.** Already reduced to one synthetic sentence per
clause to avoid quoting real product copy. The anonymized note flags
the original as multi-paragraph customer-facing legal copy.

**Synthetic baseline.** Same one-sentence-per-clause shape preserved.
This is not a further reduction; it matches the anonymized state
exactly.

**Why it's fine.** Per `glossary/do-not-publish-verbatim.md` item 3,
the synthetic public version should make sure no synthetic phrase
echoes the original product copy.

## 4. Pickup / Return-only handover templates are stubs

**Anonymized snapshot.** Three handover variants are
referenced — `FullDeliveryHandoverTemplate`, `PickupHandoverTemplate`,
`ReturnHandoverTemplate`. Only `Full` has an explicit body in
`before/templates/.../full-delivery-handover.html.twig`; the other
two are described as "identical-shape" wrappers in the source-pack
README.

**Synthetic baseline.** All three PHP wrapper classes exist with the
same identical-shape constructor signature. The Twig templates
`pickup-handover.html.twig` and `return-handover.html.twig` exist
but only include a representative subset of partials; the smell
preserved is the asymmetry between the three caller flows, not the
three handover variants themselves.

**Why it's fine.** Smell #7 ("three callers, three shapes") is about
the caller layer (`LeaseService` / `DeliveryHandoverPdfService` /
`DriverCertificateService`), not the three handover variants on the
same caller.

## 5. Symfony Forms reduced to plain DTOs / value objects

**Anonymized snapshot.** Uses `LeaseAgreementType` (Symfony FormType)
and `DownloadHandoverPdfForm` for input handling.

**Synthetic baseline.** Uses minimal request DTOs / value objects
(`LeaseAgreementForm`, `DownloadHandoverPdfForm`) without the full
Symfony FormType machinery for the agreement form. The Symfony Form
component is **not** added as a Composer dependency to keep the
synthetic project boot-light. The agreement-config update endpoint
is omitted; only the *download* path matters for the PDF smell.

**Why it's fine.** The PDF refactor narrative does not touch
form-handling. The form layer is orthogonal to the smell story.

## 6. Multi-environment helm-values shape replaced with single env

**Anonymized snapshot.**
`before/config/helm-values.excerpt.yaml` preserves the multi-env
shape (preview / staging / prod / demo). The README explicitly flags
this as risky for a public release in
`glossary/do-not-publish-verbatim.md` item 2.

**Synthetic baseline.** A single-environment minimal example at
`infra/charts/fleetbase-api/values.yaml`. The PDF-relevant lines
(`PDF_BINARY: /usr/bin/wkhtmltopdf`, `PDF_ENABLE_XVFB: true`,
`efs_location:`) are preserved. The multi-env shape is dropped.

**Why it's fine.** The smell ("helm hard-codes wkhtmltopdf") is fully
reproducible from a single env. Per the anonymization README, the
multi-env shape was the riskiest item.

## 7. Templates reduced to representative slices

**Anonymized snapshot.** `lease-agreement.html.twig` and
`base-delivery-handover.html.twig` have `FIDELITY NOTE` blocks
flagging that ~600 lines of CSS were truncated for brevity.

**Synthetic baseline.** Templates rebuilt around the anonymized slices
plus enough body markup to render *some* representative output. The
external dependencies (Google Fonts link, CDN logo, file:// font
URLs) are preserved exactly as in the anonymized state. The CSS bulk
is intentionally kept minimal — adding 600 lines of placeholder CSS
would not deepen the smell story.

**Why it's fine.** Smells #4 and #5 are entirely about the asset
references at the top of the template, not the body.

## 8. `mikehaertl/wkhtmlto` runtime requirement

**Anonymized snapshot.** Lists `mikehaertl/wkhtmlto` as a Composer
dependency (the source pack does not include the package itself).

**Synthetic baseline.** Lists `mikehaertl/phpwkhtmltopdf` (the same
upstream Composer name) in `composer.json`. The wkhtmltopdf binary
is **not** assumed to be present on dev machines — `bin/console`
will boot the kernel even without it; only actually generating a
PDF would fail. The baseline-notes scope explicitly says "shape, not
running PDFs end-to-end".

**Why it's fine.** The PDF byte-string in `PdfGenerator::generate()`
is preserved verbatim. Whether wkhtmltopdf is on the host is
runtime-only and orthogonal to the static smell shape.

## 9. Skipped layers

The synthetic project does not include:

- Behat tests / `.feature` files (the `analysis/article-notes.md`
  references them by path but no Behat scenarios are reconstructed),
- Psalm / php-cs-fixer / phpstan configs,
- the `mjml.api_id` / `mjml.api_key` / unrelated parameters from the
  central `services.yaml` (they were already truncated in the
  anonymized excerpt with `# ... unrelated parameters omitted ...`),
- the full `composer.json` of the original (e.g. NelmioApiDocBundle,
  LexikJWT, etc.) — only what the BEFORE PDF flow needs to compile,
- security / auth (no user table, no JWT).

These are not reductions of the smell story; they are reductions of
the orthogonal surface that the case study does not touch.

## 10. Doctrine entity field set is minimal

**Anonymized snapshot.** Entities like `Lease`, `LeaseQuote`,
`LeaseVehicle`, `DriverCertificate` exist with full production field
sets.

**Synthetic baseline.** Each entity has only the fields the
`Object/...` view-builders actually read. No migrations beyond the
schema-create. No actual production-grade indexes / cascades.

**Why it's fine.** The smell ("Object classes walk the entity graph
at PDF-build time") is reproducible from any field set that exposes
2-3 deep associations. Adding more fields would not deepen the case
study.

## 11. SQLite instead of MySQL

**Anonymized snapshot.** Uses MySQL (see
`before/docker/docker-compose.yml` — service `api-mysql`).

**Synthetic baseline.** Uses SQLite for local dev so the synthetic
project can boot without a database container.

**Why it's fine.** The PDF smell story is DB-vendor-agnostic. The
docker-compose excerpt at `infra/docker/docker-compose.yml` still
declares `api-mysql` as in the anonymized state — the smell story
about "no PDF service container alongside `api-php` / `api-nginx`
/ `api-mysql` / `api-redis` / `api-mail`" is preserved literally.
Local SQLite is for dev convenience only.
