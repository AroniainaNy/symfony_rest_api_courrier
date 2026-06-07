<?php

namespace App\Controller;

use App\Entity\Correspondant;
use App\Repository\CorrespondantRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class CorrespondantController extends AbstractController
{
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    #[Route('/correspondant', name: 'api_correspondant_add', methods: ['POST'])]
    public function addCorrespondant(
        Request $request,
        CorrespondantRepository $correspondantRepository
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['nomCorrespondant'], $data['adresseCorrespondant'], $data['telephoneCorrespondant'])) {
            return new JsonResponse(['error' => 'Données manquantes.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $existingCorrespondant = $correspondantRepository->findOneBy([
            'nomCorrespondant' => $data['nomCorrespondant'],
            'adresseCorrespondant' => $data['adresseCorrespondant'],
            'telephoneCorrespondant' => $data['telephoneCorrespondant'],
        ]);

        if ($existingCorrespondant) {
            return new JsonResponse(['error' => 'Ce correspondant existe déjà.'], JsonResponse::HTTP_CONFLICT);
        }

        $correspondant = new Correspondant();
        $correspondant->setNomCorrespondant($data['nomCorrespondant']);
        $correspondant->setAdresseCorrespondant($data['adresseCorrespondant']);
        $correspondant->setTelephoneCorrespondant($data['telephoneCorrespondant']);

        try {
            $this->entityManager->persist($correspondant);
            $this->entityManager->flush();
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors de l\'ajout du correspondant: ' . $e->getMessage()], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new JsonResponse(['message' => 'Correspondant ajouté avec succès.', 'id' => $correspondant->getId()], JsonResponse::HTTP_CREATED);
    }

    #[Route('/correspondant/{id<\d+>}', name: 'api_correspondant_list_Id', methods: ['GET'])]
    public function getCorrespondantsId(
        CorrespondantRepository $correspondantRepository,
        int $id
    ): JsonResponse {
        $correspondant = $correspondantRepository->find($id);

        if (!$correspondant) {
            return new JsonResponse(['error' => 'Correspondant non trouvé.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $correspondantData = [
            'id' => $correspondant->getId(),
            'nomCorrespondant' => $correspondant->getNomCorrespondant(),
            'adresseCorrespondant' => $correspondant->getAdresseCorrespondant(),
            'telephoneCorrespondant' => $correspondant->getTelephoneCorrespondant(),
        ];

        return new JsonResponse($correspondantData, JsonResponse::HTTP_OK);
    }

    #[Route('/correspondant/{id<\d+>}', name: 'api_correspondant_update', methods: ['PUT'])]
    public function updateCorrespondant(
        Request $request,
        CorrespondantRepository $correspondantRepository,
        EntityManagerInterface $entityManager,
        int $id
    ): JsonResponse {
        $correspondant = $correspondantRepository->find($id);
        if (!$correspondant) {
            return new JsonResponse(['error' => 'Correspondant non trouvé.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if ($data === null) {
            return new JsonResponse(['error' => 'Données JSON invalides.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        if (isset($data['nomCorrespondant']) && is_string($data['nomCorrespondant'])) {
            $correspondant->setNomCorrespondant($data['nomCorrespondant']);
        }
        if (isset($data['adresseCorrespondant']) && is_string($data['adresseCorrespondant'])) {
            $correspondant->setAdresseCorrespondant($data['adresseCorrespondant']);
        }
        if (isset($data['telephoneCorrespondant']) && is_string($data['telephoneCorrespondant'])) {
            $correspondant->setTelephoneCorrespondant($data['telephoneCorrespondant']);
        }

        try {
            $entityManager->flush();
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors de la mise à jour du correspondant.'], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new JsonResponse(['message' => 'Correspondant mis à jour avec succès.'], JsonResponse::HTTP_OK);
    }


    #[Route('/correspondant/{id<\d+>}', name: 'api_correspondant_delete', methods: ['DELETE'])]
    public function deleteCorrespondant(
        CorrespondantRepository $correspondantRepository,
        int $id
    ): JsonResponse {
        $correspondant = $correspondantRepository->find($id);
        if (!$correspondant) {
            return new JsonResponse(['error' => 'Correspondant non trouvé.'], JsonResponse::HTTP_NOT_FOUND);
        }

        try {
            $this->entityManager->remove($correspondant);
            $this->entityManager->flush();
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors de la suppression du correspondant: ' . $e->getMessage()], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new JsonResponse(['message' => 'Correspondant supprimé avec succès.'], JsonResponse::HTTP_NO_CONTENT);
    }

    #[Route('/correspondant', name: 'api_correspondant_list', methods: ['GET'])]
    public function getCorrespondants(): JsonResponse
    {
        $correspondants = $this->entityManager->getRepository(Correspondant::class)->findAll();

        $correspondantData = [];
        foreach ($correspondants as $correspondant) {
            $correspondantData[] = [
                'id' => $correspondant->getId(),
                'nomCorrespondant' => $correspondant->getNomCorrespondant(),
                'adresseCorrespondant' => $correspondant->getAdresseCorrespondant(),
                'telephoneCorrespondant' => $correspondant->getTelephoneCorrespondant(),
            ];
        }

        return new JsonResponse($correspondantData, JsonResponse::HTTP_OK);
    }
}
