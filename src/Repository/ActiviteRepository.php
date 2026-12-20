<?php

namespace App\Repository;

use App\Entity\Activite;
use App\Entity\ActiviteCategorie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Activite> */
class ActiviteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Activite::class);
    }

    /** @param array{q?: ?string, category?: ?ActiviteCategorie, minPrice?: ?float, maxPrice?: ?float, location?: ?string, available?: ?bool} $filters */
    public function searchQuery(array $filters): QueryBuilder
    {
        $qb = $this->createQueryBuilder('a')
            ->addSelect('c')
            ->join('a.category', 'c')
            ->andWhere('c.isActive = true');

        if (!empty($filters['q'])) {
            $qb->andWhere('LOWER(a.name) LIKE :q OR LOWER(a.shortDescription) LIKE :q')
                ->setParameter('q', '%'.mb_strtolower(addcslashes($filters['q'], '%_')).'%');
        }
        if (!empty($filters['category'])) {
            $qb->andWhere('a.category = :category')->setParameter('category', $filters['category']);
        }
        if (($filters['minPrice'] ?? null) !== null) {
            $qb->andWhere('a.price >= :minPrice')->setParameter('minPrice', $filters['minPrice']);
        }
        if (($filters['maxPrice'] ?? null) !== null) {
            $qb->andWhere('a.price <= :maxPrice')->setParameter('maxPrice', $filters['maxPrice']);
        }
        if (!empty($filters['location'])) {
            $qb->andWhere('LOWER(a.location) LIKE :location')
                ->setParameter('location', '%'.mb_strtolower(addcslashes($filters['location'], '%_')).'%');
        }
        if (($filters['available'] ?? null) !== null) {
            $qb->andWhere('a.isAvailable = :available')->setParameter('available', $filters['available']);
        }

        return $qb->orderBy('a.isAvailable', 'DESC')->addOrderBy('a.name', 'ASC');
    }

    public function adminQuery(?string $query, ?int $categoryId): QueryBuilder
    {
        $qb = $this->createQueryBuilder('a')->addSelect('c')->join('a.category', 'c')->orderBy('a.id', 'DESC');
        if ($query) {
            $qb->andWhere('LOWER(a.name) LIKE :q')->setParameter('q', '%'.mb_strtolower(addcslashes($query, '%_')).'%');
        }
        if ($categoryId) {
            $qb->andWhere('c.id = :categoryId')->setParameter('categoryId', $categoryId);
        }
        return $qb;
    }
}
