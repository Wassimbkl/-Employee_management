<?php

namespace App\Controller;

use App\Entity\Employee;
use App\Entity\Shift;
use App\Entity\Payment;
use App\Entity\User;
use App\Repository\EmployeeRepository;
use App\Repository\PaymentRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use App\Repository\ShiftRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Service\Dashboard\DashboardStatsService;
use App\Service\Employee\EmployeeStatsService;
use App\Service\Employee\EmployeeSearchService;
use App\Service\Employee\EmployeeCreatorService;
use App\Service\Employee\EmployeeUpdaterService;
use App\Service\Employee\EmployeeDeleterService;
use App\Service\Planning\PlanningService;
use App\Service\Shift\ShiftCreatorService;
use App\Service\Shift\ShiftUpdaterService;
use App\Service\Shift\ShiftDeleterService;

use App\Service\Payment\PaymentReportService;
use App\Service\Payment\PaymentGeneratorService;
use App\Service\Payment\PaymentStatusService;
use App\Service\User\UserUpdaterService;
use App\Service\User\UserDeletionService;
use App\Service\Report\ReportStatsService;
use App\Service\Report\HoursReportService;
use App\Service\Report\PaymentsReportService;
use App\Service\Report\EmployeeReportService;
use App\Service\Report\CompanyReportService;

use App\Service\Report\PdfService;






#[Route('/admin')]
class AdminController extends AbstractController
{
   #[Route('', name: 'admin_dashboard')]
public function index(
    DashboardStatsService $dashboardStatsService,
    ShiftRepository $shiftRepo
): Response {

    $dashboardData = $dashboardStatsService->getDashboardData();

    // Activités récentes 
    $recentActivities = $shiftRepo->createQueryBuilder('s')
        ->join('s.employee', 'a')
        ->orderBy('s.shiftDate', 'DESC')
        ->addOrderBy('s.startTime', 'DESC')
        ->setMaxResults(5)
        ->getQuery()
        ->getResult();

    return $this->render('admin/index.html.twig', [
        'stats' => $dashboardData['stats'],
        'alerts' => $dashboardData['alerts'],
        'sites' => $dashboardData['sites'],
        'recentActivities' => $recentActivities,
    ]);
}
      
// EMPLOYEES 
   #[Route('/employees', name: 'admin_employees')]
public function employees(
    EmployeeStatsService $employeeStatsService
): Response {
    $data = $employeeStatsService->getEmployeesWithStats();

    return $this->render('admin/employees/employees.html.twig', [
        'employees' => $data['employees'],
        'stats' => $data['stats'],
    ]);
}
 #[Route('/employees/search', name: 'admin_employees_search')]
    public function employeesSearch(Request $request, EmployeeRepository $employeeRepo): Response
    {
        $q = $request->query->get('q', '');
        $status = $request->query->get('status', '');

        $employees = $qb->createQueryBuilder('a');

        if ($q) {
            $qb->andWhere('a.firstName LIKE :q OR a.lastName LIKE :q OR a.phone LIKE :q')
               ->setParameter('q', '%' . $q . '%');
        }

        if ($status) {
            $qb->andWhere('a.status = :status')
               ->setParameter('status', $status);
        }

        $employees = $qb->getQuery()->getResult();

        return $this->render('admin/employees/_employees_table.html.twig', [
            'employees' => $employees,
        ]);
    }

   #[Route('/employees/new', name: 'admin_employee_new')]
public function newEmployee(
    Request $request,
    EmployeeCreatorService $employeeCreatorService
): Response {
    $employee = new Employee();

    $form = $this->createFormBuilder($employee)
        ->add('firstName', TextType::class, ['label' => 'Prénom'])
        ->add('lastName', TextType::class, ['label' => 'Nom'])
        ->add('phone', TextType::class, [
            'required' => false,
            'label' => 'Téléphone'
        ])
        ->add('hourlyRate', MoneyType::class, [
            'label' => 'Salaire horaire',
            'currency' => 'EUR'
        ])
        ->getForm();

    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $employeeCreatorService->create($employee);

        $this->addFlash('success', 'Employé créé avec succès !');
        return $this->redirectToRoute('admin_employees');
    }

