<?php

namespace App\Controller;

use App\Repository\ArticleRepository;
use App\Repository\CategoryRepository;
use App\Repository\CommentRepository;
use App\Repository\TagRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'homepage', methods: ['GET'])]
    #[Route('/home', name: 'home', methods: ['GET'])]
    public function index(ArticleRepository $articles, CategoryRepository $categories, TagRepository $tags, CommentRepository $comments): Response
    {
        return $this->render('home/index.html.twig', [
            'articles' => $articles->findLatest(6),
            'categories' => $categories->findBy([], ['name' => 'ASC']),
            'popular' => $articles->popular(),
            'tags' => $tags->findBy([], ['name' => 'ASC']),
            'comments' => $comments->findBy([], ['createdAt' => 'DESC'], 3),
        ]);
    }
}
