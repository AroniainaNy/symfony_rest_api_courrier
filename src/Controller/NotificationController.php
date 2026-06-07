<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Repository\NotificationRepository;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class NotificationController extends AbstractController
{
    private $entityManager;
    private $notificationRepository;

    public function __construct(EntityManagerInterface $entityManager, NotificationRepository $notificationRepository)
    {
        $this->entityManager = $entityManager;
        $this->notificationRepository = $notificationRepository;
    }

    // Ajouter une notification
    #[Route('/notifications', name: 'api_notification_add', methods: ['POST'])]
    public function addNotification(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['message'], $data['user'])) {
            return new JsonResponse(['error' => 'Données manquantes'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $user = $this->entityManager->getRepository(User::class)->find($data['user']);
        if (!$user) {
            return new JsonResponse(['error' => 'Utilisateur non trouvé'], JsonResponse::HTTP_NOT_FOUND);
        }

        $notification = new Notification();
        $notification->setMessage($data['message']);
        $notification->setUser($user);
        $notification->setIsRead(false); // Assurez-vous que isRead est défini

        $this->entityManager->persist($notification);
        $this->entityManager->flush();

        return new JsonResponse(
            ['message' => 'Notification créée avec succès', 'id' => $notification->getId()],
            JsonResponse::HTTP_CREATED
        );
    }

    // Récupérer les notifications pour un utilisateur
    #[Route('/notifications/{userId<\d+>}', name: 'api_notifications_get', methods: ['GET'])]
    public function getNotifications(int $userId): JsonResponse
    {
        $notifications = $this->notificationRepository->findBy(['user' => $userId]);

        $data = array_map(function ($notification) {
            return [
                'id' => $notification->getId(),
                'message' => $notification->getMessage(),
                'type' => $notification->getType(),
                'isRead' => $notification->isIsRead(),
                'createdAt' => [
                    'date' => $notification->getCreatedAt()->format('d-m-Y'),
                    'time' => $notification->getCreatedAt()->format('H : i'),
                ],
            ];
        }, $notifications);
        return new JsonResponse($data);
    }

    // Marquer une notification comme lue
    #[Route('/notifications/read/{id<\d+>}', name: 'api_notifications_read', methods: ['PUT'])]
    public function markAsRead(int $id): JsonResponse
    {
        $notification = $this->notificationRepository->find($id);
        if (!$notification) {
            return new JsonResponse(['error' => 'Notification non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        $notification->setIsRead(true);
        $this->entityManager->flush();

        return new JsonResponse(['message' => 'Notification marquée comme lue']);
    }
    #[Route('/notifications/unread/{userId<\d+>}', name: 'unread_notifications', methods: ['GET'])]
    public function getUnreadNotifications($userId, NotificationRepository $notificationRepository): JsonResponse
    {
        $unreadCount = $notificationRepository->countUnreadNotificationsByUser($userId);

        return new JsonResponse(['unreadCount' => $unreadCount]);
    }


    #[Route('/notifications/{id<\d+>}', name: 'delete_notifications', methods: ['DELETE'])]
    public function deleteNotification($id)
    {
        $notification = $this->entityManager->getRepository(Notification::class)->find($id);

        if (!$notification) {
            return new JsonResponse(['message' => 'Notification not found'], JsonResponse::HTTP_NOT_FOUND);
        }

        $this->entityManager->remove($notification);
        $this->entityManager->flush();

        return new JsonResponse(['message' => 'Notification deleted']);
    }
}
