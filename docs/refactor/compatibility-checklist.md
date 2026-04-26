# Compatibility checklist

Persistent invariants the synthetic project must satisfy through the
entire 13-commit refactor sequence. Each future commit must be checked
against this list before being committed; the project must remain in a
working state matching this checklist at every commit boundary.

If a commit naturally violates one of these invariants, the
**plan is wrong**, not the invariant. Re-plan the commit so the
invariant holds. Do not mark a commit as completed if any item fails.

The list is grouped by what it protects. Items marked **(falls at
commit N)** intentionally cease to be true after commit N; before that,
they must hold.

---

## A. Routes that must remain callable

`bin/console debug:router` must list, at minimum, these three legacy
admin routes throughout commits 1–6:

- `admin_lease_agreement_download` →
  `GET /admin/leases/{quoteId}/lease-agreement` →
  `Controller\Admin\LeaseAgreementController::downloadLeaseAgreement`.
  **(falls at commit 7)** — the legacy controller is deleted; the new
  per-agreement endpoint at the module-internal controller is the
  replacement (a different URL).
- `admin_delivery_handover_download` →
  `GET /admin/leases/{leaseId}/handover/download` →
  `Module\LeaseHandover\Controller\Admin\DeliveryHandoverController::downloadPdf`.
  **Stays for the entire sequence** — internals rewired in commit 5,
  URL never changes.
- `admin_driver_certificate_download` →
  `GET /admin/driver-academy/certificates/{certificateId}/download` →
  `Module\DriverAcademy\Controller\Admin\DriverCertificateController::downloadCertificate`.
  **Stays for the entire sequence** — internals rewired in commit 13,
  URL never changes.

A new module-internal route appears in commit 4 (`LeaseAgreementPdfController`).
After commit 7, this is the only way to download a lease agreement.

---

## B. Public service signatures that must not change

These method signatures are the pinned API of the refactor. Renames
or return-type changes to any of them break the migration.

| Class / method | Why pinned |
|---|---|
| `Module\LeaseHandover\Service\Admin\DeliveryHandoverPdfService::getResponse(Lease, DownloadHandoverPdfForm): Response` | Called by the controller; URL stable |
| `Module\LeaseHandover\Service\Admin\DeliveryHandoverPdfService::generate(Lease, DownloadHandoverPdfForm): string` | **Intentional debt #6** — consumed by `DeliveryHandoverEmailService::prepareAttachments(...)`. Return type stays `string` (raw PDF bytes), not `GeneratedDocument`. Falls **never** in this plan |
| `Module\LeaseHandover\Service\Admin\DeliveryHandoverPdfService::buildFileName(Lease, DownloadHandoverPdfForm): string` | Same caller; stays |
| `Module\LeaseHandover\Service\Admin\DeliveryHandoverEmailService::prepareAttachments(Lease, SendEmailForm): array` | Email seam; not touched |
| `Module\DriverAcademy\Service\Admin\DriverCertificateService::downloadCertificate(DriverCertificate): Response` | Controller delegates here; rewired in place in commit 13 |

---

## C. Config behaviour that must not break too early

Configurations that, if introduced/removed at the wrong commit, would
break the migration narrative or the runtime:

- `pdf.binary` and `pdf.enable_xvfb` parameters in
  `config/services.yaml` — present in baseline; **do not remove**
  before commit 7 (the legacy `PdfGenerator` consumes them) and
  **keep them** after commit 7 because `WkhtmlToPdfEngine` consumes
  them.
- `PDF_BINARY` and `PDF_ENABLE_XVFB` env vars in `.env`/`.env.dist`
  — same as above, present from baseline and never removed in this
  plan.
- `pdf.engine` parameter — introduced in commit 6b. Default
  `'wkhtmltopdf'`. **Must default to `wkhtmltopdf` at every later
  commit.** The plan does not contain a commit that flips the
  default.
- `pdf.asset_base_path` parameter — introduced in commit 10a. Default
  `'file:///app/src/Resources'`. **Must default to the literal
  legacy path** so wkhtmltopdf rendering works byte-identically
  after commit 10a.
- `gotenberg.base_url` parameter — introduced in commit 6a. Default
  `'http://api-gotenberg:3000'`. The default is only meaningful
  inside docker-compose; outside, Gotenberg is unreachable, and
  `PDF_ENGINE=wkhtmltopdf` keeps everything working anyway.

---

