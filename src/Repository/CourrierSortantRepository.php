<?php

namespace App\Repository;

use App\Entity\CourrierSortant;
use App\Entity\Direction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CourrierSortant>
 */
class CourrierSortantRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CourrierSortant::class);
    }

    //    /**
    //     * @return CourrierSortant[] Returns an array of CourrierSortant objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('c.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?CourrierSortant
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    public function findByDirection(Direction $direction): array
    {
        return $this->createQueryBuilder('cs')
            ->join('cs.user', 'u')
            ->where('u.direction = :direction')
            ->setParameter('direction', $direction)
            ->getQuery()
            ->getResult();
    }

    public function countCourriersSortantsByDirection(Direction $direction): int
    {
        return $this->createQueryBuilder('cs')
            ->select('COUNT(cs.id)')
            ->join('cs.user', 'u')
            ->where('u.direction = :direction')
            ->setParameter('direction', $direction)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countTotalCourrierSortants(): int
    {
        return $this->createQueryBuilder('cs')
            ->select('COUNT(cs.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countByUser(int $userId): int
    {
        return $this->createQueryBuilder('cs')
            ->select('COUNT(cs.id)')
            ->where('cs.user = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();
    }
}