    return $this->render('admin/employees/employee_new.html.twig', [
        'form' => $form->createView(),
    ]);
}


   #[Route('/employees/{id}/edit', name: 'admin_employee_edit')]
    public function editEmployee(Request $request, EmployeeRepository $employeeRepo, EntityManagerInterface $em, int $id): Response
    {
        $employee = $employeeRepo->find($id);

        if (!$employee) {
            throw $this->createNotFoundException("Employé non trouvé");
        }

        $form = $this->createFormBuilder($employee)
            ->add('firstName', TextType::class, ['label' => 'Prénom'])
            ->add('lastName', TextType::class, ['label' => 'Nom'])
            ->add('phone', TextType::class, ['label' => 'Téléphone', 'required' => false])
            ->add('hourlyRate', MoneyType::class, ['label' => 'Taux horaire', 'currency' => 'EUR'])
            ->add('status', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Actif' => 'ACTIF',
                    'Inactif' => 'INACTIF',
                ],
            ])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Employé modifié avec succès !');
            return $this->redirectToRoute('admin_employees');
        }

        return $this->render('admin/employees/employee_edit.html.twig', [
            'form' => $form->createView(),
            'employee' => $employee,
        ]);
    }


  #[Route('/employees/{id}/delete', name: 'admin_employee_delete', methods: ['POST'])]
public function deleteEmployee(
    Request $request,
    EmployeeRepository $employeeRepo,
    EmployeeDeleterService $employeeDeleterService,
    int $id
): Response {
    $employee = $employeeRepo->find($id);

    if (!$employee) {
        throw $this->createNotFoundException("Employé non trouvé");
    }

    if ($this->isCsrfTokenValid('delete' . $employee->getId(), $request->request->get('_token'))) {
        $employeeDeleterService->delete($employee);
        $this->addFlash('success', 'Employé supprimé avec succès !');
    }

    return $this->redirectToRoute('admin_employees');
}


    // ==================== PLANNING ====================

   #[Route('/planning', name: 'admin_planning')]
public function planning(
    Request $request,
    PlanningService $planningService
): Response {
    $view = $request->query->get('view', 'month');
    $dateStr = $request->query->get('date', date('Y-m-d'));
    $currentDate = new \DateTime($dateStr);

    $data = $planningService->getPlanningData($view, $currentDate);

    return $this->render('admin/shifts/planning.html.twig', [
        'view' => $view,
        'currentDate' => $currentDate,
        'startDate' => $data['startDate'],
        'endDate' => $data['endDate'],
        'shiftsByDate' => $data['shiftsByDate'],
        'employees' => $data['employees'],
    ]);
}


   #[Route('/planning/calendar', name: 'admin_planning_calendar')]
public function planningCalendar(
    Request $request,
    PlanningService $planningService
): Response {
    $view = $request->query->get('view', 'month');
    $dateStr = $request->query->get('date', date('Y-m-d'));
    $currentDate = new \DateTime($dateStr);

    $data = $planningService->getPlanningData($view, $currentDate);

    return $this->render('admin/shifts/_planning_calendar.html.twig', [
        'view' => $view,
        'currentDate' => $currentDate,
        'startDate' => $data['startDate'],
        'endDate' => $data['endDate'],
        'shiftsByDate' => $data['shiftsByDate'],
    ]);
}


   #[Route('/planning/day/{date}', name: 'admin_planning_day')]
public function planningDay(
    string $date,
    PlanningService $planningService
): Response {
    $currentDate = new \DateTime($date);

    $data = $planningService->getDayPlanning($currentDate);

    return $this->render('admin/shifts/planning_day.html.twig', $data);
}




