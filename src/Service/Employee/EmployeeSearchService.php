<?php

namespace App\Service\Employee;

use App\Repository\EmployeeRepository;

class EmployeeSearchService
{
    public function __construct(
        private EmployeeRepository $agentRepo
    ) {}

    public function search(?string $q, ?string $status, ?int $siteId): array
    {
        $qb = $this->agentRepo->createQueryBuilder('a');

        if ($q) {
            $qb->andWhere(
                'a.firstName LIKE :q 
                 OR a.lastName LIKE :q 
                 OR a.phone LIKE :q'
            )
            ->setParameter('q', '%' . $q . '%');
        }

        if ($status) {
            $qb->andWhere('a.status = :status')
               ->setParameter('status', $status);
        }

        return $qb->getQuery()->getResult();
    }
}
