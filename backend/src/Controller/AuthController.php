<?php

namespace App\Controller;

use App\Entity\PasswordResetToken;
use App\Entity\User;
use App\Repository\PasswordResetTokenRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class AuthController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private ValidatorInterface $validator,
        private MailerInterface $mailer,
        private UserRepository $userRepository,
        private PasswordResetTokenRepository $tokenRepository,
    ) {}

    #[Route('/api/register', name: 'api_register', methods: ['POST'])]
    public function register(Request $request): Response
    {
        $data = json_decode($request->getContent(), true) ?? [];
        $email = (string) ($data['email'] ?? '');
        $password = (string) ($data['password'] ?? '');

        $constraint = new Assert\Sequentially([
            new Assert\NotBlank(),
            new Assert\Length(min: 8),
            new Assert\Regex(pattern: '/[A-Z]/', message: 'Doit contenir une majuscule'),
            new Assert\Regex(pattern: '/[0-9]/', message: 'Doit contenir un chiffre'),
            new Assert\Regex(pattern: '/[^A-Za-z0-9]/', message: 'Doit contenir un caractère spécial'),
        ]);

        $violations = $this->validator->validate($password, $constraint);
        if (count($violations) > 0) {
            return $this->json(['error' => (string) $violations], 400);
        }

        if ($this->userRepository->findOneBy(['email' => strtolower($email)])) {
            return $this->json(['error' => 'Email déjà utilisé'], 400);
        }

        $user = (new User())->setEmail($email);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $this->json(['status' => 'ok']);
    }

    #[Route('/api/me', name: 'api_me', methods: ['GET'])]
    public function me(): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(['user' => null]);
        }
        return $this->json(['user' => [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
        ]]);
    }

    #[Route('/api/password/request', name: 'api_password_request', methods: ['POST'])]
    public function requestReset(Request $request): Response
    {
        $data = json_decode($request->getContent(), true) ?? [];
        $email = (string) ($data['email'] ?? '');
        $user = $this->userRepository->findOneBy(['email' => strtolower($email)]);
        if (!$user) {
            return $this->json(['status' => 'ok']);
        }
        $tokenStr = Uuid::v4()->toRfc4122();
        $token = new PasswordResetToken($user, $tokenStr, (new \DateTimeImmutable('+1 hour')));
        $this->entityManager->persist($token);
        $this->entityManager->flush();

        $emailMsg = (new Email())
            ->from('no-reply@app.local')
            ->to($user->getEmail())
            ->subject('Réinitialisation du mot de passe')
            ->text('Token: ' . $tokenStr);

        $this->mailer->send($emailMsg);

        return $this->json(['status' => 'ok']);
    }

    #[Route('/api/password/reset', name: 'api_password_reset', methods: ['POST'])]
    public function reset(Request $request): Response
    {
        $data = json_decode($request->getContent(), true) ?? [];
        $tokenStr = (string) ($data['token'] ?? '');
        $newPassword = (string) ($data['password'] ?? '');

        $constraint = new Assert\Sequentially([
            new Assert\NotBlank(),
            new Assert\Length(min: 8),
            new Assert\Regex(pattern: '/[A-Z]/', message: 'Doit contenir une majuscule'),
            new Assert\Regex(pattern: '/[0-9]/', message: 'Doit contenir un chiffre'),
            new Assert\Regex(pattern: '/[^A-Za-z0-9]/', message: 'Doit contenir un caractère spécial'),
        ]);

        $violations = $this->validator->validate($newPassword, $constraint);
        if (count($violations) > 0) {
            return $this->json(['error' => (string) $violations], 400);
        }

        $token = $this->tokenRepository->findValid($tokenStr);
        if (!$token) {
            return $this->json(['error' => 'Token invalide'], 400);
        }

        $user = $token->getUser();
        $user->setPassword($this->passwordHasher->hashPassword($user, $newPassword));

        $this->entityManager->remove($token);
        $this->entityManager->flush();


        return $this->json([
            'status' => 'ok',
            'message' => 'Mot de passe mis à jour. Vous allez être redirigé vers la page de connexion.'
        ]);
    }
}
