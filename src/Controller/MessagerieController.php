<?php

namespace App\Controller;

use App\Entity\MessageInterne;
use App\Entity\ReservationOffre;
use App\Entity\User;
use App\Repository\ConversationRepository;
use App\Repository\MessageInterneRepository;
use App\Repository\ReservationOffreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MessagerieController extends AbstractController
{
    #[Route('/messagerie', name: 'app_messagerie')]
    public function index(ConversationRepository $conversationRepository): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        return $this->render('id_baali/messagerie.html.twig', [
            'conversations' => $conversationRepository->findByUser($user),
            'activeConversation' => null,
            'messages' => [],
            'pendingReservations' => [],
        ]);
    }

    #[Route('/messagerie/{id}', name: 'app_messagerie_conversation', requirements: ['id' => '\d+'])]
    public function conversation(
        int $id,
        Request $request,
        ConversationRepository $conversationRepository,
        MessageInterneRepository $messageInterneRepository,
        ReservationOffreRepository $reservationOffreRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $conversation = $conversationRepository->find($id);
        if (!$conversation || !$conversation->involvesUser($user)) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST') && $request->request->has('message_content')) {
            $content = trim((string) $request->request->get('message_content', ''));
            if ($content !== '') {
                $message = new MessageInterne();
                $message->setConversation($conversation);
                $message->setExpediteur($user);
                $message->setContenu($content);
                $conversation->setUpdatedAt(new \DateTime());

                $entityManager->persist($message);
                $entityManager->flush();
            }

            return $this->redirectToRoute('app_messagerie_conversation', ['id' => $id]);
        }

        foreach ($conversation->getMessages() as $message) {
            if ($message->getExpediteur()->getId() !== $user->getId() && !$message->isLu()) {
                $message->setLu(true);
            }
        }
        $entityManager->flush();

        $pendingReservations = [];
        if ($conversation->getOffre()) {
            $pendingReservations = $reservationOffreRepository->findBy([
                'offre' => $conversation->getOffre(),
                'statut' => ReservationOffre::STATUT_EN_ATTENTE,
            ]);
        }

        return $this->render('id_baali/messagerie.html.twig', [
            'conversations' => $conversationRepository->findByUser($user),
            'activeConversation' => $conversation,
            'messages' => $messageInterneRepository->findBy(['conversation' => $conversation], ['envoyeLe' => 'ASC']),
            'pendingReservations' => $pendingReservations,
        ]);
    }
}