#[Route('/shifts/new', name: 'admin_shift_new')]
public function newShift(
    Request $request,
    ShiftCreatorService $shiftCreator,
    EmployeeRepository $employeeRepo
): Response {
    $shift = new Shift();

    $form = $this->createFormBuilder($shift)
        ->add('employee', EntityType::class, [
            'class' => Employee::class,
            'choice_label' => fn($employee) => $employee->getFirstName().' '.$employee->getLastName(),
            'label' => 'Employé',
            'query_builder' => fn($repo) =>
                $repo->createQueryBuilder('a')
                     ->where("a.status = 'ACTIF'")
                     ->orderBy('a.lastName', 'ASC'),
        ])
        ->add('shiftDate', null, [
            'widget' => 'single_text',
            'label' => 'Date',
        ])
        ->add('startTime', null, [
            'widget' => 'single_text',
            'label' => 'Heure de début',
        ])
        ->add('endTime', null, [
            'widget' => 'single_text',
            'label' => 'Heure de fin',
        ])
        ->add('type', ChoiceType::class, [
            'label' => 'Type',
            'choices' => [
                'Jour' => 'JOUR',
                'Nuit' => 'NUIT',
            ],
        ])
        ->add('status', ChoiceType::class, [
            'label' => 'Statut',
            'choices' => [
                'Planifié' => 'PLANIFIE',
                'Confirmé' => 'CONFIRME',
                'Effectué' => 'EFFECTUE',
                'Annulé' => 'ANNULE',
            ],
        ])
        ->getForm();

    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $shiftCreator->create($shift);

        $this->addFlash('success', 'Shift créé avec succès !');
        return $this->redirectToRoute('admin_planning');
    }

    return $this->render('admin/shifts/shift_new.html.twig', [
        'form' => $form->createView(),
    ]);
}



#[Route('/shifts/{id}/edit', name: 'admin_shift_edit')]
public function editShift(
    Request $request,
    ShiftRepository $shiftRepo,
    ShiftUpdaterService $shiftUpdater,
    int $id
): Response {
    $shift = $shiftRepo->find($id);
    if (!$shift) {
        throw $this->createNotFoundException("Shift non trouvé");
    }

    $form = $this->createFormBuilder($shift)
        ->add('employee', EntityType::class, [
            'class' => Employee::class,
            'choice_label' => fn($employee) => $employee->getFirstName().' '.$employee->getLastName(),
            'label' => 'Employé',
            'query_builder' => fn($repo) =>
                $repo->createQueryBuilder('a')
                     ->where("a.status = 'ACTIF'")
                     ->orderBy('a.lastName', 'ASC'),
        ])
        ->add('shiftDate', null, [
            'widget' => 'single_text',
            'label' => 'Date',
        ])
        ->add('startTime', null, [
            'widget' => 'single_text',
            'label' => 'Heure de début',
        ])
        ->add('endTime', null, [
            'widget' => 'single_text',
            'label' => 'Heure de fin',
        ])
        ->add('type', ChoiceType::class, [
            'label' => 'Type',
            'choices' => [
                'Jour' => 'JOUR',
                'Nuit' => 'NUIT',
            ],
        ])
        ->add('status', ChoiceType::class, [
            'label' => 'Statut',
            'choices' => [
                'Planifié' => 'PLANIFIE',
                'Confirmé' => 'CONFIRME',
                'Effectué' => 'EFFECTUE',
                'Annulé' => 'ANNULE',
            ],
        ])
        ->getForm();

    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $shiftUpdater->update($shift);

        $this->addFlash('success', 'Shift modifié avec succès !');
        return $this->redirectToRoute('admin_planning');
    }

    return $this->render('admin/shifts/shift_edit.html.twig', [
        'form' => $form->createView(),
        'shift' => $shift,
    ]);
}


   

#[Route('/shifts/{id}/delete', name: 'admin_shift_delete', methods: ['POST'])]
public function deleteShift(
    Request $request,
    ShiftRepository $shiftRepo,
    ShiftDeleterService $shiftDeleter,
    int $id
): Response {
    $shift = $shiftRepo->find($id);
    if (!$shift) {
        throw $this->createNotFoundException("Shift non trouvé");
    }

    if ($this->isCsrfTokenValid('delete' . $shift->getId(), $request->request->get('_token'))) {
        $shiftDeleter->delete($shift);
        $this->addFlash('success', 'Shift supprimé avec succès !');
    }

    return $this->redirectToRoute('admin_planning');
}


    // ==================== PAIEMENTS ====================



#[Route('/payments', name: 'admin_payments')]
public function payments(
    Request $request,
    PaymentReportService $paymentReportService,
    EmployeeRepository $employeeRepo
): Response {
    $period = $request->query->get('period', date('Y-m'));
    $employeeId = $request->query->get('employee');

    $report = $paymentReportService->getPaymentsReport(
        $period,
        $employeeId ? (int) $employeeId : null
    );

    return $this->render('admin/payments/payments.html.twig', [
        'payments' => $report['payments'],
        'employees' => $employeeRepo->findAll(),
        'currentPeriod' => $period,
        'currentEmployee' => $employeeId,
        'stats' => $report['stats'],
    ]);
}


