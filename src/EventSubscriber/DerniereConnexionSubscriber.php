<?php

namespace App\EventSubscriber;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Enregistre la date de dernière connexion (affichée à l'admin, cahier des charges 7.11).
 *
 * Un "subscriber" est une classe qui réagit à un événement. Ici : "quelqu'un vient de se connecter".
 * Symfony la détecte et l'appelle tout seul, il n'y a rien à configurer.
 */
class DerniereConnexionSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();

        if (!$user instanceof User) {
            return;
        }

        $user->setDerniereConnexion(new \DateTimeImmutable());
        $this->entityManager->flush();
    }
}
