<?php

namespace App\Controller;

use App\Repository\ArticleRepository;
use App\Repository\CategoryRepository;
use App\Repository\TagRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PublicDashboardController extends AbstractController
{
    #[Route('/article/', name: 'article_index', methods: ['GET'])]
    #[Route('/dashboard-public', name: 'public_dashboard', methods: ['GET'])]
    public function catalog(Request $request, ArticleRepository $articles, CategoryRepository $categories, TagRepository $tags): Response
    {
        $query = mb_substr(trim($request->query->getString('q')), 0, 120);
        $category = max(0, $request->query->getInt('category'));
        $tag = max(0, $request->query->getInt('tag'));
        $page = max(1, min(1000000, $request->query->getInt('page', 1)));
        $results = $articles->page($query, $category, $tag, $page);
        $pages = max(1, (int) ceil(count($results) / 9));
        if ($page > $pages) {
            return $this->redirectToRoute($request->attributes->get('_route'), ['q' => $query, 'category' => $category, 'tag' => $tag, 'page' => $pages]);
        }

        $account = $request->attributes->get('_route') === 'public_dashboard';
        $summary = [];
        $topTags = [];
        $categorySeries = [];
        if ($account) {
            $summary = ['Articles' => $articles->count(), 'Catégories' => $categories->count(), 'Tags' => $tags->count()];
            $topTags = $tags->createQueryBuilder('t')->select('t.id, t.name, COUNT(a.id) AS articleCount')
                ->join('t.articles', 'a')->groupBy('t.id, t.name')->orderBy('articleCount', 'DESC')
                ->addOrderBy('t.name', 'ASC')->setMaxResults(5)->getQuery()->getArrayResult();
            $categorySeries = $categories->createQueryBuilder('c')->select('c.name AS label, COUNT(a.id) AS value')
                ->leftJoin('c.articles', 'a')->groupBy('c.id, c.name')->orderBy('c.name', 'ASC')
                ->getQuery()->getArrayResult();
        }

        return $this->render('article/index.html.twig', [
            'articles' => $results, 'pages' => $pages, 'page' => $page,
            'filters' => ['q' => $query, 'category' => $category, 'tag' => $tag],
            'categories' => $categories->findBy([], ['name' => 'ASC']),
            'tags' => $tags->findBy([], ['name' => 'ASC']),
            'account' => $account,
            'summary' => $summary, 'topTags' => $topTags, 'categorySeries' => $categorySeries,
        ]);
    }
}
