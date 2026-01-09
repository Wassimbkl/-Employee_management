<?php

namespace App\Service\Employee;

use App\Repository\EmployeeRepository;
use App\Repository\ShiftRepository;

class EmployeeStatsService
{
    public function __construct(
        private EmployeeRepository $agentRepo,
        private ShiftRepository $shiftRepo
    ) {}

    public function getEmployeesWithStats(): array
    {
        $agents = $this->agentRepo->findAll();

        $totalAgents = count($agents);
        $activeAgents = $this->agentRepo->count(['status' => 'ACTIF']);

        $totalHours = $this->shiftRepo->createQueryBuilder('s')
            ->select('COUNT(s.id) * 8')
            ->getQuery()
            ->getSingleScalarResult();

        $totalSalary = $this->agentRepo->createQueryBuilder('a')
            ->select('SUM(a.hourlyRate * 160)')
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'employees' => $agents,
            'stats' => [
                'total_employees' => $totalAgents,
                'active_employees' => $activeAgents,
                'total_hours' => $totalHours,
                'total_salary' => round($totalSalary ?? 0, 2),
            ],
        ];
    }
}
