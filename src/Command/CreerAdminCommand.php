<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Crée un compte administrateur depuis le terminal.
 * Indispensable sur le serveur, où il n'y a pas de données de test (fixtures).
 *
 * Utilisation :
 *   docker compose exec app php bin/console app:creer-admin
 */
#[AsCommand(name: 'app:creer-admin', description: 'Crée un compte administrateur')]
class CreerAdminCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $hasher,
        private UserRepository $userRepository,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Création d\'un compte administrateur');

        // Chaque question est reposée tant que la réponse n'est pas valide
        $nom = $io->ask('Nom', 'Administrateur', function (?string $valeur): string {
            $valeur = trim((string) $valeur);
            if ('' === $valeur) {
                throw new \RuntimeException('Le nom est obligatoire.');
            }

            return $valeur;
        });

        $email = $io->ask('Adresse e-mail (identifiant de connexion)', null, function (?string $valeur): string {
            $valeur = trim((string) $valeur);
            if (!filter_var($valeur, \FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('Cette adresse e-mail n\'est pas valide.');
            }
            if (null !== $this->userRepository->findOneBy(['email' => $valeur])) {
                throw new \RuntimeException('Un compte existe déjà avec cette adresse e-mail.');
            }

            return $valeur;
        });

        // askHidden : le mot de passe ne s'affiche pas pendant la saisie
        $motDePasse = $io->askHidden('Mot de passe (8 caractères minimum, il ne s\'affiche pas)', function (?string $valeur): string {
            if (mb_strlen((string) $valeur) < 8) {
                throw new \RuntimeException('Le mot de passe doit faire au moins 8 caractères.');
            }

            return $valeur;
        });

        $io->askHidden('Confirmez le mot de passe', function (?string $valeur) use ($motDePasse): string {
            if ($valeur !== $motDePasse) {
                throw new \RuntimeException('Les deux mots de passe ne correspondent pas.');
            }

            return $valeur;
        });

        $admin = new User();
        $admin->setNom($nom);
        $admin->setEmail($email);
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, $motDePasse));

        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        $io->success(sprintf('Le compte administrateur « %s » (%s) a été créé. Vous pouvez vous connecter.', $nom, $email));

        return Command::SUCCESS;
    }
}
