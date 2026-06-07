<?php

namespace App\Controller;

use App\Entity\Direction;
use App\Repository\DirectionCourrierRepository;
use App\Repository\CourrierSortantRepository;
use App\Repository\UserRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\CourrierRepository;
use Symfony\Component\HttpFoundation\Response;

class TotalController extends AbstractController
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    #[Route('/direction/{id}/total-courriers', name: 'direction_total_courriers')]
    public function totalCourriersDirection(Direction $direction, DirectionCourrierRepository $directionCourrierRepository): JsonResponse
    {
        // Obtenir le nombre total de courriers pour la direction spécifiée
        $totalCourriers = $directionCourrierRepository->countCourriersByDirection($direction);

        return new JsonResponse([
            'direction' => $direction->getNomDirection(),
            'total_courriers' => $totalCourriers,
        ]);
    }

    #[Route('/courriers-sortants/direction/{directionId}/count', name: 'count_courriers_sortants_by_direction', methods: ['GET'])]
    public function countByDirection(int $directionId, CourrierSortantRepository $courrierSortantRepository, ManagerRegistry $doctrine): JsonResponse
    {
        // Récupérer la direction par son ID en utilisant ManagerRegistry
        $direction = $doctrine->getRepository(Direction::class)->find($directionId);

        if (!$direction) {
            return new JsonResponse(['error' => 'Direction non trouvée'], 404);
        }

        // Obtenir le nombre de courriers sortants pour la direction
        $count = $courrierSortantRepository->countCourriersSortantsByDirection($direction);

        return new JsonResponse(['count' => $count]);
    }

    #[Route('/directions/statistiques', name: 'directions_statistiques', methods: ['GET'])]
    public function getStatistiquesPourToutesLesDirections(DirectionCourrierRepository $directionCourrierRepository, CourrierSortantRepository $courrierSortantRepository): JsonResponse
    {
        $directions = $this->entityManager->getRepository(Direction::class)->findAll();
        $statistiques = [];

        foreach ($directions as $direction) {
            $totalCourriers = $directionCourrierRepository->countCourriersByDirection($direction);
            $totalCourriersSortants = $courrierSortantRepository->countCourriersSortantsByDirection($direction);

            $statistiques[] = [
                'direction' => $direction->getNomDirection(),
                'total_courriers' => $totalCourriers,
                'total_courriers_sortants' => $totalCourriersSortants,
            ];
        }

        return new JsonResponse($statistiques);
    }

    #[Route('/courriers/total', name: 'courriers_total')]
    public function totalCourriers(CourrierRepository $courrierRepository): Response
    {
        $totalCourriers = $courrierRepository->countTotalCourriers();

        return $this->json([
            'total' => $totalCourriers,
        ]);
    }

    #[Route('/courriers-sortants/total', name: 'courriers_sortants_total')]
    public function totalCourriersSortants(CourrierSortantRepository $courrierSortantRepository): Response
    {
        $totalCourriersSortants = $courrierSortantRepository->countTotalCourrierSortants();

        return $this->json([
            'total' => $totalCourriersSortants,
        ]);
    }

    #[Route('/users/count-by-role', name: 'users_count_by_role', methods: ['GET'])]
    public function countUsersByRole(UserRepository $userRepository): JsonResponse
    {
        $countUser = $userRepository->countUsersByRole('Utilisateur');
        $countDirector = $userRepository->countUsersByRole('Directeur');

        return $this->json([
            'total_users' => $countUser,
            'total_directors' => $countDirector,
        ]);
    }

    #[Route('/users/count-by-role/direction/{directionId<\d+>}', name: 'users_count_by_role_direction')]
    public function countUsersByRoleDirection(UserRepository $userRepository, int $directionId): JsonResponse
    {
        $adminCount = $userRepository->countUsersByRoleInDirection('Admin', $directionId);
        $userCount = $userRepository->countUsersByRoleInDirection('Utilisateur', $directionId);
        $directeurCount = $userRepository->countUsersByRoleInDirection('Directeur', $directionId);

        return $this->json([
            'total_users' => $userCount,
            'total_directors' => $directeurCount,
            'total_admin' => $adminCount,
        ]);
    }


    #[Route('/courrier-sortant/total/{userId}', name: 'courrier_sortant_total_userId', methods: ['GET'])]
    public function getTotalCourrierSortant(
        int $userId,
        CourrierSortantRepository $courrierSortantRepository
    ): JsonResponse {
        // Appeler la méthode du repository
        $total = $courrierSortantRepository->countByUser($userId);

        // Retourner le résultat
        return new JsonResponse([
            'userId' => $userId,
            'totalCourrierSortant' => $total,
        ]);
    }
}