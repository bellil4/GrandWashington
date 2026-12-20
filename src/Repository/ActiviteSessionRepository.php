<?php

namespace App\Repository;

use App\Entity\Activite;
use App\Entity\ActiviteSession;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ActiviteSession> */
class ActiviteSessionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ActiviteSession::class);
    }

    /** @return ActiviteSession[] */
    public function upcomingForActivity(Activite $activity): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.activity = :activity')
            ->andWhere('s.startsAt > :now')
            ->andWhere('s.isAvailable = true')
            ->andWhere('s.reservedParticipants < s.capacity')
            ->setParameter('activity', $activity)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('s.startsAt', 'ASC')
            ->getQuery()->getResult();
    }
}
