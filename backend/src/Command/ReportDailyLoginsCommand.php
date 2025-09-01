<?php

namespace App\Command;

use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:report-daily-logins',
    description: 'Compte les utilisateurs connectés aujourd\'hui',
)]
class ReportDailyLoginsCommand extends Command
{
    public function __construct(private UserRepository $userRepository)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $today = new \DateTimeImmutable('today');
        $tomorrow = $today->modify('+1 day');


        $count = $this->userRepository->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.lastLoginAt >= :today')
            ->andWhere('u.lastLoginAt < :tomorrow')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()
            ->getSingleScalarResult();

        $io->success("Nombre de clients connectés aujourd'hui : $count");

        return Command::SUCCESS;
    }
}
