<?php

namespace App\Controller;

use App\Entity\Conversation;
use App\Entity\MessageInterne;
use App\Entity\Offre;
use App\Entity\ReservationOffre;
use App\Entity\User;
use App\Repository\ConversationRepository;
use App\Repository\OffreRepository;
use App\Repository\ReservationOffreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OffreController extends AbstractController
{
    #[Route('/offres', name: 'app_offres', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        OffreRepository $offreRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();

        if ($request->isMethod('POST') && $request->request->has('create_offre')) {
            if (!$user instanceof User) {
                $this->addFlash('error', 'Vous devez être connecté pour créer une offre.');

                return $this->redirectToRoute('app_offres');
            }

            $titre = trim((string) $request->request->get('titre', ''));
            $description = trim((string) $request->request->get('description', ''));
            $prix = trim((string) $request->request->get('prix', ''));

            $errors = [];
            if ($titre === '') {
                $errors[] = 'Le titre est requis.';
            }
            if ($description === '') {
                $errors[] = 'La description est requise.';
            }

            if (empty($errors)) {
                $offre = new Offre();
                $offre->setTitre($titre);
                $offre->setDescription($description);
                $offre->setPrix($prix !== '' ? $prix : null);
                $offre->setProprietaire($user);
                $offre->setStatut(Offre::STATUT_DISPONIBLE);

                $entityManager->persist($offre);
                $entityManager->flush();

                $this->addFlash('success', 'Votre offre a été publiée avec succès !');

                return $this->redirectToRoute('app_offres');
            }

            foreach ($errors as $error) {
                $this->addFlash('error', $error);
            }
        }

        return $this->render('id_baali/offres.html.twig', [
            'offres' => $offreRepository->findDisponibles(),
        ]);
    }

    #[Route('/offres/{id}/reserver', name: 'app_offre_reserver', methods: ['POST'])]
    public function reserver(
        int $id,
        OffreRepository $offreRepository,
        ReservationOffreRepository $reservationOffreRepository,
        ConversationRepository $conversationRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $offre = $offreRepository->find($id);
        if (!$offre || $offre->getStatut() !== Offre::STATUT_DISPONIBLE) {
            $this->addFlash('error', 'Cette offre n\'est plus disponible.');

            return $this->redirectToRoute('app_offres');
        }

        if ($offre->getProprietaire()->getId() === $user->getId()) {
            $this->addFlash('error', 'Vous ne pouvez pas réserver votre propre offre.');

            return $this->redirectToRoute('app_offres');
        }

        $existing = $reservationOffreRepository->findOneBy([
            'offre' => $offre,
            'acheteur' => $user,
            'statut' => ReservationOffre::STATUT_EN_ATTENTE,
        ]);

        if ($existing) {
            $this->addFlash('warning', 'Vous avez déjà une réservation en attente pour cette offre.');

            return $this->redirectToRoute('app_messagerie_conversation', ['id' => $this->findOrCreateConversation($conversationRepository, $entityManager, $user, $offre)->getId()]);
        }

        $reservation = new ReservationOffre();
        $reservation->setOffre($offre);
        $reservation->setAcheteur($user);
        $reservation->setStatut(ReservationOffre::STATUT_EN_ATTENTE);

        $offre->setStatut(Offre::STATUT_RESERVEE);

        $entityManager->persist($reservation);

        $conversation = $this->findOrCreateConversation($conversationRepository, $entityManager, $user, $offre);

        $message = new MessageInterne();
        $message->setConversation($conversation);
        $message->setExpediteur($user);
        $message->setContenu(sprintf(
            'Bonjour, je souhaite réserver votre offre "%s". Pouvons-nous en discuter ?',
            $offre->getTitre()
        ));
        $conversation->setUpdatedAt(new \DateTime());

        $entityManager->persist($message);
        $entityManager->flush();

        $this->addFlash('success', 'Réservation initiée ! Contactez le vendeur via la messagerie.');

        return $this->redirectToRoute('app_messagerie_conversation', ['id' => $conversation->getId()]);
    }

    #[Route('/offres/{id}/contacter', name: 'app_offre_contacter', methods: ['POST'])]
    public function contacter(
        int $id,
        OffreRepository $offreRepository,
        ConversationRepository $conversationRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $offre = $offreRepository->find($id);
        if (!$offre) {
            $this->addFlash('error', 'Offre introuvable.');

            return $this->redirectToRoute('app_offres');
        }

        if ($offre->getProprietaire()->getId() === $user->getId()) {
            $this->addFlash('error', 'Vous ne pouvez pas vous contacter vous-même.');

            return $this->redirectToRoute('app_offres');
        }

        $conversation = $this->findOrCreateConversation($conversationRepository, $entityManager, $user, $offre);
        $entityManager->flush();

        return $this->redirectToRoute('app_messagerie_conversation', ['id' => $conversation->getId()]);
    }

    #[Route('/offres/reservation/{id}/valider', name: 'app_offre_valider', methods: ['POST'])]
    public function valider(
        int $id,
        ReservationOffreRepository $reservationOffreRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $reservation = $reservationOffreRepository->find($id);
        if (!$reservation) {
            $this->addFlash('error', 'Réservation introuvable.');

            return $this->redirectToRoute('app_messagerie');
        }

        $offre = $reservation->getOffre();
        $isOwner = $offre->getProprietaire()->getId() === $user->getId();
        $isBuyer = $reservation->getAcheteur()->getId() === $user->getId();

        if (!$isOwner && !$isBuyer) {
            throw $this->createAccessDeniedException();
        }

        $reservation->setStatut(ReservationOffre::STATUT_VALIDEE);
        $offre->setStatut(Offre::STATUT_VALIDEE);

        $entityManager->flush();

        $this->addFlash('success', 'L\'offre a été validée et ajoutée à l\'historique des deux parties.');

        return $this->redirectToRoute('app_utilisateur');
    }

    private function findOrCreateConversation(
        ConversationRepository $conversationRepository,
        EntityManagerInterface $entityManager,
        User $buyer,
        Offre $offre
    ): Conversation {
        $owner = $offre->getProprietaire();
        $conversation = $conversationRepository->findBetweenUsers($buyer, $owner, $offre);

        if ($conversation) {
            return $conversation;
        }

        $conversation = new Conversation();
        $conversation->setParticipant1($buyer);
        $conversation->setParticipant2($owner);
        $conversation->setOffre($offre);
        $entityManager->persist($conversation);

        return $conversation;
    }
}
