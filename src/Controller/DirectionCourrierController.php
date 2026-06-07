<?php

namespace App\Controller;

use App\Entity\DirectionCourrier;
use App\Repository\CourrierRepository;
use App\Entity\Direction;
use App\Entity\Notification;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class DirectionCourrierController extends AbstractController
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    #[Route('/direction_courrier/{id<\d+>}', name: 'api_direction_courrier_add', methods: ['POST'])]
    public function addDirectionCourrier(
        Request $request,
        EntityManagerInterface $entityManager,
        CourrierRepository $courrierRepository,
        int $id
    ): JsonResponse {
        // Récupération du courrier par ID
        $courrier = $courrierRepository->find($id);
        if (!$courrier) {
            return new JsonResponse(['error' => 'Courrier non trouvé'], JsonResponse::HTTP_NOT_FOUND);
        }

        // Récupération des données JSON de la requête
        $data = json_decode($request->getContent(), true);

        // Validation des données
        if (!isset($data['instructions'], $data['actions'], $data['dateConcerner'], $data['direction'])) {
            return new JsonResponse(['error' => 'Données manquantes'], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Récupération de l'entité Direction
        $direction = $this->entityManager->getRepository(Direction::class)->find($data['direction']);
        if (!$direction) {
            return new JsonResponse(['error' => 'Direction non trouvée'], JsonResponse::HTTP_NOT_FOUND);
        }

        // Vérification si la direction est déjà associée à ce courrier
        $existingDirectionCourrier = $this->entityManager->getRepository(DirectionCourrier::class)->findOneBy([
            'direction' => $direction,
            'courrier' => $courrier,
        ]);

        if ($existingDirectionCourrier) {
            return new JsonResponse(['error' => 'Cette direction est déjà associée à ce courrier.'], JsonResponse::HTTP_CONFLICT);
        }

        // Vérification de la validité de la date
        $dateConcerner = \DateTime::createFromFormat('Y-m-d', $data['dateConcerner']);
        if (!$dateConcerner || $dateConcerner->format('Y-m-d') !== $data['dateConcerner']) {
            return new JsonResponse(['error' => 'Format de date invalide'], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Création d'une nouvelle instance de DirectionCourrier
        $directionCourrier = new DirectionCourrier();
        $directionCourrier->setInstructions($data['instructions']);
        $directionCourrier->setActions($data['actions']);
        $directionCourrier->setDateConcerner($dateConcerner);

        // Associer les entités
        $directionCourrier->setDirection($direction);
        $directionCourrier->setCourrier($courrier);

        // Enregistrement dans la base de données
        $this->entityManager->persist($directionCourrier);
        $this->entityManager->flush();


        // Récupérer tous les utilisateurs (administrateurs)
        $directeurs = $entityManager->getRepository(User::class)->findAll();

        // Filtrer les administrateurs en PHP
        $directeursRole = array_filter($directeurs, function ($directeurs) {
            return in_array('Directeur', $directeurs->getRoles());
        });

        if (empty($directeursRole)) {
            return new JsonResponse(['message' => 'Aucun directeur trouvé.'], JsonResponse::HTTP_NOT_FOUND);
        }
        foreach ($directeursRole as $directeur) {
            $notification = new Notification();
            $notification->setMessage('Une nouvelle courrier vous a été concernée: ' . $courrier->getId());
            $notification->setUser($directeur); // Associer la notification à l'utilisateur admin
            $notification->setType('Concerner'); // Type de notification (ajustez selon votre logique)
            $notification->setIsRead(false); // Par défaut, la notification est marquée comme non lue
            $this->entityManager->persist($notification);
        }
        $this->entityManager->flush(); // Enregistrer toutes les notifications


        return new JsonResponse(['message' => 'DirectionCourrier ajoutée avec succès'], JsonResponse::HTTP_CREATED);
    }
}
