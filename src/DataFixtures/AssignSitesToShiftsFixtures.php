<?php

namespace App\DataFixtures;

use App\Entity\Shift;
use App\Repository\SiteRepository;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class AssignSitesToShiftsFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(
        private SiteRepository $siteRepo
    ) {}

    public function load(ObjectManager $manager): void
    {
        $sites = $this->siteRepo->findAll();
        if (empty($sites)) {
            return; // Pas de sites, rien à faire
        }

        // Récupérer tous les shifts sans site
        $shifts = $manager->getRepository(Shift::class)->findBy(['site' => null]);

        foreach ($shifts as $shift) {
            // Assigner un site aléatoire
            $randomSite = $sites[array_rand($sites)];
            $shift->setSite($randomSite);
            $manager->persist($shift);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            AppFixtures::class,
            ShiftDecemberFixtures::class,
        ];
    }
}