<?php

namespace App\Service\Employee;

use App\Entity\Employee;
use Doctrine\ORM\EntityManagerInterface;

class EmployeeCreatorService
{
    public function __construct(
        private EntityManagerInterface $em
    ) {}

    public function create(Employee $agent): void
    {
        // Règles métier centralisées
        $agent->setStatus('ACTIF');
        $agent->setHireDate(new \DateTime());

        $this->em->persist($agent);
        $this->em->flush();
    }
}
