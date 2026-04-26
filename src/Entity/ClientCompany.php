<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'client_company')]
class ClientCompany
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'client_company_name', type: 'string', length: 255)]
    private string $clientCompanyName;

    public function __construct(string $clientCompanyName)
    {
        $this->clientCompanyName = $clientCompanyName;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getClientCompanyName(): string
    {
        return $this->clientCompanyName;
    }
}
