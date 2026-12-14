<?php

namespace App\Controller;

use App\Entity\Article;
use App\Entity\Comment;
use App\Form\ArticleType;
use App\Form\CommentType;
use App\Repository\ArticleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/article')]
class ArticleController extends AbstractController
{
    // ==================== LISTE TOUS LES ARTICLES
    #[Route('/', name: 'article_index')]
    public function index(ArticleRepository $articleRepo): Response
    {
        $articles = $articleRepo->findBy([], ['createdAt' => 'DESC']);

        return $this->render('article/index.html.twig', [
            'articles' => $articles
        ]);
    }

    // ==================== CREER UN ARTICLE ====================
    #[Route('/new', name: 'article_new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user) {
            $this->addFlash('danger', 'Vous devez être connecté pour créer un article.');
            return $this->redirectToRoute('app_login');
        }

        $article = new Article();
        $article->setAuthor($user);

        $form = $this->createForm(ArticleType::class, $article);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $article->setCreatedAt(new \DateTime());
            $em->persist($article);
            $em->flush();

            $this->addFlash('success', 'Article créé avec succès !');

            return $this->redirectToRoute('article_index');
        }

        return $this->render('article/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // ==================== AFFICHER UN ARTICLE + COMMENTAIRES ====================
    #[Route('/{id}', name: 'article_show')]
    public function show(Article $article, Request $request, EntityManagerInterface $em): Response
    {
        $comment = new Comment();

        if ($this->getUser()) {
            $comment->setAuthor($this->getUser());
            $comment->setArticle($article);

            $commentForm = $this->createForm(CommentType::class, $comment);
            $commentForm->handleRequest($request);

            if ($commentForm->isSubmitted() && $commentForm->isValid()) {
                $em->persist($comment);
                $em->flush();
                $this->addFlash('success', 'Commentaire ajouté !');

                return $this->redirectToRoute('article_show', ['id' => $article->getId()]);
            }
        } else {
            $commentForm = null;
        }

        return $this->render('article/show.html.twig', [
            'article' => $article,
            'commentForm' => $commentForm,
        ]);
    }

    // ==================== EDITER UN ARTICLE ====================
    #[Route('/{id}/edit', name: 'article_edit')]
    public function edit(Request $request, Article $article, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ArticleType::class, $article);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Article mis à jour !');
            return $this->redirectToRoute('article_index');
        }

        return $this->render('article/edit.html.twig', [
            'form' => $form->createView(),
            'article' => $article
        ]);
    }

    // ==================== SUPPRIMER UN ARTICLE ====================
    #[Route('/{id}/delete', name: 'article_delete')]
    public function delete(Article $article, EntityManagerInterface $em): Response
    {
        $em->remove($article);
        $em->flush();
        $this->addFlash('success', 'Article supprimé !');

        return $this->redirectToRoute('article_index');
    }
}
