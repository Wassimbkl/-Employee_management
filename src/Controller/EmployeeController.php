<?php

namespace App\Controller;

use App\Entity\Employee;
use App\Entity\User;
use App\Form\EmployeeType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class EmployeeController extends AbstractController
{
    #[Route('/admin/employee/new', name: 'app_employee_new')]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $employee = new Employee();
        $form = $this->createForm(EmployeeType::class, $employee);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // 1️⃣ Créer un compte User pour l’employé
            $user = new User();
            $user->setEmail(strtolower($employee->getFirstName() . '.' . $employee->getLastName()) . '@phoenix.com');
            $user->setPassword($passwordHasher->hashPassword($user, '0000'));
            $user->setRole('EMPLOYEE');

            // 2️⃣ Sauvegarder le User d’abord
            $em->persist($user);
            $em->flush(); // le User obtient un ID

            // 3️⃣ Associer le User à l’Employee
            $employee->setUser($user);
            $em->persist($employee);
            $em->flush();

            $this->addFlash('success', 'Nouvel employé ajouté avec succès !');
            return $this->redirectToRoute('admin_employees');
        }

        return $this->render('admin/employees/employee_new.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