#[Route('/payments/generate', name: 'admin_payments_generate', methods: ['POST'])]
public function generatePayments(
    Request $request,
    PaymentGeneratorService $paymentGeneratorService
): Response {
    $period = $request->request->get('period', date('Y-m'));

    $paymentGeneratorService->generateForPeriod($period);

    $this->addFlash(
        'success',
        'Paiements générés pour la période ' . $period
    );

    return $this->redirectToRoute('admin_payments', [
        'period' => $period,
    ]);
}

#[Route('/payments/{id}/mark-paid', name: 'admin_payment_mark_paid', methods: ['POST'])]
public function markPaymentPaid(
    Request $request,
    Payment $payment,
    PaymentStatusService $paymentStatusService
): Response {
    $paymentDate = $request->request->get('payment_date');

    if ($paymentDate) {
        $paymentStatusService->markAsPaid(
            $payment,
            new \DateTime($paymentDate)
        );

        $this->addFlash('success', 'Paiement marqué comme effectué.');
    }

    return $this->redirectToRoute('admin_payments');
}

    #[Route('/payments/{id}/update', name: 'admin_payment_update', methods: ['POST'])]
    public function updatePayment(Request $request, Payment $payment, EmployeeRepository $employeeRepo, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('payment_edit' . $payment->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_payment_edit', ['id' => $payment->getId()]);
        }

        $employeeId = $request->request->get('employee_id');
        $period = $request->request->get('period');
        $hoursDay = $request->request->get('hours_day');
        $hoursNight = $request->request->get('hours_night');
        $amount = $request->request->get('amount');
        $paymentDate = $request->request->get('payment_date');

        $employee = $employeeRepo->find($employeeId);
        if ($employee) {
            $payment->setEmployee($employee);
        }

        $payment->setPeriod($period);
        $payment->setTotalHoursDay($hoursDay);
        $payment->setTotalHoursNight($hoursNight);
        $payment->setTotalAmount($amount);
        
        if ($paymentDate) {
            $payment->setPaymentDate(new \DateTime($paymentDate));
        } else {
            $payment->setPaymentDate(null);
        }

        $em->flush();
        $this->addFlash('success', 'Paiement modifié avec succès.');

        return $this->redirectToRoute('admin_payments');
    }


    // ==================== UTILISATEURS ====================

#[Route('/users', name: 'admin_users')]
public function users(UserRepository $userRepo): Response
{
    return $this->render('admin/users/users.html.twig', [
        'users' => $userRepo->findAll(),
    ]);
}

#[Route('/users/{id}/edit', name: 'admin_user_edit', methods: ['POST'])]
public function editUser(
    Request $request,
    User $user,
    UserUpdaterService $userUpdaterService
): Response {
    $userUpdaterService->update(
        $user,
        $request->request->get('email'),
        $request->request->get('role'),
        $request->request->get('password')
    );

    $this->addFlash('success', 'Utilisateur modifié avec succès.');

    return $this->redirectToRoute('admin_users');
}

#[Route('/users/{id}/delete', name: 'admin_user_delete', methods: ['POST'])]
public function deleteUser(
    Request $request,
    User $user,
    UserDeletionService $userDeletionService
): Response {
    if ($this->isCsrfTokenValid('delete' . $user->getId(), $request->request->get('_token'))) {
        try {
            $userDeletionService->delete($user);
            $this->addFlash('success', 'Utilisateur supprimé avec succès.');
        } catch (\LogicException $e) {
            $this->addFlash('error', $e->getMessage());
        }
    }

    return $this->redirectToRoute('admin_users');
}


    // ==================== RAPPORTS ====================

#[Route('/reports', name: 'admin_reports')]
public function reports(
    EmployeeRepository $agentRepo,
    ReportStatsService $reportStatsService
): Response {
    $currentMonth = date('Y-m');
    $startOfMonth = new \DateTime('first day of this month');
    $endOfMonth = new \DateTime('last day of this month');

    $stats = $reportStatsService->getMonthlyStats($startOfMonth, $endOfMonth);

    return $this->render('admin/reports/reports.html.twig', [
        'currentMonth' => $currentMonth,
        'stats' => $stats,
        'employees' => $agentRepo->findAll(),
    ]);
}

