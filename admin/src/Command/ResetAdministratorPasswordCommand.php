<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\AdminUserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:admin:reset-password',
    description: 'Set a new password for an existing administrator.',
)]
final class ResetAdministratorPasswordCommand extends Command
{
    public function __construct(
        private readonly AdminUserRepository $adminUsers,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('email', null, InputOption::VALUE_REQUIRED, 'Administrator email')
            ->addOption('password', null, InputOption::VALUE_REQUIRED, 'New password (min 12 characters)')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $email = $input->getOption('email');
        if (!is_string($email) || $email === '') {
            $io->error('Pass --email=admin@example.test');

            return Command::FAILURE;
        }

        $email = strtolower($email);
        $user = $this->adminUsers->findOneBy(['email' => $email]);
        if (!$user) {
            $io->error(sprintf('No administrator with email "%s".', $email));

            return Command::FAILURE;
        }

        $password = $input->getOption('password');
        if (!is_string($password) || strlen($password) < 12) {
            $io->error('Pass --password= with at least 12 characters.');

            return Command::FAILURE;
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $this->adminUsers->getEntityManager()->flush();

        $io->success(sprintf('Password updated for "%s".', $email));

        return Command::SUCCESS;
    }
}