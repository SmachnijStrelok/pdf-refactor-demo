# Component: `App\Component\PdfGenerator` (legacy — superseded)

> **Do not add new code under this namespace.** All PDF rendering goes
> through `App\Component\Document` (see `document.md`).

## What survives

After commit 13, the only files remaining under `App\Component\PdfGenerator\`
are domain-aware view objects + a static helper:

- `Object/LeaseAgreement/LeaseAgreementObject.php` — used by `LeaseAgreementPayloadBuilder`.
- `Object/LeaseAgreement/LeaseAgreementQuoteObject.php`.
- `Object/DeliveryHandover/DeliveryHandoverObject.php` — used by `DeliveryHandoverPayloadBuilder`.
- `Object/DriverCertificate/DriverCertificateObject.php` — used directly by `DriverCertificateService` (no payload-builder wrap; intentional debt #2).
- `Helper/FleetbaseRegionalContactsHelper.php` — static lookup of phone/email/timezone by market region; consumed by `LeaseAgreementObject`.

These survivors are intentional debt #1: they encode a domain-to-template
projection that took years to stabilise; re-projecting them into
module-local DTOs is a separate refactor.

## What was deleted

Across commits 7 and 13:

- `PdfGenerator.php`, `TwigRenderService.php` (replaced by `App\Component\Document\Service\DocumentRenderer` + `Pdf\WkhtmlToPdfEngine` + `Html\TwigHtmlRenderer`).
- `Pdf\PdfTemplateInterface.php`, `Pdf\LayoutConfig.php` (replaced by `App\Component\Document\Dto\TemplateDefinition` + `PageLayout`).
- `Pdf\LeaseAgreementTemplate.php`, `Pdf\FullDeliveryHandoverTemplate.php`, `Pdf\PickupHandoverTemplate.php`, `Pdf\ReturnHandoverTemplate.php`, `Pdf\DriverCertificateTemplate.php` (replaced by per-flow `*TemplateProvider` classes inside the owning module).
- `Service\LeaseAgreementPdfBuilder.php`, `Service\DeliveryHandoverPdfBuilder.php` (replaced by `*PayloadBuilder` classes inside the owning module).

## Migration history

See `docs/refactor/refactor-plan.md` § D for the 16-commit plan and
`docs/execution/execution-log.md` for the actual commit sequence. The
chronicle source is `docs/pdf-refactor-anonymized/history/commit-timeline.md`
in the source repo.
