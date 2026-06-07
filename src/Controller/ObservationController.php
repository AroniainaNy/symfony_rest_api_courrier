<?php

namespace App\Controller;

use App\Entity\Observation;
use App\Entity\User;
use App\Entity\Notification;
use App\Entity\Courrier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use App\Repository\ObservationRepository;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ObservationController extends AbstractController
{
    #[Route('/courriers/{id}/observations', name: 'get_observations_by_courrier', methods: ['GET'])]
    public function getObservationsByCourrier(
        int $id,
        EntityManagerInterface $entityManager,
        ObservationRepository $observationRepository
    ): JsonResponse {
        // Récupérer le courrier par son ID
        $courrier = $entityManager->getRepository(Courrier::class)->find($id);

        if (!$courrier) {
            return new JsonResponse(['message' => 'Courrier non trouvé.'], Response::HTTP_NOT_FOUND);
        }

        // Récupérer les observations associées au courrier
        $observations = $observationRepository->findBy(['courrier' => $courrier]);

        // Retourner les observations en format JSON
        $observationsArray = [];
        foreach ($observations as $observation) {
            $observationsArray[] = [
                'id' => $observation->getId(),
                'observation' => $observation->getObservation(),
                'dateObservation' => [
                    'date' => $observation->getDateObservation()->format('d-m-Y'),
                    'time' => $observation->getDateObservation()->format('H:i:s'),
                ],
                'user' => [
                    'id' => $observation->getUser()->getId(),
                    'nomUser' => $observation->getUser()->getNomUser(),
                ],
            ];
        }

        return new JsonResponse($observationsArray, Response::HTTP_OK);
    }

    #[Route('/observations/{courrier_id}', name: 'add_observation', methods: ['POST'])]
    public function addObservation(
        Request $request,
        EntityManagerInterface $entityManager,
        int $courrier_id
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        // Vérification des données reçues
        if (!isset($data['observation']) || empty($data['observation'])) {
            return new JsonResponse(['message' => 'Observation manquante.'], Response::HTTP_BAD_REQUEST);
        }

        // Récupérer l'email de l'utilisateur à partir des données reçues
        $email = $data['email'] ?? null;
        if (!$email) {
            return new JsonResponse(['message' => 'Email de l\'utilisateur manquant.'], Response::HTTP_BAD_REQUEST);
        }

        // Récupérer l'utilisateur par son email
        $user = $entityManager->getRepository(User::class)->findOneBy(['emailUser' => $email]);
        if (!$user) {
            return new JsonResponse(['message' => 'Utilisateur non trouvé.'], Response::HTTP_NOT_FOUND);
        }

        // Récupérer le courrier
        $courrier = $entityManager->getRepository(Courrier::class)->find($courrier_id);
        if (!$courrier) {
            return new JsonResponse(['message' => 'Courrier non trouvé.'], Response::HTTP_NOT_FOUND);
        }

        // Créer une nouvelle observation
        $observation = new Observation();
        $observation->setObservation($data['observation']);
        $observation->setDateObservation(new \DateTime()); // Utiliser la date actuelle
        $observation->setUser($user); // Associer l'utilisateur
        $observation->setCourrier($courrier); // Associer le courrier

        // Enregistrer l'observation dans la base de données
        $entityManager->persist($observation);

        // Récupérer tous les utilisateurs (administrateurs)
        $admins = $entityManager->getRepository(User::class)->findAll();

        // Filtrer les administrateurs en PHP
        $adminsWithRole = array_filter($admins, function ($admin) {
            return in_array('Admin', $admin->getRoles());
        });

        // Vérifier s'il y a des administrateurs
        if (empty($adminsWithRole)) {
            return new JsonResponse(['message' => 'Aucun administrateur trouvé.'], Response::HTTP_NOT_FOUND);
        }

        // Créer et associer les notifications pour les administrateurs
        foreach ($adminsWithRole as $admin) {
            $notification = new Notification();
            $notification->setMessage('Une nouvelle observation a été ajoutée pour le courrier: ' . $courrier->getId());
            $notification->setUser($admin); // Associer la notification à l'utilisateur admin
            $notification->setType('observation'); // Type de notification (ajustez selon votre logique)
            $notification->setIsRead(false); // Par défaut, la notification est marquée comme non lue
            $entityManager->persist($notification);
        }

        // Enregistrer les notifications et l'observation dans la base de données
        $entityManager->flush();

        // Réponse après succès
        return new JsonResponse(['message' => 'Observation ajoutée et notification envoyée aux administrateurs.'], Response::HTTP_CREATED);
    }

    #[Route('/observation/{id<\d+>}', name: 'api_observation_update', methods: ['PUT'])]
    public function updateDirection(
        Request $request,
        ObservationRepository $observationRepository,
        EntityManagerInterface $entityManager,
        int $id
    ): JsonResponse {
        $observation = $observationRepository->find($id);
        if (!$observation) {
            return new JsonResponse(['error' => 'Observation non trouvé.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if ($data === null) {
            return new JsonResponse(['error' => 'Données JSON invalides.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        if (isset($data['observation']) && is_string($data['observation'])) {
            $observation->setObservation($data['observation']);
        }

        try {
            $entityManager->flush();
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors de la mise à jour du observation.'], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new JsonResponse(['message' => 'Observation mis à jour avec succès.'], JsonResponse::HTTP_OK);
    }

    #[Route('/observation/{id<\d+>}', name: 'api_observation_delete', methods: ['DELETE'])]
    public function deleteDirection(
        ObservationRepository $observationRepository,
        EntityManagerInterface $entityManager,
        int $id
    ): JsonResponse {
        $observation = $observationRepository->find($id);
        if (!$observation) {
            return new JsonResponse(['error' => 'Observation non trouvée.'], JsonResponse::HTTP_NOT_FOUND);
        }

        try {
            $entityManager->remove($observation);
            $entityManager->flush();
        } catch (\Exception $e) {
            return new JsonResponse(['error' => "Erreur lors de la suppression de l'observation:" . $e->getMessage()], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new JsonResponse(['message' => 'Observation supprimée avec succès.'], JsonResponse::HTTP_OK);
    }
}
