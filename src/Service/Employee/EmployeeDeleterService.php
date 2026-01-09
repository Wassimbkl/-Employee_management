<?php

namespace App\Service\Employee;

use App\Entity\Employee;
use Doctrine\ORM\EntityManagerInterface;

class EmployeeDeleterService
{
    public function __construct(
        private EntityManagerInterface $em
    ) {
    }

    /**
     * Supprime un agent
     */
    public function delete(Agent $agent): void
    {
        $this->em->remove($agent);
        $this->em->flush();
    }
}
