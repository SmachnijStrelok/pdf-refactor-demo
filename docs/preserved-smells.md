# Preserved smells — evidence map

This document maps each smell from
`docs/pdf-refactor-anonymized/analysis/legacy-smells.md` to a concrete
artifact (file + lines) in this synthetic baseline. Every smell on the
list is reproducible against runnable code in this repo. If a future
reader of the case-study article asks "where, exactly?", the answers
are below.

The eleven smells track the source pack one-for-one.

---

## #1 — God component: a "PDF" component that knew about Lease / Quote / Vehicle / Agreement

The technical component `App\Component\PdfGenerator` directly imports
domain classes:

- `src/Component/PdfGenerator/Service/LeaseAgreementPdfBuilder.php`
  imports `App\Entity\Lease\LeaseProperty\LeaseQuoteInterface` and
  `App\Entity\LeaseAgreementConfig`.
- `src/Component/PdfGenerator/Service/DeliveryHandoverPdfBuilder.php`
  imports `App\Entity\DeliveryHandover`.
- `src/Component/PdfGenerator/Object/LeaseAgreement/LeaseAgreementObject.php`
  imports `App\Dto\Request\Lease\LeaseAgreementForm`,
  `App\Entity\Lease\Cancellation\CancellationPolicyType`,
  `App\Entity\Lease\Termination\ETNType`,
  `App\Entity\Lease\LeaseVehicle`,
  `App\Entity\Lease\DriverProfile`,
  `App\Entity\Lease\LeaseProperty\LeaseQuoteInterface`,
  `App\Entity\LeaseAgreementConfig`,
  `App\Service\DriverFormatterService`.

**Why it stays.** A "PDF" component cannot evolve independently of the
lease domain if it has to keep up with the domain's class shape.

## #2 — Tight coupling to the wkhtmltopdf binary at the call site

`src/Component/PdfGenerator/PdfGenerator.php::generate(...)` instantiates
`mikehaertl\wkhtmlto\Pdf` directly. The byte-string is preserved
verbatim from the anonymized snapshot:

```
'binary' => sprintf('%s -s A4 -O Portrait --zoom 1.3', $this->binary),
'no-outline',
'enable-local-file-access',
'encoding' => 'UTF-8',
…
'commandOptions' => [
    'enableXvfb' => $this->enableXvfb,
    'xvfbRunBinary' => '/usr/bin/xvfb-run',
    'xvfbRunOptions' => '--auto-servernum --server-args="-screen 0, 640x480x24"',
],
```

There is no alternative engine: `PdfGenerator::generate()` is the only
PDF rendering path in the project.

## #3 — Doctrine entity-graph traversal at PDF-build time

`src/Component/PdfGenerator/Object/LeaseAgreement/LeaseAgreementObject.php::__construct(...)`
walks the entity graph synchronously while building the PDF:

- `$quote->getLease()` → `Lease`,
- `$quote->getLease()->getLeaseDetails()->getAdditionalDrivers()` —
  a lazy collection mapped over `DriverProfile`,
- `$quote->getLease()->getLeaseRequest()->getClientCompany()->getClientCompanyName()`,
- `$quote->getLease()->getLeaseRequest()->getReference()`,
- `$quote->getLease()->getLeaseVehicle()->getFullTitle()/getAddress()/getVendorTitle()/...`,
- `$quote->getLease()->getQuotes()` (lazy collection).

`src/Component/PdfGenerator/Object/DeliveryHandover/DeliveryHandoverObject.php::__construct(...)`
walks `handover → lease → leaseDetails / leaseVehicle`,
`handover → country`, `handover → pickupMethod`. There is no Payload
DTO at the boundary; the input to the renderer is "any shape of the
entity graph".

## #4 — `file://` filesystem assumption baked into templates

`src/Resources/pdf-template/base-delivery-handover.html.twig`:

```twig
@font-face {
    font-family: 'Inter';
    src: url(file:///app/src/Resources/fonts/inter/inter.woff2) format("woff2")
}

@font-face {
    font-family: 'Roboto Flex';
    font-weight: lighter;
    src: url(file:///app/src/Resources/fonts/roboto-flex/roboto-flex-light.woff2) format("woff2");
}
```

This works only because:

- `PdfGenerator::generate()` passes `enable-local-file-access` to
  wkhtmltopdf,
- the PHP container's `WORKDIR` is `/app` (see
  `infra/docker/php/Dockerfile`),
- the PHP container is the same container that runs wkhtmltopdf.

## #5 — External CDN dependencies fetched at PDF-build time

`src/Resources/pdf-template/lease-agreement.html.twig` hard-codes:

```html
<link href='https://fonts.googleapis.com/css?family=Lato' rel='stylesheet' type='text/css'>
…
<img class="logo" src="https://cdn.fleetbase.io/images/fleetbase-logo.png" alt="fleetbase logo"/>
```

PDF latency depends on Google Fonts and `cdn.fleetbase.io`. A slow CDN
becomes a slow user-facing PDF download. If the CDN is unreachable
from inside the cluster, the PDF still generates — without the logo,
silently.

## #6 — Mixed responsibilities in "service" classes

Three caller services build the Symfony `Response` themselves:

- `src/Service/Lease/LeaseService.php::getLeaseAgreementPdf(...)`
  — god service builds the filename, the `Response`, and dispatches the
  PDF generator.
- `src/Module/LeaseHandover/Service/Admin/DeliveryHandoverPdfService.php::getResponse(...)`
  — module wrapper builds the `Response`. Same class also exposes
  `generate(): string` for the email flow at
  `src/Module/LeaseHandover/Service/Admin/DeliveryHandoverEmailService.php::prepareAttachments(...)`.
- `src/Module/DriverAcademy/Service/Admin/DriverCertificateService.php::downloadCertificate(...)`
  — service injects `PdfGenerator` directly and builds `Response`
  inline.

All three of these violate the project's own "no HTTP leakage downward"
rule. The refactor will pull `Response` construction up into a
`DocumentResponseFactory`, but at this baseline the mixing is intact.

## #7 — Three callers, three different shapes

| Caller | Where the wkhtmltopdf binary is reached | Where Response is built |
|---|---|---|
| Lease agreement (admin) | `LeaseService` (god-service) → `LeaseAgreementPdfBuilder` → `PdfGenerator` | inside `LeaseService` |
| Delivery handover (admin) | `DeliveryHandoverPdfService` (module) → `DeliveryHandoverPdfBuilder` (component) → `PdfGenerator` | inside `DeliveryHandoverPdfService` |
| Driver certificate (admin) | `DriverCertificateService` (module) → `PdfGenerator` directly | inside `DriverCertificateService` |

A change to wkhtmltopdf invocation has to be applied at three different
abstraction levels. Run `bin/console debug:router` to see the three
admin routes wired one-for-one to the three caller shapes.

## #8 — `PdfTemplateInterface` conflated three concerns

`src/Component/PdfGenerator/Pdf/PdfTemplateInterface.php`:

```php
interface PdfTemplateInterface
{
    public function getConfig(): array;          // template variables
    public function getTwigFileName(): string;   // template identity
    public function getLayoutConfig(): LayoutConfig;  // page geometry
}
```

Reused across `LeaseAgreementTemplate`,
`FullDeliveryHandoverTemplate`, `PickupHandoverTemplate`,
`ReturnHandoverTemplate`, `DriverCertificateTemplate` — every template
must implement all three concerns even if it would prefer to pick only
one.

## #9 — wkhtmltopdf installed in the PHP image (and only the PHP image)

- `infra/docker/php/Dockerfile`:

  ```dockerfile
  RUN apt-get update && apt-get install -y \
      wkhtmltopdf xvfb \
      && rm -rf /var/lib/apt/lists/*
  ```
- `infra/docker/docker-compose.yml` — only `api-php`, `api-nginx`,
  `api-mysql`, `api-redis`, `api-mail`. No PDF service container.

