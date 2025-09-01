<?php

namespace App\Repository;

use App\Entity\ContactMessage;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ContactMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactMessage::class);
    }

    public function countLastHour(User $user): int
    {
        $oneHourAgo = (new \DateTimeImmutable())->modify('-1 hour');
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->andWhere('m.user = :user')
            ->andWhere('m.createdAt > :since')
            ->setParameter('user', $user)
            ->setParameter('since', $oneHourAgo)
            ->getQuery()
            ->getSingleScalarResult();
    }
}