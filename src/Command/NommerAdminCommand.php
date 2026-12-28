<?php

namespace App\Command;

use App\Repository\UserRepository;
use App\Service\Demo;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Donne l'administration à un membre déjà inscrit sur le site :
 * php bin/console app:nommer-admin adresse@du-membre.fr
 */
class NommerAdminCommand extends Command
{
    protected static $defaultName = 'app:nommer-admin';
    protected static $defaultDescription = 'Donne l\'administration à un membre déjà inscrit';

    private $entityManager;
    private $userRepository;

    public function __construct(EntityManagerInterface $entityManager, UserRepository $userRepository)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->userRepository = $userRepository;
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'L\'e-mail du membre');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = (string) $input->getArgument('email');

        $membre = $this->userRepository->findOneBy(['email' => $email]);
        if (!$membre) {
            $io->error('Aucun membre avec cet e-mail. Il faut d\'abord s\'inscrire sur le site.');

            return Command::FAILURE;
        }

        // les membres fictifs n'administrent jamais un site en ligne
        if (substr($email, -strlen(Demo::DOMAINE)) === Demo::DOMAINE) {
            $io->error('Ce membre est fictif. Choisis un vrai compte.');

            return Command::FAILURE;
        }

        $membre->setRoles(['ROLE_ADMIN']);
        $this->entityManager->flush();
        $io->success('Ce membre est maintenant administrateur.');

        return Command::SUCCESS;
    }
}
