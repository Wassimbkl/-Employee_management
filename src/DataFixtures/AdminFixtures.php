<?php

namespace App\DataFixtures;

use App\Entity\User;
use App\Entity\Employee;
use App\Entity\Shift;
use App\Entity\Payment;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AdminFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // --- 0️⃣ Créer un user générique pour les agents (si besoin) ---
$user = new User();
$user->setEmail('agent-userr@example.com');
$user->setPassword('$2y$13$V3DJOkRI4VDSjlBczgXR.Ohc1pXeHhtXv3pfAJ5GrDoQvFIKvXrcq'); // mot de passe 0000
$user->setRole('EMPLOYEE');
        $manager->persist($user);

        // --- 2. Créer quelques agents ---
        $agents = [];
        $employeeData = [
            ['Jean', 'Dupont', '06.12.34.56.78', 12.50, 'ACTIF'],
            ['Marie', 'Martin', '06.98.76.54.32', 11.00, 'ACTIF'],
            ['Pierre', 'Durand', '06.55.44.33.22', 15.00, 'ACTIF'],
        ];

        foreach ($employeeData as $i => [$first, $last, $phone, $rate, $status]) {
            $employee = new Employee();
            $employee->setFirstName($first);
            $employee->setLastName($last);
            $employee->setPhone($phone);
            $employee->setHourlyRate($rate);
            $employee->setHireDate(new \DateTime('2023-05-01'));
            $employee->setStatus($status);
            $manager->persist($employee);
            $employees[] = $employee;
            $employee->setUser($user);
        }

        // --- 3. Créer des shifts ---
        foreach ($employees as $index => $employee) {
            for ($i = 1; $i <= 5; $i++) {
                $shift = new Shift();
                $shift->setEmployee($employee);
                $shift->setShiftDate(new \DateTime('2025-11-' . rand(1, 7)));
                $shift->setStartTime(new \DateTime('08:00'));
                $shift->setEndTime(new \DateTime('16:00'));
                $shift->setType('JOUR');
                $shift->setStatus('EFFECTUE');
                $manager->persist($shift);
            }
        }

        // --- 4. Créer les paiements ---
        foreach ($employees as $employee) {
            $payment = new Payment();
            $payment->setEmployee($employee);
            $payment->setPeriod('2025-11');
            $payment->setTotalHoursDay(140);
            $payment->setTotalHoursNight(0);
            $payment->setTotalAmount($employee->getHourlyRate() * 140);
            $payment->setPaymentDate(new \DateTime('2025-11-01'));
            $manager->persist($payment);
        }

        $manager->flush();
    }
}
