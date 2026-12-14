<?php

namespace App\Controller;

use App\Entity\Comment;
use App\Form\CommentType;
use App\Repository\CommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/comment')]
class CommentController extends AbstractController
{
    #[Route('/', name: 'app_comment_index', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function index(CommentRepository $comments): Response
    {
        return $this->render('admin/list.html.twig', ['section' => 'comment', 'items' => $comments->findBy([], ['id' => 'DESC'])]);
    }

    #[Route('/{id}', name: 'app_comment_show', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function show(Comment $comment): Response
    {
        return $this->render('comment/show.html.twig', ['comment' => $comment]);
    }

    #[Route('/{id}/edit', name: 'app_comment_edit', methods: ['GET', 'POST'])]
    public function edit(Comment $comment, Request $request, EntityManagerInterface $em): Response
    {
        $admin = $this->isGranted('ROLE_ADMIN');
        if (!$admin && $this->getUser() !== $comment->getAuthor()) {
            throw $this->createAccessDeniedException();
        }
        $form = $this->createForm(CommentType::class, $comment);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Commentaire mis à jour.');
            return $admin ? $this->redirectToRoute('app_comment_index')
                : $this->redirectToRoute('article_show', ['id' => $comment->getArticle()->getId(), '_fragment' => 'commentaires']);
        }

        return $this->render('comment/edit.html.twig', ['form' => $form, 'comment' => $comment]);
    }

    #[Route('/{id}/delete', name: 'comment_delete', methods: ['POST'])]
    public function delete(Comment $comment, Request $request, EntityManagerInterface $em): Response
    {
        $admin = $this->isGranted('ROLE_ADMIN');
        if ((!$admin && $this->getUser() !== $comment->getAuthor())
            || !$this->isCsrfTokenValid('comment_delete_'.$comment->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $articleId = $comment->getArticle()->getId();
        $em->remove($comment);
        $em->flush();
        $this->addFlash('success', 'Commentaire supprimé.');

        return $admin ? $this->redirectToRoute('app_comment_index')
            : $this->redirectToRoute('article_show', ['id' => $articleId, '_fragment' => 'commentaires']);
    }
}