## D. Old asset-mode expectations (commits 1–10a)

Before commit 10b, every template must keep its baseline asset
references:

- `lease-agreement.html.twig` keeps
  `https://fonts.googleapis.com/css?family=Lato` and
  `https://cdn.fleetbase.io/images/fleetbase-logo.png`.
- `base-delivery-handover.html.twig` keeps the four
  `file:///app/src/Resources/fonts/...` URLs.
- `driver-certificate.html.twig` keeps
  `https://fonts.googleapis.com/css?family=Caveat`.

These references are removed *only* by commit 10b (agreement +
handover) and commit 13 (certificate). Do not move the asset work
earlier — the migration story relies on the engine + caller migration
being decoupled from the template work.

After commit 10a (no template changes yet):

- `src/Resources/fonts/` and `src/Resources/images/` exist with
  font/logo binaries committed.
- `pdf.asset_base_path` parameter is wired through both
  `*TemplateProvider` constructors into `templateVariables`.
- **Templates are still unchanged** — the new `assetBasePath`
  variable is dead data inside `templateVariables`.

After commit 10b:

- The agreement and handover templates use `{{ assetBasePath }}/...`.
- The certificate template still uses
  `https://fonts.googleapis.com/css?family=Caveat` until commit 13.

After commit 13:

- All three template families use `{{ assetBasePath }}/...`. **Zero**
  external CDN URLs and **zero** `file:///app/...` literals across
  the template tree.

---

## E. Old PDF-mode expectations (commits 1–6c)

Before commit 6a:

- `App\Component\PdfGenerator\PdfGenerator::generate(...)` is the only
  PDF render path. `App\Component\Document\Pdf\WkhtmlToPdfEngine`
  exists from commit 3 onward but has no caller.
- `bin/console debug:container 'App\Component\PdfGenerator\PdfGenerator'`
  resolves throughout commits 1–6c.

After commit 6a:

- Two `PdfEngineInterface` implementers exist (`WkhtmlToPdfEngine`
  and `RemotePdfEngine`); explicit alias keeps `WkhtmlToPdfEngine`
  the active one.

After commit 6b:

- `ConfigurablePdfEngine` is the active alias target. With
  `PDF_ENGINE=wkhtmltopdf` (the default) it falls through `match`'s
  `default` arm and dispatches to `WkhtmlToPdfEngine` — byte-identical
  output to commit 6a.

After commit 6c:

- `api-gotenberg` exists in the dev compose; nothing exercises it
  unless `PDF_ENGINE=gotenberg` is set explicitly. Default rendering
  is unchanged.

After commit 7:

- The four migrated `Pdf/*Template` wrappers, the two domain-named
  builders, the legacy controller, and the god service are gone.
- `App\Component\PdfGenerator\PdfGenerator`, `TwigRenderService`,
  `Pdf\PdfTemplateInterface`, `Pdf\LayoutConfig`, and
  `Pdf\DriverCertificateTemplate` **still exist** because
  `DriverCertificateService` still uses them. `bin/console
  debug:container 'App\Component\PdfGenerator\PdfGenerator'` must
  still resolve. (Synthetic-plan divergence from the literal
  `commit-timeline.md` item 7 — see `refactor-plan.md` § F.)

After commit 13:

- `App\Component\PdfGenerator\PdfGenerator`, `TwigRenderService`,
  `Pdf\PdfTemplateInterface`, `Pdf\LayoutConfig`, and
  `Pdf\DriverCertificateTemplate` are gone.
  `bin/console debug:container 'App\Component\PdfGenerator\PdfGenerator'`
  must error with "service not found".
