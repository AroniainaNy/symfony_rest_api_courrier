<?php

namespace App\Controller;

use App\Entity\Transfert;
use App\Entity\Courrier;
use App\Repository\CourrierRepository;
use App\Repository\TransfertRepository;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Entity\Notification;

class TransfertController extends AbstractController
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    #[Route('/transfert/{id<\d+>}', name: 'api_transfert_add', methods: ['POST'])]
    public function addTransfert(Request $request, CourrierRepository $courrierRepository, int $id): JsonResponse
    {
        $courrier = $courrierRepository->find($id);
        if (!$courrier) {
            return new JsonResponse(['error' => 'Courrier non trouvé'], JsonResponse::HTTP_NOT_FOUND);
        }
        $data = json_decode($request->getContent(), true);

        if (!isset($data['instruction'], $data['finaliter'], $data['dateTransfert'], $data['user'])) {
            return new JsonResponse(['error' => 'Données manquantes'], JsonResponse::HTTP_BAD_REQUEST);
        }
        $dateTransfert = \DateTime::createFromFormat('Y-m-d', $data['dateTransfert']);
        if (!$dateTransfert || $dateTransfert->format('Y-m-d') !== $data['dateTransfert']) {
            return new JsonResponse(['error' => 'Format de date invalide'], JsonResponse::HTTP_BAD_REQUEST);
        }
        $user = $this->entityManager->getRepository(User::class)->find($data['user']);
        if (!$user) {
            return new JsonResponse(['error' => 'Utilisateur non trouvé'], JsonResponse::HTTP_NOT_FOUND);
        }

        $envoyeur = $this->entityManager->getRepository(User::class)->find($data['envoyeur']);
        if (!$envoyeur) {
            return new JsonResponse(['error' => 'Envoyeur non trouvé'], JsonResponse::HTTP_NOT_FOUND);
        }
        $existingTransfert = $this->entityManager->getRepository(Transfert::class)->findOneBy([
            'user' => $user,
            'courrier' => $courrier,
        ]);

        if ($existingTransfert) {
            return new JsonResponse(['error' => 'Cet utilisateur a déjà reçu ce courrier.'], JsonResponse::HTTP_CONFLICT);
        }
        $existingDirectionCourrier = $this->entityManager->getRepository(Transfert::class)->findOneBy([
            'user' => $user,
            'envoyeur' => $envoyeur,
            'courrier' => $courrier,
        ]);
        if ($existingDirectionCourrier) {
            return new JsonResponse(['error' => 'Cet utilisateur est déjà associé à ce courrier.'], JsonResponse::HTTP_CONFLICT);
        }
        $transfert = new Transfert();
        $transfert->setInstruction($data['instruction']);
        $transfert->setFinaliter($data['finaliter']);
        $transfert->setDateTransfert($dateTransfert);

        $transfert->setUser($user);
        $transfert->setEnvoyeur($envoyeur);
        $transfert->setCourrier($courrier);
        try {
            $this->entityManager->persist($transfert);
            $this->entityManager->flush();
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors de l\'enregistrement du transfert'], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }

        $notification = new Notification();
        $notification->setMessage("Vous avez reçu un transfert de courrier : " . $courrier->getId());
        $notification->setUser($user);
        $notification->setType('Transfert');
        $notification->setCreatedAt(new \DateTime());
        try {
            $this->entityManager->persist($notification);
            $this->entityManager->flush();
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors de l\'enregistrement de la notification'], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }
        return new JsonResponse(['message' => 'Transféré avec succès', 'transfert' => $transfert], JsonResponse::HTTP_CREATED);
    }

    #[Route('/courriers/{id}/transferts', name: 'get_transferts_by_courrier', methods: ['GET'])]
    public function getTransfertsByCourrier(
        int $id,
        EntityManagerInterface $entityManager,
        TransfertRepository $transfertRepository
    ): JsonResponse {
        // Récupérer le courrier par son ID
        $courrier = $entityManager->getRepository(Courrier::class)->find($id);
        if (!$courrier) {
            return new JsonResponse(['message' => 'transfert non trouvé.'], JsonResponse::HTTP_NOT_FOUND);
        }
        // Récupérer les transferts associées au courrier
        $transferts = $transfertRepository->findBy(['courrier' => $courrier]);
        // Retourner les transferts en format JSON
        $transfertsArray = [];
        foreach ($transferts as $transfert) {
            $transfertsArray[] = [
                'id' => $transfert->getId(),
                'instruction' => $transfert->getInstruction(),
                'finaliter' => $transfert->getFinaliter(),
                'dateTransfert' => [
                    'date' => $transfert->getDateTransfert()->format('d-m-Y'),
                    'time' => $transfert->getDateTransfert()->format('H : i'),
                ],
                'user' => [
                    'id' => $transfert->getUser()->getId(),
                    'prenomUser' => $transfert->getUser()->getPrenomUser(),
                ],
                'envoyeur' => [
                    'id' => $transfert->getEnvoyeur()->getId(),
                    'prenomUser' => $transfert->getEnvoyeur()->getPrenomUser(),
                ],
            ];
        }
        return new JsonResponse($transfertsArray, JsonResponse::HTTP_OK);
    }

    #[Route('/courriers/{id}/users', name: 'get_transferts_by_users', methods: ['GET'])]
    public function getTransfertsByUser(
        int $id,
        EntityManagerInterface $entityManager,
        TransfertRepository $transfertRepository
    ): JsonResponse {
        // Récupérer le courrier par son ID
        $user = $entityManager->getRepository(User::class)->find($id);
        if (!$user) {
            return new JsonResponse(['message' => 'transfert non trouvé.'], JsonResponse::HTTP_NOT_FOUND);
        }
        // Récupérer les transferts associées au courrier
        $transferts = $transfertRepository->findBy(['user' => $user]);
        // Retourner les transferts en format JSON
        $transfertsArray = [];
        foreach ($transferts as $transfert) {
            $transfertsArray[] = [
                'id' => $transfert->getId(),
                'instruction' => $transfert->getInstruction(),
                'finaliter' => $transfert->getFinaliter(),
                'dateTransfert' => [
                    'date' => $transfert->getDateTransfert()->format('n/j/Y'),
                    'time' => $transfert->getDateTransfert()->format('H : i'),
                ],
                'courrier' => [
                    'id' => $transfert->getCourrier()->getId(),
                ],
                'user' => [
                    'id' => $transfert->getUser()->getId(),
                    'prenomUser' => $transfert->getUser()->getPrenomUser(),
                ],
                'envoyeur' => [
                    'id' => $transfert->getEnvoyeur()->getId(),
                    'prenomUser' => $transfert->getEnvoyeur()->getPrenomUser(),
                ],
            ];
        }
        return new JsonResponse($transfertsArray, JsonResponse::HTTP_OK);
    }

    #[Route('/transferts/{directionId}', name: 'get_transferts_by_courrier_direction', methods: ['GET'])]
    public function getLastThreeTransferts(int $directionId, TransfertRepository $transfertRepository): JsonResponse
    {
        $transferts = $transfertRepository->findLastThreeTransfertsByDirection($directionId);
        if (empty($transferts)) {
            return new JsonResponse([], JsonResponse::HTTP_NOT_FOUND); // Not Found
        }
        $transfertsArray = [];
        foreach ($transferts as $transfert) {
            $transfertsArray[] = [
                'id' => $transfert->getId(),
                'instruction' => $transfert->getInstruction(),
                'finaliter' => $transfert->getFinaliter(),
                'dateTransfert' => [
                    'date' => $transfert->getDateTransfert()->format('d-m-Y'),
                    'time' => $transfert->getDateTransfert()->format('H:i:s'),
                ],
                'user' => [
                    'id' => $transfert->getUser()->getId(),
                    'prenomUser' => $transfert->getUser()->getPrenomUser(),
                ],
                'envoyeur' => [
                    'id' => $transfert->getEnvoyeur()->getId(),
                    'prenomUser' => $transfert->getEnvoyeur()->getPrenomUser(),
                ],
            ];
        }
        return new JsonResponse($transfertsArray, JsonResponse::HTTP_OK);
    }

    #[Route('/transfert/total/{userId}', name: 'transfert_total_userId', methods: ['GET'])]
    public function getTotalTransferts(
        int $userId,
        TransfertRepository $transfertRepository
    ): JsonResponse {
        // Nombre total de transferts envoyés par l'utilisateur
        $sentTotal = $transfertRepository->countSentByUser($userId);

        // Nombre total de transferts reçus par l'utilisateur
        $receivedTotal = $transfertRepository->countReceivedByUser($userId);

        // Retourner les résultats sous forme de JSON
        return new JsonResponse([
            'userId' => $userId,
            'sentTotal' => $sentTotal,
            'receivedTotal' => $receivedTotal,
            'total' => $sentTotal + $receivedTotal,
        ]);
    }

    #[Route('/transfert/{userId}/stats', name: 'transfert_stats')]
    public function stats($userId, TransfertRepository $transfertRepository): JsonResponse
    {
        $data = $transfertRepository->getTransfersByDayOfWeek($userId);
        return new JsonResponse($data);
    }
    #[Route('/transfert/{userId}/stats/envoyer', name: 'transfert_stats_envoyer')]
    public function statsEnvoyer($userId, TransfertRepository $transfertRepository): JsonResponse
    {
        $data = $transfertRepository->getTransfersByDayOfWeekEnvoyer($userId);
        return new JsonResponse($data);
    }
}
