# Synthetic Fleetbase API — PDF refactor case study (BEFORE state)

This is a **deliberately dirty** synthetic Symfony 6.4 / PHP 8.3 project
that reproduces the pre-refactor PDF subsystem of a fictional B2B
corporate vehicle leasing platform called **Fleetbase**.

It is the **starting point** for a public commit-by-commit refactor
case study. It is not meant to be a clean architecture demo. The whole
point is that the structure is wrong and will be cleaned up in later
steps of the case study.

## Provenance

The code is reconstructed from `docs/pdf-refactor-anonymized/source-snapshots/before/`
in the source repository — an anonymized derivative of an internal
evidence pack. No file in this synthetic project is copied verbatim
from any private codebase. Domain identifiers (project name, entity
names, hostnames, fonts, branch / ticket / commit hashes) are all
synthetic. The anonymization story is documented in
`docs/pdf-refactor-anonymized/glossary/`.

## What it represents

A B2B corporate vehicle-leasing platform with three live PDF flows:

1. **Lease agreement download** (legal contract PDF).
2. **Delivery handover packet download** (driver welcome packet, also
   sent as an email attachment).
3. **Driver-academy certificate download** (LMS-style certificate).

All three flows go through a single technical PDF subsystem under
`src/Component/PdfGenerator/` that uses **wkhtmltopdf** (via
`mikehaertl/phpwkhtmltopdf`) to convert Twig-rendered HTML to PDF.

## What is intentionally wrong (the smell inventory)

This project preserves all 11 smells from
`docs/pdf-refactor-anonymized/analysis/legacy-smells.md`. See
`docs/preserved-smells.md` for the per-smell map between this code
and the analysis. Highlights:

- The "PDF" component knows about `Lease`, `LeaseQuote`,
  `LeaseAgreementConfig`, `DeliveryHandover`, `DriverCertificate` —
  domain leaks downward into a technical component.
- "Object" view-builder classes walk the Doctrine entity graph
  synchronously at PDF-build time. There is no Payload DTO boundary.
- `PdfTemplateInterface` couples three concerns (Twig file name,
  template variables, page geometry).
- Three callers, three different shapes — god service / module
  wrapper / direct injection. All three build Symfony `Response`
  themselves.
- Templates hard-code `file:///app/src/Resources/fonts/...` URLs and
  load fonts/logos from the public internet at PDF-build time.
- wkhtmltopdf is installed in the PHP image
  (`infra/docker/php/Dockerfile`), not as a separate service. nginx
  has no asset route.

These are not bugs to fix. They are the ground truth for the case
study.

## Structure

```text
synthetic-pdf-refactor-demo/
├── README.md                                  ← this file
├── composer.json
├── .env / .env.dist                           ← PDF_BINARY / PDF_ENABLE_XVFB
├── docs/
│   ├── baseline-notes.md                      ← Step 1.3.a scope contract
│   ├── known-simplifications.md               ← what was reduced and why
│   └── preserved-smells.md                    ← smell-by-smell evidence map (Step 1.3.d)
├── bin/console                                ← Symfony console
├── public/index.php                           ← front controller
├── config/
│   ├── bundles.php
│   ├── services.yaml                          ← PDF wiring inline (smell #10)
│   ├── routes.yaml
│   └── packages/{framework,twig,doctrine}.yaml
├── src/
│   ├── Kernel.php
│   ├── Component/
│   │   ├── Email/                             ← minimal seam for email-attach flow
│   │   └── PdfGenerator/                      ← THE LEGACY COMPONENT
│   │       ├── PdfGenerator.php
│   │       ├── TwigRenderService.php
│   │       ├── Helper/FleetbaseRegionalContactsHelper.php
│   │       ├── Pdf/
│   │       │   ├── PdfTemplateInterface.php   ← three-concern interface
│   │       │   ├── LayoutConfig.php
│   │       │   ├── LeaseAgreementTemplate.php
│   │       │   ├── FullDeliveryHandoverTemplate.php
│   │       │   ├── PickupHandoverTemplate.php
│   │       │   ├── ReturnHandoverTemplate.php
│   │       │   └── DriverCertificateTemplate.php
│   │       ├── Object/
│   │       │   ├── LeaseAgreement/{LeaseAgreementObject, LeaseAgreementQuoteObject}.php
│   │       │   ├── DeliveryHandover/DeliveryHandoverObject.php
│   │       │   └── DriverCertificate/DriverCertificateObject.php
│   │       └── Service/
│   │           ├── LeaseAgreementPdfBuilder.php
│   │           └── DeliveryHandoverPdfBuilder.php
│   ├── Controller/Admin/LeaseAgreementController.php
│   ├── Service/Lease/LeaseService.php          ← god service, builds Response inline
│   ├── Module/
│   │   ├── LeaseHandover/                     ← module wrapper, builds Response inline
│   │   └── DriverAcademy/                     ← injects PdfGenerator directly
│   ├── Entity/                                ← minimal Doctrine entities
│   ├── Dto/Request/Lease/                     ← LeaseAgreementForm
│   ├── Form/Lease/                            ← LeaseAgreementType (light)
│   └── Helper/SupportTeamInboxHelper.php
├── templates/pdf-template/
│   ├── lease-agreement.html.twig              ← external CDN logo + Google Fonts
│   ├── base-delivery-handover.html.twig       ← file:///app font URLs
│   ├── full-delivery-handover.html.twig
│   ├── pickup-handover.html.twig
│   ├── return-handover.html.twig
│   ├── driver-certificate.html.twig
│   └── delivery-handover/                     ← partials
└── infra/
    ├── docker/
    │   ├── docker-compose.yml                 ← no PDF service container
    │   ├── php/Dockerfile                     ← installs wkhtmltopdf + xvfb
    │   └── nginx/nginx-fleetbase.conf         ← no /_pdf-assets route
    └── charts/fleetbase-api/values.yaml       ← single-env minimal helm
```

