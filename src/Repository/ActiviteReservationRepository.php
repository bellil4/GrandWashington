<?php

namespace App\Repository;

use App\Entity\ActiviteReservation;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ActiviteReservation> */
class ActiviteReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ActiviteReservation::class);
    }

    public function forUserQuery(User $user, ?string $status = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('r')
            ->addSelect('s', 'a', 'c')
            ->join('r.session', 's')
            ->join('s.activity', 'a')
            ->join('a.category', 'c')
            ->andWhere('r.user = :user')
            ->setParameter('user', $user)
            ->orderBy('s.startsAt', 'DESC');

        if ($status && isset(ActiviteReservation::STATUSES[$status])) {
            $qb->andWhere('r.status = :status')->setParameter('status', $status);
        }
        return $qb;
    }

    public function adminQuery(?string $query, ?string $status, ?string $from, ?string $to): QueryBuilder
    {
        $qb = $this->createQueryBuilder('r')
            ->addSelect('u', 's', 'a')
            ->join('r.user', 'u')
            ->join('r.session', 's')
            ->join('s.activity', 'a')
            ->orderBy('s.startsAt', 'DESC');

        if ($query) {
            $qb->andWhere('LOWER(r.reference) LIKE :q OR LOWER(u.email) LIKE :q OR LOWER(u.firstName) LIKE :q OR LOWER(u.lastName) LIKE :q OR LOWER(a.name) LIKE :q')
                ->setParameter('q', '%'.mb_strtolower(addcslashes($query, '%_')).'%');
        }
        if ($status && isset(ActiviteReservation::STATUSES[$status])) {
            $qb->andWhere('r.status = :status')->setParameter('status', $status);
        }
        if ($from && ($date = \DateTimeImmutable::createFromFormat('!Y-m-d', $from))) {
            $qb->andWhere('s.startsAt >= :from')->setParameter('from', $date);
        }
        if ($to && ($date = \DateTimeImmutable::createFromFormat('!Y-m-d', $to))) {
            $qb->andWhere('s.startsAt < :to')->setParameter('to', $date->modify('+1 day'));
        }
        return $qb;
    }

    /** @return array<string, int> */
    public function countByStatus(): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.status AS status, COUNT(r.id) AS total')
            ->groupBy('r.status')
            ->getQuery()->getArrayResult();
        $counts = array_fill_keys(array_keys(ActiviteReservation::STATUSES), 0);
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    public function countPending(): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.status = :pending')
            ->setParameter('pending', ActiviteReservation::STATUS_PENDING)
            ->getQuery()->getSingleScalarResult();
    }

    /** @return ActiviteReservation[] */
    public function upcomingForUser(User $user, int $limit = 3): array
    {
        return $this->createQueryBuilder('r')
            ->addSelect('s', 'a', 'c')
            ->join('r.session', 's')
            ->join('s.activity', 'a')
            ->join('a.category', 'c')
            ->andWhere('r.user = :user')
            ->andWhere('r.status IN (:blocking)')
            ->andWhere('s.startsAt > :now')
            ->setParameter('user', $user)
            ->setParameter('blocking', ActiviteReservation::BLOCKING_STATUSES)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('s.startsAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()->getResult();
    }
}