The PHP image carries an X11 stack (xvfb) and a Qt-based browser engine
(wkhtmltopdf) that have nothing to do with PHP. They cannot be patched
independently.

## #10 — PDF wiring is inline in the central `services.yaml`

`config/services.yaml` declares:

```yaml
parameters:
    pdf.binary: '%env(PDF_BINARY)%'
    pdf.enable_xvfb: '%env(bool:PDF_ENABLE_XVFB)%'

services:
    App\Component\PdfGenerator\PdfGenerator:
        arguments:
            $binary: '%pdf.binary%'
            $enableXvfb: '%pdf.enable_xvfb%'

    App\Component\PdfGenerator\TwigRenderService:
        arguments:
            $kernelRootDir: '%kernel.project_dir%'
```

The project's own architecture rules (CLAUDE.md item 16 in the source
project) say "Module DI wiring lives in the module's own
`config/services.yaml`". The PDF component pre-dated that rule and
never got migrated. A reader looking at `Component\PdfGenerator` cannot
tell what its dependencies are without searching the central file.

## #11 — Helm chart hard-codes wkhtmltopdf as the only choice

`infra/charts/fleetbase-api/values.yaml`:

```yaml
env:
  php:
    PDF_BINARY: /usr/bin/wkhtmltopdf
    PDF_ENABLE_XVFB: true
efs: false
efs_location: efs-fleetbase-pdf.dev.fleetbase.io
```

There is no `PDF_ENGINE`, no `GOTENBERG_BASE_URL`, no
`PDF_ASSET_BASE_PATH`. Switching engines requires a chart change AND a
code change AND a CI/CD change, all coupled.

The synthetic baseline preserves the multi-env-stripped single-env
shape per `glossary/do-not-publish-verbatim.md` item 2. The smell is
the same.

---

## How to verify these smells from the command line

```bash
cd ~/projects/pdf-module-refactoring/synthetic-pdf-refactor-demo

# Routes — three admin routes, three legacy paths
APP_ENV=prod APP_DEBUG=0 php bin/console debug:router

# PdfGenerator wiring — env-var-injected, no interface, only one engine
APP_ENV=prod APP_DEBUG=0 php bin/console debug:container \
    'App\Component\PdfGenerator\PdfGenerator' --show-arguments

# Verify the byte-string in the wkhtmltopdf invocation
grep -nF 'enable-local-file-access' src/Component/PdfGenerator/PdfGenerator.php

# Verify the file:// font URLs in the handover template
grep -nF 'file:///app/src/Resources' src/Resources/pdf-template/base-delivery-handover.html.twig

# Verify the external CDN logo in the agreement template
grep -nF 'cdn.fleetbase.io' src/Resources/pdf-template/lease-agreement.html.twig
grep -nF 'fonts.googleapis.com' src/Resources/pdf-template/lease-agreement.html.twig

# Verify the three caller shapes all build Response inline
grep -RnE 'new Response\(' src/Service/Lease/ src/Module/LeaseHandover/Service/ src/Module/DriverAcademy/Service/

# Verify the three-concern interface
grep -nE 'getConfig|getTwigFileName|getLayoutConfig' \
    src/Component/PdfGenerator/Pdf/PdfTemplateInterface.php

# Verify wkhtmltopdf in the PHP image, no PDF service in compose
grep -nF 'wkhtmltopdf' infra/docker/php/Dockerfile
grep -E '^\s+(api-|container_name)' infra/docker/docker-compose.yml

# Verify helm pins the engine
grep -nE 'PDF_(BINARY|ENGINE|ENABLE_XVFB|ASSET_BASE_PATH|GOTENBERG)' \
    infra/charts/fleetbase-api/values.yaml
```

Each command should emit non-empty output corresponding to the smell
described above. If any output goes empty after a future commit, that
commit has either (a) refactored the smell away — which is fine if it
is supposed to — or (b) accidentally diverged from the baseline.
