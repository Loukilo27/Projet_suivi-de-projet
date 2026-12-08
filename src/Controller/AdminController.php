<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ChefType;
use App\Repository\UserRepository;
use App\Service\GenerateurMotDePasse;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Espace administrateur.
 * Toutes les URL commencent par /admin : réservées au rôle ROLE_ADMIN (voir access_control dans security.yaml).
 */
#[Route('/admin')]
class AdminController extends AbstractController
{
    private const CHEFS_PAR_PAGE = 10;

    // Adresse d'expédition des e-mails (à adapter pour la mise en ligne)
    private const EXPEDITEUR = 'no-reply@suivi-projet.fr';

    /**
     * Liste paginée des chefs de projet (7.11) + ajout d'un chef dans une boîte de dialogue (7.12).
     */
    #[Route('/chefs', name: 'app_admin_chefs', methods: ['GET', 'POST'])]
    public function chefs(
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $hasher,
        GenerateurMotDePasse $generateur,
        MailerInterface $mailer,
    ): Response {
        // ---------- Ajout d'un chef de projet (7.12) ----------
        $chef = new User();
        $form = $this->createForm(ChefType::class, $chef, [
            'action' => $this->generateUrl('app_admin_chefs'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $motDePasse = $generateur->generer();   // mot de passe généré automatiquement

            $chef->setRoles(['ROLE_CHEF_PROJET']);
            $chef->setPassword($hasher->hashPassword($chef, $motDePasse));   // seul le hachage est enregistré

            $entityManager->persist($chef);
            $entityManager->flush();

            // Envoi des identifiants par e-mail
            try {
                $mailer->send($this->emailIdentifiants($chef, $motDePasse));
                $this->addFlash('success', sprintf(
                    'Le chef de projet « %s » a été ajouté. Ses identifiants ont été envoyés à %s.',
                    $chef->getNom(),
                    $chef->getEmail(),
                ));
            } catch (TransportExceptionInterface) {
                $this->addFlash('warning', sprintf(
                    'Le chef de projet « %s » a été ajouté, mais l\'e-mail n\'a pas pu être envoyé. Supprimez-le puis recréez-le pour lui renvoyer des identifiants.',
                    $chef->getNom(),
                ));
            }

            return $this->redirectToRoute('app_admin_chefs', [], Response::HTTP_SEE_OTHER);
        }

        // ---------- Liste paginée (7.11) ----------
        $total = $userRepository->compterChefs();
        $nbPages = max(1, (int) ceil($total / self::CHEFS_PAR_PAGE));
        // Numéro de page demandé dans l'URL (?page=2), ramené entre 1 et le nombre de pages
        $page = min(max(1, $request->query->getInt('page', 1)), $nbPages);

        return $this->render('admin/chefs.html.twig', [
            'lignes' => $userRepository->findChefsAvecNbProjets($page, self::CHEFS_PAR_PAGE),
            'page' => $page,
            'nb_pages' => $nbPages,
            'total' => $total,
            'form' => $form,
        ]);
    }

    /**
     * Suppression d'un chef de projet, de ses projets et de leurs tâches (7.13).
     */
    #[Route('/chefs/{id}/supprimer', name: 'app_admin_chef_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimer(User $chef, Request $request, EntityManagerInterface $entityManager): Response
    {
        $page = $request->query->getInt('page', 1);

        // Sécurité : on ne supprime ici que des chefs de projet (jamais un administrateur)
        $roles = $chef->getRoles();
        if (!in_array('ROLE_CHEF_PROJET', $roles, true) || in_array('ROLE_ADMIN', $roles, true)) {
            $this->addFlash('danger', 'Seuls les chefs de projet peuvent être supprimés depuis cette page.');

            return $this->redirectToRoute('app_admin_chefs', ['page' => $page], Response::HTTP_SEE_OTHER);
        }

        if (!$this->isCsrfTokenValid('supprimer-chef-'.$chef->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'La suppression a échoué (jeton invalide). Réessayez.');

            return $this->redirectToRoute('app_admin_chefs', ['page' => $page], Response::HTTP_SEE_OTHER);
        }

        $nom = $chef->getNom();

        // Ses projets, puis leurs tâches, sont supprimés par la base (ON DELETE CASCADE, étape 1)
        $entityManager->remove($chef);
        $entityManager->flush();

        $this->addFlash('success', sprintf('Le chef de projet « %s », ses projets et leurs tâches ont été supprimés.', $nom));

        return $this->redirectToRoute('app_admin_chefs', ['page' => $page], Response::HTTP_SEE_OTHER);
    }

    /**
     * L'e-mail envoyé au nouveau chef de projet, avec ses identifiants (7.12).
     */
    private function emailIdentifiants(User $chef, string $motDePasse): TemplatedEmail
    {
        return (new TemplatedEmail())
            ->from(new Address(self::EXPEDITEUR, 'Suivi de projet'))
            ->to(new Address($chef->getEmail(), $chef->getNom()))
            ->subject('Vos identifiants de connexion — Suivi de projet')
            ->htmlTemplate('emails/nouveau_chef.html.twig')
            ->context([
                'nom' => $chef->getNom(),
                'identifiant' => $chef->getEmail(),   // ("email" est un nom réservé dans les modèles d'e-mail)
                'mot_de_passe' => $motDePasse,
            ]);
    }
}
