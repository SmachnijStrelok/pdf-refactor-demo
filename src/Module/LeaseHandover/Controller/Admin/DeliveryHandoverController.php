<?php

namespace App\Module\LeaseHandover\Controller\Admin;

use App\Entity\Lease;
use App\Module\LeaseHandover\Dto\Request\Admin\DownloadHandoverPdfForm;
use App\Module\LeaseHandover\Enum\HandoverType;
use App\Module\LeaseHandover\Service\Admin\DeliveryHandoverPdfService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DeliveryHandoverController extends AbstractController
{
    #[Route(
        path: '/admin/leases/{leaseId}/handover/download',
        name: 'admin_delivery_handover_download',
        requirements: ['leaseId' => '\d+'],
        methods: ['GET'],
    )]
    public function downloadPdf(
        int $leaseId,
        Request $request,
        DeliveryHandoverPdfService $pdfService,
    ): Response {
        $em = $this->container->get('doctrine')->getManager();
        $lease = $em->find(Lease::class, $leaseId);
        if ($lease === null) {
            return new Response('Lease not found', Response::HTTP_NOT_FOUND);
        }

        $form = new DownloadHandoverPdfForm();
        $form->type = HandoverType::tryFrom((string)$request->query->get('type', HandoverType::Full->value))
            ?? HandoverType::Full;

        return $pdfService->getResponse($lease, $form);
    }

    public static function getSubscribedServices(): array
    {
        return parent::getSubscribedServices() + [
            'doctrine' => '?Doctrine\\Persistence\\ManagerRegistry',
        ];
    }
}