- The only remaining classes under `App\Component\PdfGenerator\` are
  in `Object/...` and `Helper/`. **(intentional debt #1 — must
  hold permanently.)**

---

## F. Template resolution expectations

Throughout the plan, Twig resolution semantics for PDF templates
must work via the `templateDirectory` field of `TemplateDefinition`
(from commit 1 onwards, used by callers from commit 4 onwards) and
via the legacy `TwigRenderService` filesystem loader pointed at
`kernelRootDir + '/src/Resources/pdf-template/'` (alive until commit
13 because the certificate flow still uses it).

The path `src/Resources/pdf-template/` itself is **never moved** by
this plan. Every template that exists at the baseline keeps its
filename through commit 13. New filenames are not introduced (the
synthetic baseline already declares all three handover variants and
the certificate as standalone templates).

---

## G. Runtime / container assumptions

| Asset | Baseline state | After commit 6c | After commit 11 | At end (commit 13) |
|---|---|---|---|---|
| `infra/docker/docker-compose.yml` | `api-php`, `api-nginx`, `api-mysql`, `api-redis`, `api-mail`. **No PDF service.** | `+api-gotenberg` on `php` network (added in 6c) | unchanged | unchanged |
| `infra/docker/php/Dockerfile` | installs `wkhtmltopdf xvfb` | unchanged (intentional debt #5) | unchanged | unchanged |
| `infra/docker/nginx/nginx-fleetbase.conf` | no `/_pdf-assets` route | unchanged | `+location ~ ^/_pdf-assets/(.+\.(woff2\|woff\|ttf\|svg\|png\|jpg))$` block | unchanged |
| `infra/charts/fleetbase-api/values.yaml` | only `PDF_BINARY` + `PDF_ENABLE_XVFB` | unchanged (intentional debt #4) | unchanged | unchanged |

The "intentional debt" rows (php Dockerfile, helm values) are
**permanent** in this plan. A commit that updates either of them
violates the migration story.

---

## H. Test expectations

| Tests live | Added at | Removed/changed at |
|---|---|---|
| `tests/Unit/Component/Document/{DocumentRendererTest, DocumentResponseFactoryTest, PageLayoutTest}.php` | Commit 4 | (commit 9 may remove `TemplateRegistryTest` if commit 1 added one — see commit 9 notes) |
| `tests/Unit/Module/LeaseAgreement/GenerateLeaseAgreementPdfTest.php` | Commit 4 | not removed |
| `tests/Unit/Component/Document/ConfigurablePdfEngineTest.php` | Commit 8 | not removed |

After commit 4 onwards, `phpunit tests/Unit/` must pass on every
subsequent commit. If a commit breaks a unit test, the commit needs
to either (a) update the test in the same commit, or (b) be split.

There are **no Behat tests** in this plan. That is intentional — the
synthetic baseline does not have a Behat harness; reproducing one is
out of scope.

---

## I. Verification commands at every commit boundary

After every commit, run this minimum smoke check before declaring
the commit complete. Each command must produce the listed expected
result. Many of them are commit-specific; the per-commit verification
in `refactor-plan.md` § D and `commit-sequence.md` lists those.

The **always-must-pass** smoke check:

```bash
cd ~/projects/pdf-module-refactoring/synthetic-pdf-refactor-demo

# 1. PHP syntax of every file under src/
find src -name '*.php' -exec php -l {} \; >/dev/null

# 2. Composer autoload regeneration succeeds
~/.local/bin/composer dump-autoload

# 3. Symfony kernel compiles in prod (uses the installed php8.3 + extensions)
APP_ENV=prod APP_DEBUG=0 php bin/console --version

# 4. Three (or four, after commit 4) admin PDF routes registered
APP_ENV=prod APP_DEBUG=0 php bin/console debug:router | grep -E 'admin_(lease_agreement|delivery_handover|driver_certificate)_download'

# 5. Doctrine schema is still valid (entities not broken)
APP_ENV=prod APP_DEBUG=0 php bin/console doctrine:schema:create --dump-sql >/dev/null
```

If any of these five commands fails, the commit is broken. Do not
proceed to the next commit.

---

## J. The five most important compatibility constraints

1. **`DeliveryHandoverEmailService::prepareAttachments(...)` is
   never edited in this plan.** The email seam is the canary; if
   editing it becomes necessary to land any commit, the plan is
   wrong.
2. **`PDF_ENGINE` defaults to `wkhtmltopdf` at every commit.** No
   commit in the plan sets `PDF_ENGINE=gotenberg` in any committed
   config. The Gotenberg flip lives outside this repo (helm/CI per
   intentional debt #4).
3. **Templates never move** between commits. Filenames and
   directory paths under `src/Resources/pdf-template/` are stable.
   Only the *content* changes (in commit 10b + 13).
4. **`Component\PdfGenerator\Object\*` and
   `Helper\FleetbaseRegionalContactsHelper` survive the entire
   plan**. Every commit must leave them in place. Touching them
   means a follow-up refactor, not this one.
5. **The handover wrapper service keeps `generate(): string`** even
   after the migration in commit 5. If a future executor "fixes"
   this to return `GeneratedDocument`, intentional debt #6 is
   gone and the plan no longer matches the migration story.
