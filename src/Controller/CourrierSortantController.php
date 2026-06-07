<?php

namespace App\Controller;

use App\Entity\CourrierSortant;
use App\Repository\CourrierSortantRepository;
use App\Repository\CorrespondantRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use App\Entity\Direction;
use App\Entity\User;
use App\Entity\Notification;

class CourrierSortantController extends AbstractController

{

    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    #[Route(path: '/courrier_sortant/{user_id}', methods: ['POST'])]
    public function create(
        int $user_id,
        Request $request,
        EntityManagerInterface $entityManager,
        CorrespondantRepository $correspondantRepository,
        UserRepository $userRepository
    ): JsonResponse {
        $referenceSortant = $request->request->get('referenceSortant');
        $objet = $request->request->get('objet');
        $statut = $request->request->get('statut');
        $dateSortant = $request->request->get('dateSortant'); // Format: 'Y-m-d'
        $destinataireNom = $request->request->get('destinataire'); // Nom du correspondant
        $pdfFile = $request->files->get('pdfFile'); // Récupération du fichier PDF

        $user = $userRepository->find($user_id);
        if (!$user) {
            return new JsonResponse(['message' => 'Utilisateur non trouvé'], 404);
        }

        $correspondant = $correspondantRepository->findOneBy(['nomCorrespondant' => $destinataireNom]);
        if (!$correspondant) {
            return new JsonResponse(['message' => 'Destinataire non trouvé'], 404);
        }

        $courrierSortant = new CourrierSortant();
        $courrierSortant->setReferenceSortant($referenceSortant);
        $courrierSortant->setDestinatire($correspondant);  // Correction du nom de la méthode
        $courrierSortant->setObjet($objet);
        $courrierSortant->setStatut($statut);

        $dateSortant = \DateTime::createFromFormat('Y-m-d', $dateSortant);
        if (!$dateSortant) {
            return new JsonResponse(['message' => 'Format de date invalide'], 400);
        }
        $courrierSortant->setDateSortant($dateSortant);
        $courrierSortant->setUser($user);

        $pdfFileName = md5(uniqid()) . '.' . $pdfFile->guessExtension();
        try {
            $pdfFile->move(
                $this->getParameter('pdf_directory'),
                $pdfFileName
            );
            $courrierSortant->setPdfFile($pdfFileName);
        } catch (FileException $e) {
            return new JsonResponse(['message' => 'Erreur lors du téléchargement du fichier'], 500);
        }

        $entityManager->persist($courrierSortant);
        $entityManager->flush();

        return new JsonResponse(['message' => 'Courrier sortant créé avec succès'], 201);
    }


    #[Route('/all_courrier_sortant', name: 'api_courrier_sortant_list', methods: ['GET'])]
    public function getCourriersSortants(): JsonResponse
    {
        $courriers = $this->entityManager->getRepository(CourrierSortant::class)->findAll();

        $courrierData = [];
        foreach ($courriers as $courrier) {
            $correspondant = $courrier->getDestinatire(); // Récupérer l'objet correspondant
            $courrierData[] = [
                'id' => $courrier->getId(),
                'reference' => $courrier->getReferenceSortant(),
                'objet' => $courrier->getObjet(),
                'statut' => $courrier->getStatut(),
                'dateSorti' => $courrier->getDateSortant()->format('n/j/Y'),
                'destinataire' => $correspondant ? [
                    'id' => $correspondant->getId(),  // Récupère l'ID du correspondant
                    'nom' => $correspondant->getNomCorrespondant()  // Suppose qu'il y a une méthode getNom() pour le nom du correspondant
                ] : null,  // Gérer les correspondants nulls
            ];
        }
        return new JsonResponse($courrierData, JsonResponse::HTTP_OK);
    }

    #[Route('/courriers-sortants/direction/{id<\d+>}', name: 'api_courriers_sortants_direction', methods: ['GET'])]
    public function courriersSortantsDirection(
        CourrierSortantRepository $courrierSortantRepository,
        Direction $direction
    ): JsonResponse {
        // Récupérer les courriers sortants de la direction passée en paramètre
        $courriers = $courrierSortantRepository->findByDirection($direction);

        // Formater les données des courriers sortants pour le JSON
        $data = array_map(function ($courrier) {
            return [
                'id' => $courrier->getId(),
                'referenceSortant' => $courrier->getReferenceSortant(),
                'destinataire' => $courrier->getDestinatire()->getNomCorrespondant(), // Assurez-vous que getNom() est une méthode de l'entité Correspondant
                'objet' => $courrier->getObjet(),
                'statut' => $courrier->getStatut(),
                'dateSortant' => $courrier->getDateSortant()->format('n/j/Y'),
                'user' => $courrier->getUser()->getPrenomUser(), // Utilisez les informations que vous voulez exposer
            ];
        }, $courriers);

        return $this->json($data);
    }

