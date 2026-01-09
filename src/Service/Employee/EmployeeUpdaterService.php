<?php

namespace App\Service\Employee;

use App\Entity\Employee;
use Doctrine\ORM\EntityManagerInterface;

class EmployeeUpdaterService
{
    public function __construct(
        private EntityManagerInterface $em
    ) {
    }

    /**
     
     */
    public function update(Agent $agent): void
    {
        $this->em->flush();
    }
}
