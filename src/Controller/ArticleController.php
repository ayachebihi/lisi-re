<?php

namespace App\Controller;

use App\Entity\Article;
use App\Entity\Comment;
use App\Form\ArticleType;
use App\Form\CommentType;
use App\Repository\ArticleRepository;
use App\Service\ArticleImages;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/article')]
class ArticleController extends AbstractController
{
    #[Route('/new', name: 'article_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(Request $request, EntityManagerInterface $em, ArticleImages $images): Response
    {
        $article = new Article();
        $article->setAuthor($this->getUser());

        return $this->save($request, $article, $em, $images);
    }

    #[Route('/{id}/edit', name: 'article_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(Request $request, Article $article, EntityManagerInterface $em, ArticleImages $images): Response
    {
        return $this->save($request, $article, $em, $images);
    }

    private function save(Request $request, Article $article, EntityManagerInterface $em, ArticleImages $images): Response
    {
        $form = $this->createForm(ArticleType::class, $article);
        if (!$article->getImage()) {
            $form->remove('removeImage');
        }
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $previous = $article->getImage();
            $file = $form->get('image')->getData();
            $new = null;
            try {
                $new = $file ? $images->store($file) : null;
            } catch (FileException) {
                $form->get('image')->addError(new FormError('Impossible d’enregistrer l’image. Réessayez.'));
            }
            if ($form->isValid()) {
                $article->setImage($new ?? ($form->has('removeImage') && $form->get('removeImage')->getData() ? null : $previous));
                try {
                    $em->persist($article);
                    $em->flush();
                } catch (\Throwable $error) {
                    if ($new) {
                        $images->discard($new);
                    }
                    throw $error;
                }

                if ($previous !== $article->getImage()) {
                    $images->cleanup($previous);
                }
                $this->addFlash('success', 'Article enregistré.');

                return $this->redirectToRoute('admin_articles');
            }
        }

        return $this->render('article/form.html.twig', ['article' => $article, 'form' => $form]);
    }

    #[Route('/{id}', name: 'article_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(Article $article, Request $request, EntityManagerInterface $em, ArticleRepository $articles): Response
    {
        $form = null;
        if ($this->getUser()) {
            $comment = (new Comment())->setAuthor($this->getUser())->setArticle($article);
            $form = $this->createForm(CommentType::class, $comment);
            $form->handleRequest($request);
            if ($form->isSubmitted() && $form->isValid()) {
                $em->persist($comment);
                $em->flush();
                $this->addFlash('success', 'Commentaire publié.');

                return $this->redirectToRoute('article_show', ['id' => $article->getId(), '_fragment' => 'commentaires']);
            }
        } elseif ($request->isMethod('POST')) {
            return $this->redirectToRoute('app_login');
        }

        $related = $article->getCategory()
            ? $articles->createQueryBuilder('a')->where('a.category = :category AND a.id != :id')
                ->setParameter('category', $article->getCategory())->setParameter('id', $article->getId())
                ->orderBy('a.createdAt', 'DESC')->setMaxResults(3)->getQuery()->getResult()
            : [];

        $comments = $em->getRepository(\App\Entity\Comment::class)
            ->findBy(['article' => $article], ['createdAt' => 'ASC', 'id' => 'ASC']);

        return $this->render('article/show.html.twig', [
            'article' => $article,
            'comments' => $comments,
            'commentForm' => $form,
            'related' => $related,
        ]);
    }

    #[Route('/{id}/delete', name: 'article_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, Article $article, EntityManagerInterface $em, ArticleImages $images): Response
    {
        if (!$this->isCsrfTokenValid('article_delete_'.$article->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $image = $article->getImage();
        $em->remove($article);
        $em->flush();
        $images->cleanup($image);
        $this->addFlash('success', 'Article supprimé.');

        return $this->redirectToRoute('admin_articles');
    }
}
