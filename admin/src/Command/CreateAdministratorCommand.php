<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\AdminUser;
use App\Repository\AdminUserRepository;
use App\Security\AdminRole;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand(
    name: 'app:admin:create-user',
    description: 'Create the first administrator (or an additional admin user) securely.',
)]
final class CreateAdministratorCommand extends Command
{
    public function __construct(
        private readonly AdminUserRepository $adminUsers,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('email', null, InputOption::VALUE_REQUIRED, 'Administrator email')
            ->addOption('role', null, InputOption::VALUE_REQUIRED, 'Primary role (ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_CONTENT_MANAGER, ROLE_SEO_MANAGER)')
            ->addOption('password', null, InputOption::VALUE_REQUIRED, 'Password (min 12 characters); omit to prompt securely')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $helper = $this->getHelper('question');

        $email = $input->getOption('email');
        if (!is_string($email) || $email === '') {
            $emailQuestion = new Question('Email: ');
            $emailQuestion->setValidator(function (mixed $value): string {
                if (!is_string($value) || $value === '') {
                    throw new \RuntimeException('Email is required.');
                }

                return $value;
            });
            $email = $helper->ask($input, $output, $emailQuestion);
        }

        $email = strtolower((string) $email);
        $violations = $this->validator->validate($email, [new Assert\Email()]);
        if ($violations->count() > 0) {
            $io->error((string) $violations->get(0)->getMessage());

            return Command::FAILURE;
        }

        if ($this->adminUsers->emailExists($email)) {
            $io->error(sprintf('An administrator with email "%s" already exists.', $email));

            return Command::FAILURE;
        }

        $role = $input->getOption('role');
        if (!is_string($role) || $role === '') {
            $roleQuestion = new ChoiceQuestion(
                'Primary role',
                AdminRole::ASSIGNABLE,
                AdminRole::SUPER_ADMIN,
            );
            $role = $helper->ask($input, $output, $roleQuestion);
        }

        if (!in_array($role, AdminRole::ASSIGNABLE, true)) {
            $io->error(sprintf('Invalid role "%s".', (string) $role));

            return Command::FAILURE;
        }

        $password = $input->getOption('password');
        if (!is_string($password) || $password === '') {
            $passwordQuestion = new Question('Password (hidden): ');
            $passwordQuestion->setHidden(true);
            $passwordQuestion->setHiddenFallback(false);
            $passwordQuestion->setValidator(function (mixed $value): string {
                if (!is_string($value) || strlen($value) < 12) {
                    throw new \RuntimeException('Password must be at least 12 characters.');
                }

                return $value;
            });

            $password = $helper->ask($input, $output, $passwordQuestion);
        }

        if (!is_string($password) || strlen($password) < 12) {
            $io->error('Password is required and must be at least 12 characters.');

            return Command::FAILURE;
        }

        $user = new AdminUser(Uuid::v4(), $email);
        $user->setRoles([$role]);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        $this->adminUsers->getEntityManager()->persist($user);
        $this->adminUsers->getEntityManager()->flush();

        $io->success(sprintf('Created administrator "%s" with role %s.', $email, $role));

        return Command::SUCCESS;
    }
}