<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:seed:users',
    description: 'Seed admin and manager users into the database.',
)]
class SeedUsersCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $users = [
            ['email' => 'admin@macstore.com', 'password' => 'admin123', 'firstname' => 'Admin', 'lastname' => 'User', 'roles' => ['ROLE_ADMIN', 'ROLE_USER']],
            ['email' => 'manager@macstore.com', 'password' => 'manager123', 'firstname' => 'Manager', 'lastname' => 'User', 'roles' => ['ROLE_USER']],
        ];

        foreach ($users as $data) {
            $existing = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $data['email']]);

            if ($existing) {
                $io->warning("User {$data['email']} already exists. Skipping.");
                continue;
            }

            $user = new User();
            $user->setEmail($data['email']);
            $user->setFirstname($data['firstname']);
            $user->setLastname($data['lastname']);
            $user->setRoles($data['roles']);
            $user->setIsVerified(true);
            $user->setEmailVerifiedAt(new \DateTimeImmutable());

            $hashed = $this->passwordHasher->hashPassword($user, $data['password']);
            $user->setPassword($hashed);

            $this->entityManager->persist($user);
            $io->success("Created user: {$data['email']}");
        }

        $this->entityManager->flush();
        $io->success('Done.');

        return Command::SUCCESS;
    }
}
