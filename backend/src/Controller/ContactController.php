<?php

namespace App\Controller;

use App\Entity\ContactMessage;
use App\Entity\User;
use App\Repository\ContactMessageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Annotation\Route;

class ContactController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ContactMessageRepository $messageRepository,
        private RateLimiterFactory $contact_per_userLimiter,
        private MailerInterface $mailer,
    ) {}

    #[Route('/api/contact', name: 'api_contact', methods: ['POST'])]
    public function send(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $limiter = $this->contact_per_userLimiter->create($user->getId());
        $limit = $limiter->consume(1);
        if (!$limit->isAccepted()) {
            $retryAfter = $limit->getRetryAfter()?->getTimestamp();
            return $this->json(['error' => 'Limite 1 message/heure', 'retryAfter' => $retryAfter], 429);
        }

        $subject = (string) $request->request->get('subject', '');
        $message = (string) $request->request->get('message', '');
        /** @var UploadedFile|null $file */
        $file = $request->files->get('attachment');

        $attachmentPath = null;
        if ($file) {
            if ($file->getSize() > 2 * 1024 * 1024) {
                return $this->json(['error' => 'La pièce jointe dépasse 2Mo'], 400);
            }
            $uploadDir = __DIR__ . '/../../var/uploads';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $safeName = uniqid('att_') . '.' . $file->guessExtension();
            $file->move($uploadDir, $safeName);
            $attachmentPath = $uploadDir . '/' . $safeName;
        }

        $entity = new ContactMessage($user, $subject, $message, $attachmentPath);
        $this->entityManager->persist($entity);
        $this->entityManager->flush();

        $email = (new Email())
            ->from($user->getEmail())
            ->to('support@example.com')
            ->subject('[Contact] ' . $subject)
            ->text(
                "Nouveau message depuis le formulaire de contact\n\n" .
                    "De : " . $user->getEmail() . "\n" .
                    "Sujet : " . $subject . "\n" .
                    "Message : " . $message
            )
            ->html(
                "<p>Nouveau message depuis le formulaire de contact</p>" .
                    "<p><b>De :</b> {$user->getEmail()}</p>" .
                    "<p><b>Sujet :</b> {$subject}</p>" .
                    "<p><b>Message :</b><br>{$message}</p>"
            );
        if ($attachmentPath) {
            $email->attachFromPath($attachmentPath);
        }
        $this->mailer->send($email);

        return $this->json(['status' => 'ok']);
    }
}
