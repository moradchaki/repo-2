<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:user:role', description: 'Set or create a user with a specific role (user, admin, manager)')]
class UserRoleCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'User email')
            ->addArgument('role', InputArgument::REQUIRED, 'Role to assign (user, admin, manager)')
            ->addArgument('password', InputArgument::OPTIONAL, 'Password (required only for new users)')
            ->addArgument('firstname', InputArgument::OPTIONAL, 'First name (for new users)')
            ->addArgument('lastname', InputArgument::OPTIONAL, 'Last name (for new users)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = $input->getArgument('email');
        $role = $input->getArgument('role');
        $password = $input->getArgument('password');
        $firstname = $input->getArgument('firstname');
        $lastname = $input->getArgument('lastname');

        $validRoles = ['user', 'admin', 'manager'];
        if (!in_array($role, $validRoles)) {
            $io->error(sprintf('Invalid role "%s". Allowed: %s', $role, implode(', ', $validRoles)));
            return Command::FAILURE;
        }

        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

        if ($user) {
            $user->setRole($role);
            $io->success(sprintf('User %s role updated to "%s".', $email, $role));
        } else {
            if (!$password) {
                $io->error('Password is required for new users.');
                return Command::FAILURE;
            }

            $user = new User();
            $user->setEmail($email);
            $user->setRole($role);
            $user->setFirstname($firstname);
            $user->setLastname($lastname);
            $user->setIsVerified(true);

            $hashedPassword = $this->passwordHasher->hashPassword($user, $password);
            $user->setPassword($hashedPassword);

            $this->entityManager->persist($user);
            $io->success(sprintf('User %s created with role "%s".', $email, $role));
        }

        $this->entityManager->flush();

        return Command::SUCCESS;
    }
}
