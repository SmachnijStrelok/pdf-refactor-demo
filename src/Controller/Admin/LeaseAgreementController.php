<?php

namespace App\Controller\Admin;

use App\Entity\LeaseQuote;
use App\Service\Lease\LeaseService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class LeaseAgreementController extends AbstractController
{
    #[Route(
        path: '/admin/leases/{quoteId}/lease-agreement',
        name: 'admin_lease_agreement_download',
        requirements: ['quoteId' => '\d+'],
        methods: ['GET'],
    )]
    public function downloadLeaseAgreement(
        int $quoteId,
        LeaseService $service,
    ): Response {
        // FIDELITY NOTE
        // The anonymized snapshot uses a Symfony FormType
        // (`LeaseAgreementType`) and a ParamConverter to resolve the
        // `LeaseQuote`. The synthetic baseline drops Symfony Forms
        // (see docs/known-simplifications.md item 5) and the param
        // converter is replaced with a direct repository lookup so the
        // controller still demonstrates the "thin controller delegates
        // to god service" smell shape.
        $em = $this->container->get('doctrine')->getManager();
        $quote = $em->find(LeaseQuote::class, $quoteId);
        if ($quote === null) {
            return new Response('Quote not found', Response::HTTP_NOT_FOUND);
        }

        return $service->getLeaseAgreementPdf($quote);
    }

    public static function getSubscribedServices(): array
    {
        return parent::getSubscribedServices() + [
            'doctrine' => '?Doctrine\\Persistence\\ManagerRegistry',
        ];
    }
}
