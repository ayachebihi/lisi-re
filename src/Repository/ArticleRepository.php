<?php

namespace App\Repository;

use App\Entity\Article;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

class ArticleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Article::class);
    }

    public function findLatest(int $limit = 5): array
    {
        return $this->findBy([], ['createdAt' => 'DESC', 'id' => 'DESC'], $limit);
    }

    public function popular(): array
    {
        return $this->createQueryBuilder('a')
            ->join('a.comments', 'c')
            ->groupBy('a.id')
            ->orderBy('COUNT(c.id)', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->setMaxResults(3)->getQuery()->getResult();
    }

    public function page(string $query, int $category, int $tag, int $page): Paginator
    {
        $builder = $this->createQueryBuilder('a')
            ->addSelect('category')->leftJoin('a.category', 'category')
            ->orderBy('a.createdAt', 'DESC')->addOrderBy('a.id', 'DESC');
        if ($query !== '') {
            $builder->andWhere("LOWER(a.title) LIKE :query ESCAPE '!' OR LOWER(a.content) LIKE :query ESCAPE '!'")
                ->setParameter('query', '%'.strtr(mb_strtolower($query), ['!' => '!!', '%' => '!%', '_' => '!_']).'%');
        }
        if ($category > 0) {
            $builder->andWhere('category.id = :category')->setParameter('category', $category);
        }
        if ($tag > 0) {
            $builder->join('a.tags', 'filterTag')->andWhere('filterTag.id = :tag')->setParameter('tag', $tag);
        }

        return new Paginator($builder->getQuery()->setFirstResult(($page - 1) * 9)->setMaxResults(9), false);
    }
}
