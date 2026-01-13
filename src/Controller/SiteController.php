<?php

namespace App\Controller;

use App\Entity\Site;
use App\Form\SiteType;
use App\Repository\SiteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/sites')]
class SiteController extends AbstractController
{
    #[Route('/', name: 'admin_sites')]
    public function index(SiteRepository $siteRepo): Response
    {
        return $this->render('admin/sites/sites.html.twig', [
            'sites' => $siteRepo->findAll(),
        ]);
    }

    #[Route('/new', name: 'admin_site_new')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $site = new Site();
        $form = $this->createForm(SiteType::class, $site);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($site);
            $entityManager->flush();

            $this->addFlash('success', 'Site créé avec succès.');
            return $this->redirectToRoute('admin_sites');
        }

        return $this->render('admin/sites/new.html.twig', [
            'site' => $site,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_site_edit')]
    public function edit(Request $request, Site $site, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(SiteType::class, $site);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Site modifié avec succès.');
            return $this->redirectToRoute('admin_sites');
        }

        return $this->render('admin/sites/edit.html.twig', [
            'site' => $site,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_site_delete', methods: ['POST'])]
    public function delete(Request $request, Site $site, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$site->getId(), $request->get('_token'))) {
            $entityManager->remove($site);
            $entityManager->flush();

            $this->addFlash('success', 'Site supprimé avec succès.');
        }

        return $this->redirectToRoute('admin_sites');
    }
}