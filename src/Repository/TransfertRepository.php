<?php

namespace App\Repository;

use App\Entity\Transfert;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends ServiceEntityRepository<Transfert>
 */
class TransfertRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Transfert::class);
    }

    //    /**
    //     * @return Transfert[] Returns an array of Transfert objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('t.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Transfert
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    public function findLastThreeTransfertsByDirection(int $directionId): array
    {
        return $this->createQueryBuilder('t')
            ->join('t.user', 'u') // Jointure avec l'utilisateur
            ->join('u.direction', 'd') // Jointure avec la direction de l'utilisateur
            ->where('d.id = :directionId') // Filtre sur la direction
            ->setParameter('directionId', $directionId)
            ->orderBy('t.dateTransfert', 'DESC') // Tri par date de transfert (les plus récents en premier)
            ->setMaxResults(3) // Limite les résultats aux 3 derniers transferts
            ->getQuery()
            ->getResult();
    }

    public function countSentByUser(int $userId): int
    {
        return $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->where('t.envoyeur = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Retourne le nombre total de transferts reçus par un utilisateur.
     */
    public function countReceivedByUser(int $userId): int
    {
        return $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->where('t.user = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getTransfersByDayOfWeek($userId)
    {
        $conn = $this->getEntityManager()->getConnection();
        $sql = "
        SELECT 
            DATE_FORMAT(t.date_transfert, '%w') as dayOfWeek,
            COUNT(t.id) as transfers
        FROM transfert t
        WHERE t.user_id = :userId
        GROUP BY dayOfWeek
        ORDER BY dayOfWeek ASC
    ";

        // Préparation et exécution de la requête
        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery(['userId' => $userId])->fetchAllAssociative();

        // Mapping des jours de la semaine
        $daysOfWeek = [
            0 => 'Dim',
            1 => 'Lun',
            2 => 'Mar',
            3 => 'Mer',
            4 => 'Jeu',
            5 => 'Ven',
            6 => 'Sam'
        ];

        // Transformation des résultats
        $data = [];
        foreach ($result as $row) {
            $data[] = [
                'name' => $daysOfWeek[(int)$row['dayOfWeek']], // Cast pour éviter des erreurs d'index
                'transfers' => (int)$row['transfers'] // Cast pour garantir un entier
            ];
        }

        return $data;
    }

    public function getTransfersByDayOfWeekEnvoyer($userId)
    {
        $conn = $this->getEntityManager()->getConnection();
        $sql = "
    SELECT 
        DATE_FORMAT(t.date_transfert, '%w') as dayOfWeek,
        COUNT(t.id) as transfers
    FROM transfert t
    WHERE t.envoyeur_id = :userId
    GROUP BY dayOfWeek
    ORDER BY dayOfWeek ASC
    ";

        // Préparation et exécution de la requête
        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery(['userId' => $userId])->fetchAllAssociative();

        // Mapping des jours de la semaine
        $daysOfWeek = [
            0 => 'Dim',
            1 => 'Lun',
            2 => 'Mar',
            3 => 'Mer',
            4 => 'Jeu',
            5 => 'Ven',
            6 => 'Sam'
        ];

        // Transformation des résultats
        $data = [];
        foreach ($result as $row) {
            $data[] = [
                'name' => $daysOfWeek[(int)$row['dayOfWeek']], // Cast pour éviter des erreurs d'index
                'transfers' => (int)$row['transfers'] // Cast pour garantir un entier
            ];
        }

        return $data;
    }
}
