<?php

namespace App\EventListener;

use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Symfony\Component\HttpFoundation\RequestStack;
use App\Entity\User;
use App\Entity\Rendezvous;
use App\Entity\Question;

class DatabaseActivityListener
{
    public function __construct(private RequestStack $requestStack)
    {
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        $this->logActivity('create', $args->getObject());
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $this->logActivity('update', $args->getObject());
    }

    public function postRemove(PostRemoveEventArgs $args): void
    {
        $this->logActivity('delete', $args->getObject());
    }

    private function logActivity(string $action, object $entity): void
    {
        $request = $this->requestStack->getCurrentRequest();
        if (!$request) {
            return;
        }

        // Try to fetch session safely
        try {
            $session = $request->hasSession() ? $request->getSession() : null;
        } catch (\Exception $e) {
            return;
        }

        if (!$session) {
            return;
        }

        // Avoid adding listener flashes if the controller has already set a flash message
        $flashBag = $session->getFlashBag();
        if ($flashBag->has('success') || $flashBag->has('error') || $flashBag->has('warning') || $flashBag->has('info')) {
            return;
        }

        $message = null;

        if ($entity instanceof User) {
            if ($action === 'create') {
                $message = 'Inscription réussie. Vous êtes maintenant connecté.';
            } elseif ($action === 'delete') {
                $message = 'Le compte utilisateur a été supprimé avec succès.';
            }
        } elseif ($entity instanceof Rendezvous) {
            if ($action === 'create') {
                $message = 'Votre rendez-vous a bien été enregistré.';
            } elseif ($action === 'update') {
                if ($entity->isConfirmation()) {
                    $message = 'Votre créneau a été confirmé et les administrateurs ont été notifiés.';
                }
            } elseif ($action === 'delete') {
                $message = 'Votre créneau a bien été supprimé.';
            }
        } elseif ($entity instanceof Question) {
            if ($action === 'delete') {
                $message = 'La question a bien été supprimée.';
            }
        }

        if ($message) {
            $flashBag->add('success', $message);
        }
    }
}
