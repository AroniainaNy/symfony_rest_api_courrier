<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }
    public function getUser(): ?User
    {
        return $this->security->getUser();
    }
    //    /**
    //     * @return User[] Returns an array of Inscription objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('i')
    //            ->andWhere('i.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('i.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?User
    //    {
    //        return $this->createQueryBuilder('i')
    //            ->andWhere('i.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    public function findUsersByDirectionExceptUser(User $user): array
    {
        // Récupérer la direction de l'utilisateur
        $direction = $user->getDirection();

        // Rechercher les utilisateurs dans la même direction mais exclure l'utilisateur lui-même
        $qb = $this->createQueryBuilder('u')
            ->where('u.direction = :direction')
            ->andWhere('u.id != :userId')  // Exclure l'utilisateur par son ID
            ->setParameter('direction', $direction)
            ->setParameter('userId', $user->getId())
            ->getQuery();

        return $qb->getResult();
    }

    public function findByDirection($directionId)
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.direction = :directionId')
            ->setParameter('directionId', $directionId)
            ->getQuery()
            ->getResult();
    }

    public function countUsersByRole(string $role): int
    {
        return $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.roles LIKE :role')
            ->setParameter('role', '%"' . $role . '"%')  // Vérifier que le rôle exact existe dans le tableau
            ->getQuery()
            ->getSingleScalarResult();
    }
    public function countUsersByRoleInDirection(string $role, int $directionId): int
    {
        return $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.direction = :directionId')
            ->andWhere('u.roles LIKE :role')
            ->setParameter('directionId', $directionId)
            ->setParameter('role', '%"' . $role . '"%') // Ajoutez les guillemets pour correspondre au JSON
            ->getQuery()
            ->getSingleScalarResult();
    }
}
