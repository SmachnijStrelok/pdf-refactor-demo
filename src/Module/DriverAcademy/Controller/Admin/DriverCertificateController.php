<?php

namespace App\Module\DriverAcademy\Controller\Admin;

use App\Entity\DriverAcademy\DriverCertificate;
use App\Module\DriverAcademy\Service\Admin\DriverCertificateService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DriverCertificateController extends AbstractController
{
    #[Route(
        path: '/admin/driver-academy/certificates/{certificateId}/download',
        name: 'admin_driver_certificate_download',
        requirements: ['certificateId' => '\d+'],
        methods: ['GET'],
    )]
    public function downloadCertificate(
        int $certificateId,
        DriverCertificateService $service,
    ): Response {
        $em = $this->container->get('doctrine')->getManager();
        $certificate = $em->find(DriverCertificate::class, $certificateId);
        if ($certificate === null) {
            return new Response('Certificate not found', Response::HTTP_NOT_FOUND);
        }

        return $service->downloadCertificate($certificate);
    }

    public static function getSubscribedServices(): array
    {
        return parent::getSubscribedServices() + [
            'doctrine' => '?Doctrine\\Persistence\\ManagerRegistry',
        ];
    }
}
