# Suivi de projet

Application web de gestion de projets réalisée avec **Symfony**, **MySQL** et **Docker**.

- Les **visiteurs** consultent les projets en cours et le calendrier de leurs tâches.
- Les **chefs de projet** gèrent leurs projets et leurs tâches.
- L'**administrateur** gère les comptes des chefs de projet.

---

## Fonctionnalités

| Cas | Fonctionnalité | Qui |
|---|---|---|
| 7.1 | Liste des projets en cours (désignation, chef de projet, période) | Visiteur |
| 7.2 | Calendrier des tâches d'un projet : vue 8 semaines ou 4 mois, 4 visuels d'état | Visiteur |
| 7.3 | Connexion, liste des projets suivis (en retard marqués, terminés grisés, triés par date de fin) | Chef de projet |
| 7.4 / 7.5 | Ajout et suppression d'un projet (boîtes de dialogue, suppression des tâches en cascade) | Chef de projet |
| 7.6 à 7.9 | Ajout, changement d'état (menu popup), modification et suppression des tâches depuis le calendrier | Chef de projet |
| 7.10 / 7.15 | Déconnexion, retour à l'accueil | Chef / Admin |
| 7.11 | Liste paginée des chefs de projet (nom, dernière connexion, nombre de projets) | Admin |
| 7.12 | Ajout d'un chef de projet : mot de passe généré et envoyé par e-mail | Admin |
| 7.13 | Suppression d'un chef de projet, de ses projets et de leurs tâches | Admin |
| 7.14 | Se connecter en tant qu'un chef de projet | Admin |

**États calculés automatiquement**
- Une tâche est **en retard** si sa date de fin est dépassée et qu'elle n'est pas faite.
- Un projet est **terminé** quand toutes ses tâches sont faites.
- Un projet est **en retard** s'il n'est pas terminé et que sa date de fin est dépassée, ou qu'une de ses tâches est en retard.

---

## Technologies

| Rôle | Outil |
|---|---|
| Framework | Symfony, PHP 8.4 |
| Serveur web | FrankenPHP (HTTPS automatique en production) |
| Base de données | MySQL 8.4 + Doctrine (entités, migrations) |
| Interface | Twig, Bootstrap 5, Bootstrap Icons, Stimulus |
| Calendrier | FullCalendar 6 |
| E-mails | Symfony Mailer (Mailpit en développement) |
| Environnement | Docker / Docker Compose |

---

## Installation en local

**Prérequis :** Git et Docker Desktop (lancé).

```bash
git clone https://github.com/<utilisateur>/<depot>.git gestion-projet
cd gestion-projet

docker compose up -d --build                                          # construit et démarre les conteneurs
docker compose exec app composer install                              # installe les dépendances PHP
docker compose exec app php bin/console doctrine:migrations:migrate   # crée les tables
docker compose exec app php bin/console doctrine:fixtures:load        # charge les données de test
```

| Adresse | Contenu |
|---|---|
| http://localhost:8000 | L'application |
| http://localhost:8080 | phpMyAdmin (utilisateur `app`, mot de passe `app`) |
| http://localhost:8025 | Mailpit : les e-mails envoyés en développement |

### Comptes de test

Tous les comptes ont le mot de passe **`password`**.

| Compte | Rôle |
|---|---|
| `admin@test.fr` | Administrateur |
| `alice@test.fr`, `bruno@test.fr` | Chefs de projet avec des projets |
| `chef01@test.fr` … `chef10@test.fr` | Chefs de projet sans projet (pour tester la pagination) |

---

## Commandes utiles

| Action | Commande |
|---|---|
| Démarrer / arrêter | `docker compose up -d` / `docker compose down` |
| Console Symfony | `docker compose exec app php bin/console ...` |
| Ajouter un paquet | `docker compose exec app composer require ...` |
| Après modification d'une entité | `... make:migration` puis `... doctrine:migrations:migrate` |
| Recharger les données de test (⚠️ vide la base) | `... doctrine:fixtures:load` |
| Créer un compte administrateur | `... app:creer-admin` |
| Voir les erreurs du serveur | `docker compose logs -f app` |

---

## Organisation du code

```
src/
├── Command/        app:creer-admin
├── Controller/     Accueil, Projet (calendrier + tâches), Chef, Admin, Security
├── DataFixtures/   données de test
├── Entity/         User, Projet, Tache
├── Enum/           EtatProjet, EtatTache
├── EventSubscriber/ enregistrement de la dernière connexion
├── Form/           ProjetType, TacheType, ChefType
├── Repository/     requêtes personnalisées
└── Service/        GenerateurMotDePasse
templates/          vues Twig (dont _partials/ réutilisables et emails/)
assets/controllers/ contrôleurs Stimulus (calendrier, boîtes de dialogue)
migrations/         historique de la structure de la base
```

### Branches Git

- `main` : la version stable, celle qui est mise en ligne.
- `develop` : l'intégration du travail en cours.
- `feature/...` : une branche par fonctionnalité, fusionnée dans `develop` avec `git merge --no-ff`.

---

## Mise en production

**Prérequis :** un serveur Linux avec Docker installé, les ports 80 et 443 ouverts, et un nom de domaine qui pointe vers le serveur.

```bash
git clone https://github.com/<utilisateur>/<depot>.git gestion-projet
cd gestion-projet

cp .env.prod.local.example .env.prod.local
nano .env.prod.local          # remplir : domaine, APP_SECRET (openssl rand -hex 32), mots de passe, MAILER_DSN

docker compose --env-file .env.prod.local -f compose.yaml -f compose.prod.yaml up -d --build
docker compose --env-file .env.prod.local -f compose.yaml -f compose.prod.yaml exec app php bin/console doctrine:migrations:migrate --no-interaction
docker compose --env-file .env.prod.local -f compose.yaml -f compose.prod.yaml exec app php bin/console app:creer-admin
```

L'application est alors disponible sur `https://<votre-domaine>`. Le certificat HTTPS est obtenu automatiquement.

**Mettre à jour le serveur avec une nouvelle version :**

```bash
git pull
docker compose --env-file .env.prod.local -f compose.yaml -f compose.prod.yaml up -d --build
docker compose --env-file .env.prod.local -f compose.yaml -f compose.prod.yaml exec app php bin/console doctrine:migrations:migrate --no-interaction
```
