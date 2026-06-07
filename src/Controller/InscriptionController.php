<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\InscriptionRepository;
use App\Repository\DirectionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class InscriptionController extends AbstractController
{
    #[Route('/inscription/{userId<\d+>}', name: 'api_inscription', methods: ['POST'])]
    public function validation(
        int $userId,
        Request $request,
        InscriptionRepository $userRepository,
        DirectionRepository $directionRepository,
        EntityManagerInterface $entityManager,
        MailerInterface $mailer
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['role'])) {
            return new JsonResponse(['error' => 'Données manquantes.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $role = $data['role'];
        $inscription = $userRepository->find($userId);
        if (!$inscription) {
            return new JsonResponse(['error' => 'Utilisateur non trouvé.'], JsonResponse::HTTP_NOT_FOUND);
        }

        // Supposons que $inscription->getDirection() retourne un nom de direction sous forme de chaîne
        $directionCode = $inscription->getDirection();
        $direction = $directionRepository->findOneBy(['codeDirection' => $directionCode]);

        if (!$direction) {
            return new JsonResponse(['error' => 'Direction non trouvée.'], JsonResponse::HTTP_NOT_FOUND);
        }

        // Création du nouvel utilisateur avec les données issues de `Inscription`
        $user = new User();
        $user->setEmailUser($inscription->getEmailUser());
        $user->setNomUser($inscription->getNomUser());
        $user->setPassword($inscription->getPassword());
        $user->setPrenomUser($inscription->getPrenomUser());
        $user->setTelephoneUser($inscription->getTelephoneUser());
        $user->setAdresseUser($inscription->getAdresseUser());
        $user->setDirection($direction);
        $user->setRoles([$role]);

        if ($inscription->getPhotoName()) {
            $user->setPhotoFile($inscription->getPhotoFile()); // Transfère le fichier à l'utilisateur
            $user->setPhotoName($inscription->getPhotoName()); // Transfère le fichier à l'utilisateur
        }



        try {
            // Envoi de l'email de confirmation
            $email = (new Email())
                ->from('nyaroniaina.pro@gmail.com')
                ->to($user->getEmailUser())
                ->subject("Demande Inscription")
                ->text("Bonjour {$user->getNomUser()},\n\nVotre demande de création de compte a été acceptée.
                 Vous pouvez maintenant vous connecter à notre plateforme.\n\nMerci.");
            $mailer->send($email);
            $entityManager->persist($user);
            $entityManager->remove($inscription);
            $entityManager->flush();
        } catch (\Exception $e) {
            error_log('Erreur lors de l\'enregistrement: ' . $e->getMessage()); // Ajout de log
            return new JsonResponse(['error' => 'Erreur lors de l\'enregistrement.'], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new JsonResponse(['message' => 'Utilisateur ajouté avec succès à la table user.'], JsonResponse::HTTP_OK);
    }



    #[Route('/refuser/{userId<\d+>}', name: 'api_refuser', methods: ['POST'])]
    public function refuser(
        string $userId,
        Request $request,
        InscriptionRepository $userRepository,
        EntityManagerInterface $entityManager,
        MailerInterface $mailer
    ): JsonResponse {
        $inscription = $userRepository->find($userId);
        if (!$inscription) {
            return new JsonResponse(['error' => 'Utilisateur non trouvé.'], JsonResponse::HTTP_NOT_FOUND);
        }

        $entityManager->remove($inscription);
        $entityManager->flush();

        // Envoi de l'email
        $email = (new Email())
            ->from('nyaroniaina.projl@gmail.com')
            ->to($inscription->getEmailUser())
            ->subject("Demande Inscription")
            ->text("Bonjour {$inscription->getNomUser()},\n\nVotre demande de création de compte a été refusée.");

        $mailer->send($email);
        return new JsonResponse(['message' => 'Utilisateur refusé.'], JsonResponse::HTTP_OK);
    }
}