#[Route('/reports/hours-csv', name: 'admin_report_hours_csv')]
public function exportHoursCsv(
    Request $request,
    HoursReportService $hoursReportService
): Response {
    $period = $request->query->get('period', date('Y-m'));

    $rows = [];
    $rows[] = ['Employé', 'Heures Jour', 'Heures Nuit', 'Total Heures', 'Taux Horaire', 'Montant Estimé'];

    $data = $hoursReportService->getMonthlyHours($period);

    foreach ($data as $item) {
        $rows[] = [
            $item['employee']->getFirstName() . ' ' . $item['employee']->getLastName(),
            number_format($item['hours_day'], 2),
            number_format($item['hours_night'], 2),
            number_format($item['total_hours'], 2),
            number_format($item['hourly_rate'], 2) . '€',
            number_format($item['amount'], 2) . '€',
        ];
    }

    $csv = $this->generateCsv($rows);

    return new Response($csv, 200, [
        'Content-Type' => 'text/csv; charset=utf-8',
        'Content-Disposition' => 'attachment; filename="rapport-heures-' . $period . '.csv"',
    ]);
}


#[Route('/reports/payments-csv', name: 'admin_report_payments_csv')]
public function exportPaymentsCsv(
    Request $request,
    PaymentsReportService $paymentsReportService
): Response {
    $periodFrom = $request->query->get('from', date('Y-m'));
    $periodTo = $request->query->get('to', date('Y-m'));

    $rows = [];
    $rows[] = ['Période', 'Employé', 'Heures Jour', 'Heures Nuit', 'Total Heures', 'Montant', 'Date Paiement', 'Statut'];

    $data = $paymentsReportService->getPaymentsBetween($periodFrom, $periodTo);

    foreach ($data as $item) {
        $rows[] = [
            $item['period'],
            $item['employee']->getFirstName() . ' ' . $item['employee']->getLastName(),
            number_format($item['hours_day'], 2),
            number_format($item['hours_night'], 2),
            number_format($item['total_hours'], 2),
            number_format($item['amount'], 2) . '€',
            $item['payment_date'] ? $item['payment_date']->format('d/m/Y') : '',
            $item['is_paid'] ? 'Payé' : 'En attente',
        ];
    }

    $csv = $this->generateCsv($rows);

    return new Response($csv, 200, [
        'Content-Type' => 'text/csv; charset=utf-8',
        'Content-Disposition' => sprintf(
            'attachment; filename="export-paiements-%s-a-%s.csv"',
            $periodFrom,
            $periodTo
        ),
    ]);
}


#[Route('/reports/employee/{id}', name: 'admin_report_employee')]
public function employeeReport(
    Employee $employee,
    Request $request,
    EmployeeReportService $employeeReportService
): Response {
    $period = $request->query->get('period', date('Y-m'));

    $report = $employeeReportService->getMonthlyReport($employee, $period);

    return $this->render('admin/reports/report_employee.html.twig', [
        'employee' => $employee,
        'period' => $period,
        'shifts' => $report['shifts'],
        'stats' => $report['stats'],
        'payment' => $report['payment'],
    ]);
}

#[Route('/reports/company', name: 'admin_report_company')]
public function companyReport(
    Request $request,
    CompanyReportService $companyReportService
): Response {
    $period = $request->query->get('period', date('Y-m'));
    $startOfMonth = new \DateTime($period . '-01');
    $endOfMonth = new \DateTime($period . '-01');
    $endOfMonth->modify('last day of this month');

    $report = $companyReportService->getCompanyReport($startOfMonth, $endOfMonth);

    return $this->render('admin/reports/report_company.html.twig', [
        'period' => $period,
        'report' => $report,
    ]);
}

#[Route('/reports/company/pdf', name: 'admin_report_company_pdf')]
public function companyReportPdf(
    Request $request,
    CompanyReportService $companyReportService,
    PdfService $pdfService
): Response {
    $period = $request->query->get('period', date('Y-m'));
    $startOfMonth = new \DateTime($period . '-01');
    $endOfMonth = new \DateTime($period . '-01');
    $endOfMonth->modify('last day of this month');

    $report = $companyReportService->getCompanyReport($startOfMonth, $endOfMonth);

    // Générer le PDF
    $html = $this->renderView('admin/reports/report_company_pdf.html.twig', [
        'period' => $period,
        'report' => $report,
    ]);

    $filename = 'rapport-entreprise-' . $period . '.pdf';

    return $pdfService->generatePdfResponse($html, $filename);
}


}
