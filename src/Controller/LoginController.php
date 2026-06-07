<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class LoginController extends AbstractController
{

    #[Route('/api/login_check', name: 'api_login', methods: ['POST'])]
    public function seConnecter(

        JWTTokenManagerInterface $jwtManager
    ): JsonResponse {
        $user = $this->getUser();
        if (!$user instanceof UserInterface) {
            throw new AuthenticationException("Invalid credentials");
        }
        // Créer un token JWT pour l'utilisateur authentifié
        $token = $jwtManager->create($user);
        // Récupérer les rôles de l'utilisateur
        $roles = $user->getRoles();
        return new JsonResponse([
            'token' => $token,
            'roles' => $roles
        ]);
    }
}
