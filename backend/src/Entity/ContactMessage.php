<?php

namespace App\Entity;

use App\Repository\ContactMessageRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ContactMessageRepository::class)]
class ContactMessage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(type: 'string', length: 255)]
    #[Assert\NotBlank]
    private string $subject;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    private string $message;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $attachmentPath = null;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $createdAt;

    public function __construct(User $user, string $subject, string $message, ?string $attachmentPath)
    {
        $this->user = $user;
        $this->subject = $subject;
        $this->message = $message;
        $this->attachmentPath = $attachmentPath;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): User { return $this->user; }
    public function getSubject(): string { return $this->subject; }
    public function getMessage(): string { return $this->message; }
    public function getAttachmentPath(): ?string { return $this->attachmentPath; }
    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }
}