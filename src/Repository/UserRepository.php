<?php

namespace App\Repository;

use App\Entity\Projet;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * Les requêtes sur la table "user".
 *
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    // Les rôles sont enregistrés en JSON, par exemple : ["ROLE_CHEF_PROJET"]
    private const FILTRE_CHEF = '%"ROLE_CHEF_PROJET"%';

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * (Généré par make:user) Met à jour le hachage d'un mot de passe quand Symfony change d'algorithme.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * Nombre total de chefs de projet (pour la pagination).
     */
    public function compterChefs(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.roles LIKE :role')
            ->setParameter('role', self::FILTRE_CHEF)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Une page de chefs de projet, triés par nom, avec leur nombre de projets (cahier des charges 7.11).
     *
     * @return array<int, array{chef: User, nbProjets: int}>
     */
    public function findChefsAvecNbProjets(int $page, int $parPage): array
    {
        $lignes = $this->createQueryBuilder('u')
            // Sous-requête : compte les projets dont ce chef est le chef de projet
            ->addSelect(sprintf('(SELECT COUNT(p.id) FROM %s p WHERE p.chefDeProjet = u) AS nbProjets', Projet::class))
            ->where('u.roles LIKE :role')
            ->setParameter('role', self::FILTRE_CHEF)
            ->orderBy('u.nom', 'ASC')
            ->setFirstResult(($page - 1) * $parPage)   // à partir de quelle ligne
            ->setMaxResults($parPage)                  // combien de lignes
            ->getQuery()
            ->getResult();

        // Chaque ligne contient [0 => User, 'nbProjets' => '3'] : on la rend plus lisible
        return array_map(
            static fn (array $ligne): array => ['chef' => $ligne[0], 'nbProjets' => (int) $ligne['nbProjets']],
            $lignes,
        );
    }
}
