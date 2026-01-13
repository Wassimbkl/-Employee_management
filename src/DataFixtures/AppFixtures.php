<?php

namespace App\DataFixtures;

use App\Entity\Site;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // Création du site unique de l'entreprise
        $site = new Site();
        $site->setName('Entreprise XYZ');
        $site->setAddress('123 Rue de l\'Entreprise');
        $site->setCity('Paris');
        $site->setContactName('Directeur Général');
        $site->setContactPhone('01 23 45 67 89');
        $site->setIsActive(true);

        $manager->persist($site);
        $manager->flush();
    }
}
