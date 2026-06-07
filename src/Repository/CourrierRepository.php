<?php

namespace App\Repository;

use App\Entity\Courrier;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Courrier>
 */
class CourrierRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Courrier::class);
    }

    //    /**
    //     * @return Courrier[] Returns an array of Courrier objects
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

    //    public function findOneBySomeField($value): ?Courrier
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
    public function countTotalCourriers(): int
    {
        return $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Récupère tous les courriers dont la situation est différente de "achevé".
     *
     * @return Courrier[] Retourne un tableau de courriers
     */
    public function findCourriersNotFinished()
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.situation != :finished')
            ->setParameter('finished', 'achevé')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère tous les courriers dont la situation est "achevé".
     *
     * @return Courrier[] Retourne un tableau de courriers
     */
    public function findCourriersFinished()
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.situation = :finished')
            ->setParameter('finished', 'achevé')
            ->getQuery()
            ->getResult();
    }
}
