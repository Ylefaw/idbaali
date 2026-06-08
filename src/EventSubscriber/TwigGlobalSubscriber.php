<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Repository\ConversationRepository;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Twig\Environment;

class TwigGlobalSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private Environment $twig,
        private TokenStorageInterface $tokenStorage,
        private ConversationRepository $conversationRepository,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::CONTROLLER => 'onController'];
    }

    public function onController(ControllerEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $user = $this->tokenStorage->getToken()?->getUser();
        $count = 0;

        if ($user instanceof User) {
            $count = $this->conversationRepository->countUnreadForUser($user);
        }

        $this->twig->addGlobal('unread_messages_count', $count);
    }
}
