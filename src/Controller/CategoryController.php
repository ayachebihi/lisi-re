<?php

namespace App\Controller;

use App\Entity\Category;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/category')]
class CategoryController extends AbstractController
{
    #[Route('/', name: 'category_index')]
    public function index(CategoryRepository $categoryRepo): Response
    {
        $categories = $categoryRepo->findAll();
        return $this->render('category/index.html.twig', [
            'categories' => $categories
        ]);
    }

    #[Route('/new', name: 'category_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($category);
            $em->flush();
            $this->addFlash('success', 'Catégorie créée avec succès !');
            return $this->redirectToRoute('admin_categories');
        }

        return $this->render('category/new.html.twig', [
            'form' => $form->createView()
        ]);
    }

    #[Route('/{id}', name: 'category_show', requirements: ['id' => '\d+'])]
    public function show(?Category $category): Response
    {
        if (!$category) {
            throw $this->createNotFoundException('Cette catégorie n’existe pas.');
        }

        return $this->render('category/show.html.twig', [
            'category' => $category,
            'articles' => $category->getArticles()
        ]);
    }

    #[Route('/{id}/edit', name: 'category_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(?Category $category, Request $request, EntityManagerInterface $em): Response
    {
        if (!$category) {
            throw $this->createNotFoundException('Cette catégorie n’existe pas.');
        }

        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Catégorie mise à jour avec succès !');
            return $this->redirectToRoute('admin_categories');
        }

        return $this->render('category/edit.html.twig', [
            'form' => $form->createView(),
            'category' => $category
        ]);
    }

    #[Route('/{id}/delete', name: 'category_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, ?Category $category, EntityManagerInterface $em): Response
    {
        if (!$category) {
            throw $this->createNotFoundException('Cette catégorie n’existe pas.');
        }

        if (!$this->isCsrfTokenValid('category_delete_'.$category->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        if (!$category->getArticles()->isEmpty()) {
            $this->addFlash('danger', 'Réaffectez les articles de cette catégorie avant de la supprimer.');
            return $this->redirectToRoute('admin_categories');
        }
        $em->remove($category);
        $em->flush();
        $this->addFlash('success', 'Catégorie supprimée avec succès !');
        return $this->redirectToRoute('admin_categories');
    }
}
