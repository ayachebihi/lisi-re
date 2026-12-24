<?php

namespace App\Controller;

use App\Repository\ArticleRepository;
use App\Repository\CategoryRepository;
use App\Repository\CommentRepository;
use App\Repository\TagRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminDashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'admin_dashboard', methods: ['GET'])]
    public function index(ArticleRepository $articles, CategoryRepository $categories, TagRepository $tags, UserRepository $users, CommentRepository $comments): Response
    {
        $categoryCounts = $categories->createQueryBuilder('c')
            ->select('c.name AS label, COUNT(a.id) AS value')->leftJoin('c.articles', 'a')
            ->groupBy('c.id, c.name')->orderBy('c.name', 'ASC')->getQuery()->getArrayResult();
        $publicationCounts = [];
        $now = new \DateTimeImmutable('first day of this month midnight');
        for ($offset = 5; $offset >= 0; --$offset) {
            $start = $now->modify("-{$offset} months");
            $count = $articles->createQueryBuilder('a')->select('COUNT(a.id)')
                ->where('a.createdAt >= :start AND a.createdAt < :end')
                ->setParameter('start', $start)->setParameter('end', $start->modify('+1 month'))
                ->getQuery()->getSingleScalarResult();
            $publicationCounts[] = ['label' => $start->format('m/Y'), 'value' => $count];
        }
        $roles = ['Administrateurs' => 0, 'Utilisateurs' => 0];
        foreach ($users->createQueryBuilder('u')->select('u.roles')->getQuery()->toIterable() as $row) {
            ++$roles[in_array('ROLE_ADMIN', $row['roles'], true) ? 'Administrateurs' : 'Utilisateurs'];
        }

        return $this->render('admin/dashboard.html.twig', [
            'counts' => ['Articles' => $articles->count(), 'Catégories' => $categories->count(),
                'Tags' => $tags->count(), 'Utilisateurs' => array_sum($roles), 'Commentaires' => $comments->count()],
            'charts' => ['Articles par catégorie' => $categoryCounts, 'Publications sur six mois' => $publicationCounts,
                'Comptes par rôle principal' => array_map(static fn ($label, $value) => ['label' => $label, 'value' => $value], array_keys($roles), $roles)],
            'articles' => $articles->findLatest(),
            'users' => $users->findBy([], ['id' => 'DESC'], 5),
            'comments' => $comments->findBy([], ['createdAt' => 'DESC', 'id' => 'DESC'], 5),
        ]);
    }

    #[Route('/articles', name: 'admin_articles', methods: ['GET'])]
    public function articles(ArticleRepository $articles): Response
    {
        return $this->render('admin/list.html.twig', ['section' => 'article', 'items' => $articles->findBy([], ['id' => 'DESC'])]);
    }

    #[Route('/categories', name: 'admin_categories', methods: ['GET'])]
    public function categories(CategoryRepository $categories): Response
    {
        return $this->render('admin/list.html.twig', ['section' => 'category', 'items' => $categories->findBy([], ['name' => 'ASC'])]);
    }

    #[Route('/tags', name: 'admin_tags', methods: ['GET'])]
    public function tags(TagRepository $tags): Response
    {
        return $this->render('admin/list.html.twig', ['section' => 'tag', 'items' => $tags->findBy([], ['name' => 'ASC'])]);
    }
}
