<?php

namespace App\Controller;

use App\Entity\Inscription;
use App\Entity\Notification;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\User\UserInterface;



class UserController extends AbstractController
{
    private $entityManager;
    private $urlGenerator;

    public function __construct(EntityManagerInterface $entityManager, UrlGeneratorInterface  $urlGenerator)
    {
        $this->entityManager = $entityManager;
        $this->urlGenerator = $urlGenerator;
    }

    #[Route('/signup', name: 'api_signup', methods: ['POST'])]
    public function inscription(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator,
    ): JsonResponse {
        $emailUser = $request->request->get('emailUser');
        $nomUser = $request->request->get('nomUser');
        $prenomUser = $request->request->get('prenomUser');
        $adresseUser = $request->request->get('adresseUser');
        $telephoneUser = $request->request->get('telephoneUser');
        $password = $request->request->get('password');
        $direction = $request->request->get('direction');
        $photoFile = $request->files->get('photoFile');

        // Vérification des données
        if (empty($emailUser) || empty($password) || empty($nomUser) || empty($prenomUser) || empty($adresseUser) || empty($telephoneUser) || empty($direction)) {
            return new JsonResponse(['error' => 'Données invalides'], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Vérification de l'email
        if (!filter_var($emailUser, FILTER_VALIDATE_EMAIL)) {
            return new JsonResponse(['error' => 'Email invalide'], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Vérification de l'unicité de l'email
        $existingUser = $entityManager->getRepository(User::class)->findOneBy(['emailUser' => $emailUser]);
        if ($existingUser) {
            return new JsonResponse(['error' => 'Cet email est déjà utilisé'], JsonResponse::HTTP_CONFLICT);
        }

        // Création de l'utilisateur
        $inscription = new Inscription();
        $inscription->setEmailUser($emailUser);
        $inscription->setNomUser($nomUser);
        $inscription->setPrenomUser($prenomUser);
        $inscription->setAdresseUser($adresseUser);
        $inscription->setTelephoneUser($telephoneUser);
        $inscription->setDirection($direction);
        $inscription->setPassword($password);

        // Validation
        $errors = $validator->validate($inscription);
        if (count($errors) > 0) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[$error->getPropertyPath()] = $error->getMessage();
            }
            return new JsonResponse(['errors' => $errorMessages], JsonResponse::HTTP_BAD_REQUEST);
        }

        // Hashage du mot de passe
        $hashedPassword = $passwordHasher->hashPassword($inscription, $password);
        $inscription->setPassword($hashedPassword);

        // Gestion de l'upload de la photo
        if ($photoFile) {
            $inscription->setPhotoFile($photoFile);
        }

        $entityManager->persist($inscription);
        $entityManager->flush();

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
            $notification->setMessage('Une nouvelle demande a été effectué ');
            $notification->setUser($admin); // Associer la notification à l'utilisateur admin
            $notification->setType('Demande'); // Type de notification (ajustez selon votre logique)
            $notification->setIsRead(false); // Par défaut, la notification est marquée comme non lue
            $entityManager->persist($notification);
        }

        // Enregistrer les notifications et l'observation dans la base de données
        $entityManager->flush();

        return new JsonResponse(['message' => 'Utilisateur ajouté'], JsonResponse::HTTP_CREATED);
    }


    #[Route('/requests', name: 'api_requests', methods: ['GET'])]
    public function getRequests(): JsonResponse
    {
        $requests = $this->entityManager->getRepository(Inscription::class)->findAll();
        $requestData = [];
        foreach ($requests as $request) {
            $photoUrl = $request->getPhotoName()
                ? $this->urlGenerator->generate('photos', ['filename' => $request->getPhotoName()], UrlGeneratorInterface::ABSOLUTE_URL)
                : null;

            $requestData[] = [
                'id' => $request->getId(),
                'emailUser' => $request->getUserIdentifier(),
                'nomUser' => $request->getNomUser(),
                'prenomUser' => $request->getPrenomUser(),
                'adresseUser' => $request->getAdresseUser(),
                'telephoneUser' => $request->getTelephoneUser(),
                'direction' => $request->getDirection(),
                'photoUrl' => $photoUrl,
                'roles' => $request->getRoles(),
            ];
        }
        return new JsonResponse($requestData, JsonResponse::HTTP_OK);
    }

    #[Route('/users', name: 'api_users', methods: ['GET'])]
    public function getUsers(): JsonResponse
    {
        $users = $this->entityManager->getRepository(User::class)->findAll();
        $userData = [];
        foreach ($users as $user) {
            $photoUrl = $user->getPhotoName()
                ? $this->urlGenerator->generate('photos', ['filename' => $user->getPhotoName()], UrlGeneratorInterface::ABSOLUTE_URL)
                : null;

            $userData[] = [
                'id' => $user->getId(),
                'emailUser' => $user->getEmailUser(),
                'nomUser' => $user->getNomUser(),
                'prenomUser' => $user->getPrenomUser(),
                'adresseUser' => $user->getAdresseUser(),
                'telephoneUser' => $user->getTelephoneUser(),
                'direction' => $user->getDirection() ? $user->getDirection()->getCodeDirection() : null, // Assurez-vous d'utiliser une propriété valide
                'photoUrl' => $photoUrl,
                'roles' => !empty($user->getRoles()) ? $user->getRoles()[0] : 'Aucun rôle',
            ];
        }
        return new JsonResponse($userData, JsonResponse::HTTP_OK);
    }

    #[Route('/users/{directionId<\d+>}', name: 'api_users_by_direction', methods: ['GET'])]
    public function getUsersByDirection(int $directionId): JsonResponse
    {
        // Récupérer les utilisateurs appartenant à la direction spécifiée
        $users = $this->entityManager->getRepository(User::class)->findBy(['direction' => $directionId]);

        if (empty($users)) {
            return new JsonResponse(['message' => 'Aucun utilisateur trouvé pour cette direction.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $userData = [];
        foreach ($users as $user) {
            $photoUrl = $user->getPhotoName()
                ? $this->urlGenerator->generate('photos', ['filename' => $user->getPhotoName()], UrlGeneratorInterface::ABSOLUTE_URL)
                : null;

            $userData[] = [
                'id' => $user->getId(),
                'emailUser' => $user->getEmailUser(),
                'nomUser' => $user->getNomUser(),
                'prenomUser' => $user->getPrenomUser(),
                'adresseUser' => $user->getAdresseUser(),
                'telephoneUser' => $user->getTelephoneUser(),
                'direction' => $user->getDirection() ? $user->getDirection()->getCodeDirection() : null,
                'photoUrl' => $photoUrl,
                'roles' => !empty($user->getRoles()) ? $user->getRoles()[0] : 'Aucun rôle',
            ];
        }

        return new JsonResponse($userData, JsonResponse::HTTP_OK);
    }

    #[Route('/uploads/photos/{filename}', name: 'photos', methods: ['GET'])]
    public function getUserPhoto(string $filename)
    {
        $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/photos/' . $filename;

        if (!file_exists($filePath)) {
            throw $this->createNotFoundException('Photo non trouvée.');
        }
        return $this->file($filePath);
    }

    #[Route('/api/profile', name: 'api_profile', methods: ['GET'])]
    public function profile(TokenStorageInterface $tokenStorage): JsonResponse
    {
        $token = $tokenStorage->getToken();
        if (!$token || !is_object($token->getUser())) {
            throw new AccessDeniedException('Vous n\'êtes pas autorisé à accéder à cette ressource.');
        }
        $user = $token->getUser();
        if (!($user instanceof User)) {
            return new JsonResponse([
                'error' => 'Invalid user type: ' . get_class($user),
            ], JsonResponse::HTTP_UNAUTHORIZED);
        }
        $photoUrl = $user->getPhotoName()
            ? $this->urlGenerator->generate('photos', ['filename' => $user->getPhotoName()], UrlGeneratorInterface::ABSOLUTE_URL)
            : null;
        return new JsonResponse([
            'id' => $user->getId(),
            'email' => $user->getUserIdentifier(),
            'nomUser' => $user->getNomUser(),
            'prenomUser' => $user->getPrenomUser(),
            'adresseUser' => $user->getAdresseUser(),
            'telephoneUser' => $user->getTelephoneUser(),
            'password' => $user->getPassword(),
            'direction' => $user->getDirection() ? $user->getDirection()->getCodeDirection() : null,
            'idDirection' => $user->getDirection() ? $user->getDirection()->getId() : null,
            'photoUrl' => $photoUrl,
        ]);
    }

    #[Route('/users/exclude/{id<\d+>}', name: 'users_exclude')]
    public function getUsersInSameDirectionExceptSelf(UserRepository $userRepository, int $id): JsonResponse
    {
        // Récupérer l'utilisateur à partir de son ID
        $user = $userRepository->find($id);

        if (!$user) {
            return $this->json([
                'error' => 'Utilisateur non trouvé',
            ], 404);
        }

        // Récupérer les utilisateurs dans la même direction, sauf l'utilisateur actuel
        $users = $userRepository->findUsersByDirectionExceptUser($user);

        // Préparer la réponse
        $data = [];
        foreach ($users as $user) {
            $data[] = [
                'id' => $user->getId(),
                'email' => $user->getEmailUser(),
                'nom' => $user->getNomUser(),
                'prenom' => $user->getPrenomUser(),
                'direction' => $user->getDirection()->getNomDirection(),  // Inclure le nom de la direction si besoin
            ];
        }

        return $this->json($data);
    }
}
