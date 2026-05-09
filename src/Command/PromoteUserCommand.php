<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:promote-user', description: 'Grant or revoke ROLE_ADMIN for a user')]
class PromoteUserCommand extends Command
{
    public function __construct(
        private UserRepository $userRepo,
        private EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'User email')
             ->addArgument('action', InputArgument::OPTIONAL, 'grant or revoke (default: grant)', 'grant');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $email  = $input->getArgument('email');
        $action = $input->getArgument('action');

        $user = $this->userRepo->findOneBy(['email' => $email]);
        if (!$user) {
            $output->writeln("<error>User not found: {$email}</error>");
            return Command::FAILURE;
        }

        $roles = $user->getRoles();

        if ($action === 'revoke') {
            $roles = array_values(array_filter($roles, fn($r) => $r !== 'ROLE_ADMIN'));
            $user->setRoles($roles);
            $this->em->flush();
            $output->writeln("<info>ROLE_ADMIN revoked from {$email}</info>");
        } else {
            if (!in_array('ROLE_ADMIN', $roles, true)) {
                $roles[] = 'ROLE_ADMIN';
                $user->setRoles($roles);
                $this->em->flush();
            }
            $output->writeln("<info>ROLE_ADMIN granted to {$email}</info>");
        }

        return Command::SUCCESS;
    }
}
