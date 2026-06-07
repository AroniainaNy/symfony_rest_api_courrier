<?php

namespace App\Controller;

use App\Entity\Direction;
use App\Repository\DirectionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

class DirectionController extends AbstractController
{
    private $entityManager;

    private $directionRepository;
    public function __construct(EntityManagerInterface $entityManager, DirectionRepository $directionRepository)
    {
        $this->entityManager = $entityManager;
        $this->directionRepository = $directionRepository;
    }

    #[Route('/direction', name: 'api_direction_add', methods: ['POST'])]
    public function addDirection(
        Request $request,
        DirectionRepository $directionRepository
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['nomDirection'], $data['codeDirection'])) {
            return new JsonResponse(['error' => 'Données manquantes.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $existingDirection = $directionRepository->findOneBy([
            'nomDirection' => $data['nomDirection'],
            'codeDirection' => $data['codeDirection'],
        ]);

        if ($existingDirection) {
            return new JsonResponse(['error' => 'Cette Direction existe déjà.'], JsonResponse::HTTP_CONFLICT);
        }

        $direction = new Direction();
        $direction->setNomDirection($data['nomDirection']);
        $direction->setCodeDirection($data['codeDirection']);

        try {
            $this->entityManager->persist($direction);
            $this->entityManager->flush();
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors de l\'ajout du direction: ' . $e->getMessage()], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new JsonResponse(['message' => 'Direction ajouté avec succès.', 'id' => $direction->getId()], JsonResponse::HTTP_CREATED);
    }

    #[Route('/direction', name: 'api_direction_list', methods: ['GET'])]
    public function getdirections(): JsonResponse
    {
        $directions = $this->entityManager->getRepository(Direction::class)->findAll();

        $directionData = [];
        foreach ($directions as $direction) {
            $directionData[] = [
                'id' => $direction->getId(),
                'nomDirection' => $direction->getNomDirection(),
                'codeDirection' => $direction->getCodeDirection(),
            ];
        }

        return new JsonResponse($directionData, JsonResponse::HTTP_OK);
    }
    #[Route('/direction/{id<\d+>}', name: 'api_direction_list_id', methods: ['GET'])]
    public function getDirectionId(
        DirectionRepository $directionRepository,
        int $id
    ): JsonResponse {
        $direction = $directionRepository->find($id);

        if (!$direction) {
            return new JsonResponse(['error' => 'Direction non trouvé.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $directionData = [
            'id' => $direction->getId(),
            'nomDirection' => $direction->getNomDirection(),
            'codeDirection' => $direction->getCodeDirection(),
        ];

        return new JsonResponse($directionData, JsonResponse::HTTP_OK);
    }

    #[Route('/direction/{id<\d+>}', name: 'api_direction_update', methods: ['PUT'])]
    public function updateDirection(
        Request $request,
        DirectionRepository $directionRepository,
        EntityManagerInterface $entityManager,
        int $id
    ): JsonResponse {
        $direction = $directionRepository->find($id);
        if (!$direction) {
            return new JsonResponse(['error' => 'Direction non trouvé.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if ($data === null) {
            return new JsonResponse(['error' => 'Données JSON invalides.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        if (isset($data['nomDirection']) && is_string($data['nomDirection'])) {
            $direction->setNomDirection($data['nomDirection']);
        }
        if (isset($data['codeDirection']) && is_string($data['codeDirection'])) {
            $direction->setCodeDirection($data['codeDirection']);
        }

        try {
            $entityManager->flush();
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors de la mise à jour du direction.'], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new JsonResponse(['message' => 'Correspondant mis à jour avec succès.'], JsonResponse::HTTP_OK);
    }

    #[Route('/direction/{id<\d+>}', name: 'api_direction_delete', methods: ['DELETE'])]
    public function deleteDirection(
        DirectionRepository $directionRepository,
        EntityManagerInterface $entityManager,
        int $id
    ): JsonResponse {
        $direction = $directionRepository->find($id);
        if (!$direction) {
            return new JsonResponse(['error' => 'Direction non trouvée.'], JsonResponse::HTTP_NOT_FOUND);
        }

        try {
            $entityManager->remove($direction);
            $entityManager->flush();
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors de la suppression de la direction: ' . $e->getMessage()], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new JsonResponse(['message' => 'Direction supprimée avec succès.'], JsonResponse::HTTP_OK);
    }

    #[Route('/direction/{codeDirection}/courriers', name: 'api_direction_courriers', methods: ['GET'])]
    public function getDirectionCourriers(string $codeDirection): JsonResponse
    {
        // Recherche la direction par codeDirection
        $direction = $this->directionRepository->findOneBy(['codeDirection' => $codeDirection]);

        // Si la direction n'existe pas, on renvoie une erreur
        if (!$direction) {
            return $this->json(['error' => 'Direction not found'], 404);
        }

        // Récupère les courriers associés à la direction
        $directionCourriers = $direction->getDirectionCourriers();

        // Vérifie si la collection est vide
        if ($directionCourriers->isEmpty()) {
            return $this->json(['message' => 'Aucun courrier trouvé pour cette direction'], 200);
        }

        // Prépare les données des courriers pour la réponse JSON
        $courrierData = [];
        foreach ($directionCourriers as $directionCourrier) {
            $courrier = $directionCourrier->getCourrier();
            $direction = $directionCourrier->getDirection();

            $courrierData[] = [
                'id' => $directionCourrier->getId(),
                'instructions' => $directionCourrier->getInstructions(),
                'actions' => $directionCourrier->getActions(),
                'dateConcerner' => [
                    'date' => $directionCourrier->getDateConcerner()->format('n/j/Y'),
                    'time' => $directionCourrier->getDateConcerner()->format('H:i:s'),
                ],
                'courrier' => [
                    'id' => $courrier->getId(),
                ],
                'direction' => [
                    'id' => $direction->getId(),
                ],
            ];
        }

        // Retourne la réponse JSON avec les courriers
        return $this->json($courrierData);
    }
}