    #[Route('/courriers-sortants/user/{id<\d+>}', name: 'api_courriers_sortants_user', methods: ['GET'])]
    public function courriersSortantsUser(
        CourrierSortantRepository $courrierSortantRepository,
        User $user
    ): JsonResponse {
        // Récupérer les courriers sortants de la direction passée en paramètre
        $courriers = $courrierSortantRepository->findByUser($user);

        // Formater les données des courriers sortants pour le JSON
        $data = array_map(function ($courrier) {
            return [
                'id' => $courrier->getId(),
                'referenceSortant' => $courrier->getReferenceSortant(),
                'destinataire' => $courrier->getDestinatire()->getNomCorrespondant(), // Assurez-vous que getNom() est une méthode de l'entité Correspondant
                'objet' => $courrier->getObjet(),
                'statut' => $courrier->getStatut(),
                'dateSortant' => $courrier->getDateSortant()->format('n/j/Y'),
                'user' => $courrier->getUser()->getPrenomUser(), // Utilisez les informations que vous voulez exposer
            ];
        }, $courriers);

        return $this->json($data);
    }

    #[Route('/courrier/{id}/valider', name: 'valider_courrier', methods: ['PUT'])]
    public function validerCourrier($id, EntityManagerInterface $em,  EntityManagerInterface $entityManager,): JsonResponse
    {
        $courrier = $em->getRepository(CourrierSortant::class)->find($id);
        if (!$courrier) {
            return $this->json(['error' => 'Courrier introuvable'], JsonResponse::HTTP_NOT_FOUND);
        }
        $courrier->setStatut('valider');
        $em->flush();

        // Récupérer tous les utilisateurs (administrateurs)
        $admins = $entityManager->getRepository(User::class)->findAll();

        // Filtrer les administrateurs en PHP
        $adminsWithRole = array_filter($admins, function ($admin) {
            return in_array('Admin', $admin->getRoles());
        });

        // Vérifier s'il y a des administrateurs
        if (empty($adminsWithRole)) {
            return new JsonResponse(['message' => 'Aucun administrateur trouvé.'], JsonResponse::HTTP_NOT_FOUND);
        }

        // Créer et associer les notifications pour les administrateurs
        foreach ($adminsWithRole as $admin) {
            $notification = new Notification();
            $notification->setMessage('Courrier sortant ' . $courrier->getId() . 'a été valider :  ');
            $notification->setUser($admin); // Associer la notification à l'utilisateur admin
            $notification->setType('validation'); // Type de notification (ajustez selon votre logique)
            $notification->setIsRead(false); // Par défaut, la notification est marquée comme non lue
            $entityManager->persist($notification);
        }

        // Enregistrer les notifications et l'observation dans la base de données
        $entityManager->flush();

        return $this->json(['message' => 'Courrier archivé avec succès']);
    }

    #[Route('/courrierSortant/{id}', name: 'api_get_courrier_sortant', methods: ['GET'])]
    public function getCourrierSortant(
        int $id,
        CourrierSortantRepository $courrierRepository
    ): JsonResponse {
        $courrier = $courrierRepository->find($id);
        if (!$courrier) {
            return $this->json(['error' => 'Courrier not found'], 404);
        }
        $correspondant = $courrier->getUser();
        $destinataire = $courrier->getDestinatire();
        $courrierData = [
            'id' => $courrier->getId(),
            'referenceSortant' => $courrier->getReferenceSortant(),
            'statut' => $courrier->getStatut(),
            'objet' => $courrier->getObjet(),
            'dateSortant' => $courrier->getDateSortant()->format('d-m-Y'),
            'pdfFile' => $courrier->getPdfFile(), // Ajout du fichier PDF
            'correspondant' => $correspondant ? [
                'id' => $correspondant->getId(),  // Récupère l'ID du correspondant
                'prenom' => $correspondant->getPrenomUser()  // Suppose qu'il y a une méthode getNom() pour le nom du correspondant
            ] : null,
            'destinataire' => $destinataire ? [
                'id' => $destinataire->getId(),  // Récupère l'ID du correspondant
                'nom' => $destinataire->getNomCorrespondant()  // Suppose qu'il y a une méthode getNom() pour le nom du correspondant
            ] : null,
        ];

        return $this->json($courrierData);
    }
}