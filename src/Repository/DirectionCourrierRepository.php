<?php

namespace App\Repository;

use App\Entity\DirectionCourrier;
use App\Entity\Direction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DirectionCourrier>
 */
class DirectionCourrierRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DirectionCourrier::class);
    }

    //    /**
    //     * @return DirectionCourrier[] Returns an array of DirectionCourrier objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('d')
    //            ->andWhere('d.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('d.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?DirectionCourrier
    //    {
    //        return $this->createQueryBuilder('d')
    //            ->andWhere('d.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    /**
     * Compter le nombre de courriers pour une direction spécifique
     *
     * @param Direction $direction
     * @return int
     */
    public function countCourriersByDirection(Direction $direction): int
    {
        return $this->createQueryBuilder('dc')
            ->select('COUNT(dc.id)')
            ->where('dc.direction = :direction')
            ->setParameter('direction', $direction)
            ->getQuery()
            ->getSingleScalarResult();
    }
}