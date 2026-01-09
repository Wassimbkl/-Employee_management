<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class LoginFixture extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        // Admin
        $admin = new User();
        $admin->setEmail('admin@example.com');
        $admin->setRole('ADMIN');
        $admin->setPassword(
            $this->passwordHasher->hashPassword($admin, 'admin123') // mot de passe initial
        );
        $manager->persist($admin);

        // Employee
        $employee = new User();
        $employee->setEmail('employee@example.com');
        $employee->setRole('EMPLOYEE');
        $employee->setPassword(
            $this->passwordHasher->hashPassword($employee, 'employee123')
        );
        $manager->persist($employee);

        $manager->flush();
    }
}
