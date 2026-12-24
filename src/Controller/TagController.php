<?php
namespace App\Controller;

use App\Entity\Tag;
use App\Form\TagType;
use App\Repository\TagRepository;
use App\Repository\ArticleRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/tag')]
class TagController extends AbstractController
{
    #[Route('/', name:'tag_index')]
    public function index(TagRepository $repo): Response
    {
        return $this->render('tag/index.html.twig', [
            'tags' => $repo->findAll(),
        ]);
    }

    #[Route('/new', name:'tag_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function new(Request $request, ManagerRegistry $doctrine): Response
    {
        $tag = new Tag();
        $form = $this->createForm(TagType::class, $tag);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em = $doctrine->getManager();
            $em->persist($tag);
            $em->flush();
            $this->addFlash('success', 'Tag créé.');

            return $this->redirectToRoute('admin_tags');
        }

        return $this->render('tag/new.html.twig', [
            'form' => $form->createView()
        ]);
    }

    #[Route('/{id}/edit', name:'tag_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function edit(Request $request, Tag $tag, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(TagType::class, $tag);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Tag mis à jour.');
            return $this->redirectToRoute('admin_tags');
        }

        return $this->render('tag/edit.html.twig', [
            'form' => $form->createView()
        ]);
    }

    #[Route('/{id}/articles', name:'articles_by_tag', requirements: ['id' => '\d+'])]
    public function articlesByTag(Tag $tag, ArticleRepository $articleRepository): Response
    {
        $articles = $articleRepository->createQueryBuilder('a')
            ->join('a.tags', 't')
            ->andWhere('t.id = :tagId')
            ->setParameter('tagId', $tag->getId())
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('tag/articles.html.twig', [
            'tag' => $tag,
            'articles' => $articles,
        ]);
    }

    #[Route('/{id}/delete', name:'tag_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(Request $request, Tag $tag, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('tag_delete_'.$tag->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $em->remove($tag);
        $em->flush();
        $this->addFlash('success', 'Tag supprimé.');

        return $this->redirectToRoute('admin_tags');
    }
}
