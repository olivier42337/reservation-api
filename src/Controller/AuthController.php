<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api', name: 'api_')]
final class AuthController extends AbstractController
{
    #[Route('/register', name: 'register', methods: ['POST'])]
    public function register(
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $em
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (
            empty($data['email']) ||
            empty($data['password']) ||
            empty($data['firstName']) ||
            empty($data['lastName'])
        ) {
            return $this->json(
                ['error' => 'Les champs email, password, firstName et lastName sont obligatoires.'],
                JsonResponse::HTTP_BAD_REQUEST
            );
        }

        $existingUser = $userRepository->findOneBy(['email' => $data['email']]);
        if ($existingUser) {
            return $this->json(
                ['error' => 'Cet email est déjà utilisé.'],
                JsonResponse::HTTP_CONFLICT
            );
        }

        $user = new User();
        $user->setEmail($data['email']);
        $user->setFirstName($data['firstName']);
        $user->setLastName($data['lastName']);
        $user->setRoles(['ROLE_USER']);
        $user->setCreatedAt(new \DateTimeImmutable());

        $hashedPassword = $passwordHasher->hashPassword($user, $data['password']);
        $user->setPassword($hashedPassword);

        $em->persist($user);
        $em->flush();

        return $this->json(
            [
                'message' => 'Compte créé avec succès.',
                'user' => [
                    'id' => $user->getId(),
                    'email' => $user->getEmail(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName(),
                ]
            ],
            JsonResponse::HTTP_CREATED
        );
    }

    #[Route('/login', name: 'login', methods: ['POST'])]
    public function login(
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
        JWTTokenManagerInterface $jwtManager
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        // 1. Vérifier que les champs sont présents
        if (empty($data['email']) || empty($data['password'])) {
            return $this->json(
                ['error' => 'Email et password sont obligatoires.'],
                JsonResponse::HTTP_BAD_REQUEST
            );
        }

        // 2. Chercher l'utilisateur par email
        $user = $userRepository->findOneBy(['email' => $data['email']]);
        if (!$user) {
            return $this->json(
                ['error' => 'Identifiants invalides.'],
                JsonResponse::HTTP_UNAUTHORIZED
            );
        }

        // 3. Vérifier le mot de passe
        if (!$passwordHasher->isPasswordValid($user, $data['password'])) {
            return $this->json(
                ['error' => 'Identifiants invalides.'],
                JsonResponse::HTTP_UNAUTHORIZED
            );
        }

        // 4. Générer le token JWT
        $token = $jwtManager->create($user);

        // 5. Renvoyer le token
        return $this->json([
            'token' => $token,
            'user' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'roles' => $user->getRoles(),
            ]
        ]);
    }
}