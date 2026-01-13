<?php

namespace App\Service\Report;

use App\Repository\EmployeeRepository;
use App\Repository\ShiftRepository;
use App\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;

class CompanyReportService
{
    public function __construct(
        private EmployeeRepository $employeeRepo,
        private ShiftRepository $shiftRepo,
        private PaymentRepository $paymentRepo,
        private EntityManagerInterface $entityManager
    ) {
    }

    public function getCompanyReport(\DateTime $start, \DateTime $end): array
    {
        // Statistiques des employés
        $totalEmployees = $this->employeeRepo->count([]);
        $activeEmployees = $this->employeeRepo->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.status = :status')
            ->setParameter('status', 'ACTIF')
            ->getQuery()
            ->getSingleScalarResult();

        // Statistiques des shifts
        $totalShifts = $this->shiftRepo->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.shiftDate BETWEEN :start AND :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();

        $completedShifts = $this->shiftRepo->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.shiftDate BETWEEN :start AND :end')
            ->andWhere('s.status = :status')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter('status', 'EFFECTUE')
            ->getQuery()
            ->getSingleScalarResult();

        // Calcul des heures totales
        $shifts = $this->shiftRepo->createQueryBuilder('s')
            ->where('s.shiftDate BETWEEN :start AND :end')
            ->andWhere('s.status = :status')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter('status', 'EFFECTUE')
            ->getQuery()
            ->getResult();

        $totalHoursDay = 0;
        $totalHoursNight = 0;

        foreach ($shifts as $shift) {
            $startTime = $shift->getStartTime();
            $endTime = $shift->getEndTime();
            $hours = ($endTime->getTimestamp() - $startTime->getTimestamp()) / 3600;
            if ($hours < 0) {
                $hours += 24;
            }

            if ($shift->getType() === 'NUIT') {
                $totalHoursNight += $hours;
            } else {
                $totalHoursDay += $hours;
            }
        }

        $totalHours = $totalHoursDay + $totalHoursNight;

        // Liste détaillée des employés avec leurs stats
        $employees = $this->employeeRepo->findAll();
        $employeesDetails = [];

        foreach ($employees as $employee) {
            // Compter les shifts de cet employé pour la période
            $employeeShifts = $this->shiftRepo->createQueryBuilder('s')
                ->select('COUNT(s.id)')
                ->where('s.employee = :employee')
                ->andWhere('s.shiftDate BETWEEN :start AND :end')
                ->setParameter('employee', $employee)
                ->setParameter('start', $start)
                ->setParameter('end', $end)
                ->getQuery()
                ->getSingleScalarResult();

            // Calculer les heures travaillées par cet employé
            $employeeShiftsData = $this->shiftRepo->createQueryBuilder('s')
                ->where('s.employee = :employee')
                ->andWhere('s.shiftDate BETWEEN :start AND :end')
                ->andWhere('s.status = :status')
                ->setParameter('employee', $employee)
                ->setParameter('start', $start)
                ->setParameter('end', $end)
                ->setParameter('status', 'EFFECTUE')
                ->getQuery()
                ->getResult();

            $employeeHours = 0;
            foreach ($employeeShiftsData as $shift) {
                $startTime = $shift->getStartTime();
                $endTime = $shift->getEndTime();
                $hours = ($endTime->getTimestamp() - $startTime->getTimestamp()) / 3600;
                if ($hours < 0) {
                    $hours += 24;
                }
                $employeeHours += $hours;
            }

            $employeesDetails[] = [
                'id' => $employee->getId(),
                'firstName' => $employee->getFirstName(),
                'lastName' => $employee->getLastName(),
                'status' => $employee->getStatus(),
                'hourlyRate' => $employee->getHourlyRate(),
                'shifts_count' => (int) $employeeShifts,
                'hours_total' => round($employeeHours, 2),
            ];
        }

        // Statistiques financières
        $totalPayments = $this->paymentRepo->createQueryBuilder('p')
            ->select('SUM(p.totalAmount)')
            ->where('p.paymentDate BETWEEN :start AND :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();

        $pendingPayments = $this->paymentRepo->createQueryBuilder('p')
            ->select('SUM(p.totalAmount)')
            ->where('p.paymentDate IS NULL')
            ->getQuery()
            ->getSingleScalarResult();

        // Calcul du coût horaire moyen pondéré
        $totalWeightedHours = 0;
        $totalWeightedCost = 0;

        foreach ($shifts as $shift) {
            $startTime = $shift->getStartTime();
            $endTime = $shift->getEndTime();
            $hours = ($endTime->getTimestamp() - $startTime->getTimestamp()) / 3600;
            if ($hours < 0) {
                $hours += 24;
            }

            $hourlyRate = (float) $shift->getEmployee()->getHourlyRate();
            $multiplier = $shift->getType() === 'NUIT' ? 1.25 : 1.0;

            $totalWeightedHours += $hours;
            $totalWeightedCost += $hours * $hourlyRate * $multiplier;
        }

        $avgHourlyRate = $totalWeightedHours > 0 ? $totalWeightedCost / $totalWeightedHours : 0;
        $estimatedCost = $totalWeightedCost;

        return [
            'period' => [
                'start' => $start,
                'end' => $end,
            ],
            'employees' => [
                'total' => (int) $totalEmployees,
                'active' => (int) $activeEmployees,
                'inactive' => (int) $totalEmployees - (int) $activeEmployees,
                'list' => $employeesDetails,
            ],
            'shifts' => [
                'total' => (int) $totalShifts,
                'completed' => (int) $completedShifts,
                'completion_rate' => $totalShifts > 0 ? round(($completedShifts / $totalShifts) * 100, 1) : 0,
            ],
            'hours' => [
                'day' => round($totalHoursDay, 2),
                'night' => round($totalHoursNight, 2),
                'total' => round($totalHours, 2),
            ],
            'financial' => [
                'total_paid' => round((float) $totalPayments, 2),
                'pending_payments' => round((float) $pendingPayments, 2),
                'estimated_cost' => round($estimatedCost, 2),
                'avg_hourly_rate' => round((float) $avgHourlyRate, 2),
            ],
        ];
    }
}