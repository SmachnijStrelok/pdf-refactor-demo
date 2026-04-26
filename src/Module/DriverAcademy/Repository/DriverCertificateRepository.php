<?php

namespace App\Module\DriverAcademy\Repository;

use App\Entity\DriverAcademy\DriverCertificate;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DriverCertificate>
 */
class DriverCertificateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DriverCertificate::class);
    }
}