## Bootstrapping

### PHP host extensions

The synthetic project targets **PHP 8.3** (pinned in
`composer.json`'s `config.platform`). Symfony 6.4 needs the standard
extensions you would already have on a PHP-FPM image: `xml`, `dom`,
`intl`, `mbstring`, `tokenizer`, `iconv`, `fileinfo`, `pdo_sqlite`,
`curl`. On Debian/Ubuntu:

```bash
sudo apt install php8.3-cli php8.3-xml php8.3-mbstring \
                 php8.3-intl php8.3-curl php8.3-sqlite3
```

Without those, `bin/console` will fail at boot — there is nothing
project-specific about that, it is the standard Symfony floor.

### Commands

```bash
# install dependencies (the lock file is git-ignored on purpose —
# the case study pins composer.json constraints, not exact versions)
composer install

# Symfony console boots cleanly in prod env
APP_ENV=prod APP_DEBUG=0 bin/console --version

# list registered routes (three legacy admin routes wired one-for-one
# to the three caller shapes from smell #7)
APP_ENV=prod APP_DEBUG=0 bin/console debug:router

# inspect the dirty PDF wiring — env-var-injected, no interface
APP_ENV=prod APP_DEBUG=0 bin/console debug:container \
    'App\Component\PdfGenerator\PdfGenerator' --show-arguments

# create the SQLite schema (requires php8.3-sqlite3)
APP_ENV=prod APP_DEBUG=0 bin/console doctrine:schema:create

# OR dump the schema SQL without connecting
APP_ENV=prod APP_DEBUG=0 bin/console doctrine:schema:create --dump-sql
```

The dev environment additionally needs `php8.3-xml` for the container
debug-dump pass; only the cache:warmup step exercises that. Booting
the kernel in `prod` is sufficient to exercise every smell described
in `docs/preserved-smells.md`.

## Generating an actual PDF

This is **not** the focus of this baseline. The synthetic project is
about **shape**, not running PDFs end-to-end. To actually render:

1. Install `wkhtmltopdf` on your host
   (`apt-get install wkhtmltopdf` or platform equivalent).
2. Adjust `PDF_BINARY` in `.env` if needed.
3. Seed at least one `Lease` / `LeaseQuote` / `LeaseVehicle` /
   `DeliveryHandover` / `DriverCertificate` row in SQLite.
4. Hit one of the legacy admin routes (see `bin/console debug:router`)
   while running `php -S 127.0.0.1:8000 -t public public/index.php`.

The shape of the output PDF is **not** the case study's deliverable.
The shape of the **code** is.

## What this project will become

In the next phase of the case study, this baseline will be migrated
commit-by-commit toward the AFTER state described in
`docs/pdf-refactor-anonymized/source-snapshots/after/`:

- a new `App\Component\Document` subsystem with three contracts
  (`HtmlRendererInterface`, `PdfEngineInterface`, `DocumentRendererInterface`),
- a `LeaseAgreementPayload` DTO at the boundary,
- a Gotenberg client as an alternative `PdfEngineInterface`,
- nginx serving template assets through an `/_pdf-assets` route,
- the PHP image freed of `wkhtmltopdf` and `xvfb`,
- the legacy `App\Component\PdfGenerator` deleted.

None of that is present here. This project is the BEFORE state only.
