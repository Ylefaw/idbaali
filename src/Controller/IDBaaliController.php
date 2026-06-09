<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Entity\Creneau;
use App\Entity\Question;
use App\Entity\Rendezvous;
use App\Entity\User;
use App\Repository\CategorieRepository;
use App\Repository\CreneauRepository;
use App\Repository\OffreRepository;
use App\Repository\QuestionRepository;
use App\Repository\RendezvousRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\NotifierInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Security\Http\Util\TargetPathTrait;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

final class IDBaaliController extends AbstractController
{
    use TargetPathTrait;
    #[Route('/', name: 'app_i_d_baali')]
    public function index(Request $request): Response
    {
        if ($request->query->get('logout') === '1') {
            $this->addFlash('success', 'Déconnexion réussie. À bientôt !');
        }

        return $this->render('id_baali/index.html.twig');
    }

    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_i_d_baali');
        }

        return $this->render('id_baali/index.html.twig', [
            'show_login_modal' => true,
            'last_username' => $authenticationUtils->getLastUsername(),
            'login_error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/faq', name: 'app_faq', methods: ['GET', 'POST'])]
    public function faq(
        Request $request,
        CategorieRepository $categorieRepository,
        QuestionRepository $questionRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();

        if ($request->isMethod('POST') && $user instanceof User) {
            $titre = trim((string) $request->request->get('titre', ''));
            $contenu = trim((string) $request->request->get('contenu', ''));
            $categorieId = (int) $request->request->get('categorie_id', 0);

            $errors = [];
            if (strlen($titre) < 10 || strlen($titre) > 255) {
                $errors[] = 'Le titre doit contenir entre 10 et 255 caractères.';
            }
            if (strlen($contenu) < 20 || strlen($contenu) > 1000) {
                $errors[] = 'Le contenu doit contenir entre 20 et 1000 caractères.';
            }

            $categorie = $categorieRepository->find($categorieId);
            if (!$categorie) {
                $errors[] = 'Veuillez sélectionner une catégorie valide.';
            }

            if (empty($errors)) {
                $question = new Question();
                $question->setTitre($titre);
                $question->setContenu($contenu);
                $question->setAuteur($user);
                $question->setCategorie($categorie);
                $question->setStatut(Question::STATUT_PUBLIEE);
                $question->setModeration(Question::MODERATION_EN_ATTENTE);

                $entityManager->persist($question);
                $entityManager->flush();

                $this->addFlash('success', 'Votre question a été publiée et est en attente de modération.');

                return $this->redirectToRoute('app_faq');
            }

            foreach ($errors as $error) {
                $this->addFlash('error', $error);
            }
        }

        $categories = $categorieRepository->findVisibleOrderedByOrdre();

        // Questions soumises par l'utilisateur connecté (y compris en attente de modération)
        $myPendingQuestions = [];
        if ($user instanceof User) {
            $myPendingQuestions = $questionRepository->findBy([
                'auteur' => $user,
                'moderation' => Question::MODERATION_EN_ATTENTE,
            ], ['dateCreation' => 'DESC']);
        }

        return $this->render('id_baali/faq.html.twig', [
            'categories' => $categories,
            'user' => $user,
            'myPendingQuestions' => $myPendingQuestions,
        ]);
    }

    #[Route('/reservation', name: 'app_reservation', methods: ['GET', 'POST'])]
    public function reservation(
        Request $request,
        EntityManagerInterface $entityManager,
        RendezvousRepository $rendezvousRepository,
        CreneauRepository $creneauRepository,
        NotifierInterface $notifier
    ): Response {
        // Le reste de ton code...
        $user = $this->getUser();

        if (!$user instanceof User) {
            $this->saveTargetPath($request->getSession(), 'main', $this->generateUrl('app_reservation'));

            return $this->render('id_baali/index.html.twig', [
                'show_login_modal' => true,
                'target_path' => $this->generateUrl('app_reservation'),
            ]);
        }

        $formData = [
            'nom' => '',
            'prenom' => '',
            'type' => '',
            'duree' => '60',
            'motif' => '',
            'creneau_id' => '',
        ];
        $errors = [];

        if ($request->isMethod('POST') && $request->request->has('reservation_submit')) {
            $formData = [
                'nom' => trim((string) $request->request->get('nom', '')),
                'prenom' => trim((string) $request->request->get('prenom', '')),
                'type' => (string) $request->request->get('type', ''),
                'duree' => (string) $request->request->get('duree', '60'),
                'motif' => trim((string) $request->request->get('motif', '')),
                'creneau_id' => (string) $request->request->get('creneau_id', ''),
            ];

            if ($formData['nom'] === '') {
                $errors[] = 'Le nom est requis.';
            }
            if ($formData['prenom'] === '') {
                $errors[] = 'Le prénom est requis.';
            }

            $allowedTypes = ['événements', 'clients'];
            if (!in_array($formData['type'], $allowedTypes, true)) {
                $errors[] = 'Veuillez choisir un type de rendez-vous valide.';
            }

            $duree = (int) $formData['duree'];
            $allowedDurees = [30, 60, 90, 120, 150, 180];
            if (!in_array($duree, $allowedDurees, true)) {
                $errors[] = 'La durée choisie est invalide (max 3 heures).';
                $duree = 60;
            }

            $creneauId = (int) $formData['creneau_id'];
            $creneau = $creneauId > 0 ? $creneauRepository->find($creneauId) : null;

            if (!$creneau || !$creneau->isDisponible()) {
                $errors[] = 'Veuillez sélectionner un créneau disponible.';
            } elseif ($creneau->getDuree() !== $duree) {
                $errors[] = 'La durée ne correspond pas au créneau sélectionné.';
            } else {
                $horaire = $creneau->getHoraire();
                $now = new \DateTime();
                $maxDate = (clone $now)->modify('+3 months');

                if ($horaire < $now) {
                    $errors[] = 'Ce créneau n\'est plus disponible.';
                }
                if ($horaire > $maxDate) {
                    $errors[] = 'Les réservations sont limitées aux 3 prochains mois.';
                }
            }

            if ($formData['motif'] === '') {
                $errors[] = 'Le motif de la réservation est requis.';
            }

            if (empty($errors) && $creneau) {
                $horaire = $creneau->getHoraire();
                $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

                $creneau->setDisponible(false);

                $appointment = new Rendezvous();
                $appointment->setNom($formData['nom']);
                $appointment->setPrenom($formData['prenom']);
                $appointment->setTypeRendezvous($formData['type']);
                $appointment->setHoraire($horaire);
                $appointment->setMotif($formData['motif']);
                $appointment->setDuree($duree);
                $appointment->setConfirmation(false);
                $appointment->setStatut('validation_otp');
                $appointment->setCodeValidation($otpCode);
                $appointment->setUser($user);
                $appointment->setCreneau($creneau);

                $entityManager->persist($appointment);
                $entityManager->flush();

                // Send OTP via email
                $notification = new Notification('Code de confirmation - ID Baali', ['email']);
                $notification->content(sprintf(
                    "Bonjour %s,\n\nVotre code de confirmation pour votre rendez-vous du %s est :\n\n🔐 %s\n\nCe code est valable pour cette réservation uniquement.",
                    $formData['prenom'],
                    $horaire->format('d/m/Y à H:i'),
                    $otpCode
                ));
                try {
                    $notifier->send($notification);
                } catch (\LogicException $exception) {
                    // No email channel configured
                }

                return $this->redirectToRoute('app_reservation_otp', ['id' => $appointment->getId()]);
            } else {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error);
                }
            }
        }

        return $this->render('id_baali/reservation.html.twig', [
            'formData' => $formData,
        ]);
    }

    #[Route('/reservation/confirm/{id}', name: 'app_reservation_otp', methods: ['GET', 'POST'])]
    public function reservationOtp(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager,
        RendezvousRepository $rendezvousRepository
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $appointment = $rendezvousRepository->find($id);
        if (!$appointment || $appointment->getUser()->getId() !== $user->getId() || $appointment->getStatut() !== 'validation_otp') {
            $this->addFlash('error', 'Réservation introuvable ou déjà validée.');
            return $this->redirectToRoute('app_reservation');
        }

        if ($request->isMethod('POST')) {
            $submittedCode = trim((string) $request->request->get('otp_code', ''));

            if ($submittedCode === $appointment->getCodeValidation()) {
                $appointment->setStatut('attente_admin');
                $appointment->setCodeValidation(null); // Clear OTP
                $entityManager->flush();
                $this->addFlash('success', 'Votre réservation a été validée ! Elle est maintenant en attente d\'approbation par l\'administration.');
                return $this->redirectToRoute('app_realisation');
            } else {
                $this->addFlash('error', 'Code de confirmation incorrect. Veuillez réessayer.');
            }
        }

        return $this->render('id_baali/reservation_confirm_otp.html.twig', [
            'appointment' => $appointment,
        ]);
    }

    #[Route('/signup', name: 'app_signup', methods: ['GET', 'POST'])]
    public function signup(
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        Security $security
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_i_d_baali');
        }

        if ($request->isMethod('POST')) {
            $email = trim((string) $request->request->get('email', ''));
            $nomUtilisateur = trim((string) $request->request->get('nom_utilisateur', ''));
            $pseudonyme = trim((string) $request->request->get('pseudonyme', ''));
            $roleChoice = (string) $request->request->get('role', '');
            $password = (string) $request->request->get('password', '');
            $passwordConfirm = (string) $request->request->get('password_confirm', '');
            $errors = [];

            if (!$nomUtilisateur) {
                $errors[] = 'Le nom d\'utilisateur est requis.';
            } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $nomUtilisateur)) {
                $errors[] = 'Le nom d\'utilisateur doit contenir 3 à 30 caractères (lettres, chiffres, underscore).';
            }

            if (!$pseudonyme) {
                $errors[] = 'Le pseudonyme est requis.';
            } elseif (strlen($pseudonyme) > 100) {
                $errors[] = 'Le pseudonyme est trop long (100 caractères max).';
            }

            if (!$email) {
                $errors[] = 'L’adresse e-mail est requise.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'L’adresse e-mail n’est pas valide.';
            }

            if (!in_array($roleChoice, ['particulier', 'entreprise'], true)) {
                $errors[] = 'Veuillez choisir un type de compte.';
            }

            if (!$password) {
                $errors[] = 'Le mot de passe est requis.';
            }

            if ($password !== $passwordConfirm) {
                $errors[] = 'Les mots de passe ne correspondent pas.';
            }

            if ($userRepository->findOneBy(['email' => $email])) {
                $errors[] = 'Cette adresse e-mail est déjà utilisée.';
            }

            if ($userRepository->findOneBy(['nomUtilisateur' => $nomUtilisateur])) {
                $errors[] = 'Ce nom d\'utilisateur est déjà pris.';
            }

            if (empty($errors)) {
                $user = new User();
                $user->setEmail($email);
                $user->setNomUtilisateur($nomUtilisateur);
                $user->setPseudonyme($pseudonyme);
                $selectedRole = $roleChoice === 'entreprise' ? 'ROLE_ENTREPRISE' : 'ROLE_PARTICULIER';
                $user->setRoles([$selectedRole]);
                $user->setPassword($passwordHasher->hashPassword($user, $password));
                $entityManager->persist($user);
                $entityManager->flush();
                // Flash notification is added automatically by Doctrine event listener
                $security->login($user);

                return $this->redirectToRoute('app_i_d_baali');
            }

            return $this->render('id_baali/signup.html.twig', [
                'signup_errors' => $errors,
                'email' => $email,
                'nom_utilisateur' => $nomUtilisateur,
                'pseudonyme' => $pseudonyme,
                'selected_role' => $roleChoice,
            ]);
        }

        return $this->render('id_baali/signup.html.twig');
    }

    #[Route('/mes-rendez-vous', name: 'app_realisation', methods: ['GET', 'POST'])]
    public function realisation(
        Request $request,
        EntityManagerInterface $entityManager,
        RendezvousRepository $rendezvousRepository,
        NotifierInterface $notifier
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User) {
            $this->saveTargetPath($request->getSession(), 'main', $this->generateUrl('app_realisation'));

            return $this->render('id_baali/index.html.twig', [
                'show_login_modal' => true,
                'target_path' => $this->generateUrl('app_realisation'),
            ]);
        }

        $errors = [];
        $success = null;

        if ($request->isMethod('POST')) {
            if ($confirmId = $request->request->getInt('confirm_id')) {
                $appointment = $entityManager->getRepository(Rendezvous::class)->find($confirmId);

                if ($appointment && $appointment->getUser()?->getId() === $user->getId()) {
                    $appointment->setConfirmation(true);
                    $entityManager->flush();

                    $notification = new Notification('Rendez-vous confirmé', ['email']);
                    $notification->content(sprintf(
                        "L'utilisateur %s a confirmé son rendez-vous du %s pour \"%s\".",
                        $user->getEmail(),
                        $appointment->getHoraire()->format('d/m/Y H:i'),
                        $appointment->getTypeRendezvous()
                    ));
                    try {
                        $notifier->send($notification);
                    } catch (\LogicException $exception) {
                        // Pas de canal email configuré, on laisse la confirmation se faire sans bloquer l'utilisateur.
                    }
                    $this->addFlash('success', 'Le rendez-vous a été confirmé.');
                    return $this->redirectToRoute('app_realisation');
                } else {
                    $this->addFlash('error', 'Impossible de confirmer ce créneau.');
                    return $this->redirectToRoute('app_realisation');
                }
            } elseif ($deleteId = $request->request->getInt('delete_id')) {
                $appointment = $entityManager->getRepository(Rendezvous::class)->find($deleteId);

                if ($appointment && $appointment->getUser()?->getId() === $user->getId()) {
                    if ($creneau = $appointment->getCreneau()) {
                        $creneau->setDisponible(true);
                    }
                    $entityManager->remove($appointment);
                    $entityManager->flush();
                    $this->addFlash('success', 'Le rendez-vous a bien été supprimé.');
                    return $this->redirectToRoute('app_realisation');
                } else {
                    $this->addFlash('error', 'Impossible de supprimer ce créneau.');
                    return $this->redirectToRoute('app_realisation');
                }
            }
        }

        $reservations = $rendezvousRepository->findBy(['user' => $user], ['horaire' => 'ASC']);

        return $this->render('id_baali/realisation.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/delete-account', name: 'app_delete_account', methods: ['POST'])]
    public function deleteAccount(
        Request $request,
        EntityManagerInterface $entityManager,
        Security $security
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        // Delete all reservations associated with the user
        $rendezvousRepository = $entityManager->getRepository(Rendezvous::class);
        $userReservations = $rendezvousRepository->findBy(['user' => $user]);
        foreach ($userReservations as $reservation) {
            $entityManager->remove($reservation);
        }

        // Delete user account
        $entityManager->remove($user);
        $entityManager->flush();

        // Logout user and invalidate session
        $security->logout(false);
        $request->getSession()->invalidate();

        return $this->redirectToRoute('app_i_d_baali');
    }

    #[Route('/utilisateur', name: 'app_utilisateur')]
    public function utilisateur(
        Request $request,
        EntityManagerInterface $entityManager,
        RendezvousRepository $rendezvousRepository,
        OffreRepository $offreRepository
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User) {
            $this->saveTargetPath($request->getSession(), 'main', $this->generateUrl('app_utilisateur'));

            return $this->render('id_baali/index.html.twig', [
                'show_login_modal' => true,
                'target_path' => $this->generateUrl('app_utilisateur'),
            ]);
        }

        $reservations = $rendezvousRepository->findBy([
            'user' => $user,
            'confirmation' => true,
        ], ['horaire' => 'DESC']);

        $offresValidees = $offreRepository->findValideesByUser($user);

        return $this->render('id_baali/utilisateur.html.twig', [
            'reservations' => $reservations,
            'offresValidees' => $offresValidees,
        ]);
    }

    #[Route('/administration', name: 'app_administration')]
    public function administration(
        Request $request,
        UserRepository $userRepository,
        RendezvousRepository $rendezvousRepository,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        MailerInterface $mailer
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User || !in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à cette page.');
        }

        // Handle delete user
        if ($deleteId = $request->request->getInt('delete_user_id')) {
            $userToDelete = $userRepository->find($deleteId);
            if ($userToDelete && $userToDelete->getId() !== $user->getId()) {
                // Delete user's reservations first to avoid foreign key constraints violations
                $userReservations = $rendezvousRepository->findBy(['user' => $userToDelete]);
                foreach ($userReservations as $resToDelete) {
                    $entityManager->remove($resToDelete);
                }
                $entityManager->remove($userToDelete);
                $entityManager->flush();
                $this->addFlash('success', 'Utilisateur et ses réservations supprimés avec succès.');
            } elseif ($userToDelete && $userToDelete->getId() === $user->getId()) {
                $this->addFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
            }
            return $this->redirectToRoute('app_administration');
        }

        // Handle delete reservation
        if ($deleteId = $request->request->getInt('delete_reservation_id')) {
            $reservation = $rendezvousRepository->find($deleteId);
            if ($reservation) {
                $entityManager->remove($reservation);
                $entityManager->flush();
                $this->addFlash('success', 'Réservation supprimée avec succès.');
            }
            return $this->redirectToRoute('app_administration');
        }

        // Handle send message
        if ($request->isMethod('POST') && $request->request->has('message') && $userId = $request->request->getInt('message_user_id')) {
            $userToMessage = $userRepository->find($userId);
            $messageText = trim((string) $request->request->get('message', ''));

            if ($userToMessage && $messageText !== '') {
                try {
                    $email = (new Email())
                        ->from('admin@idbaali.test')
                        ->to($userToMessage->getEmail())
                        ->subject('Message de l\'administration - ID Baali')
                        ->text($messageText);
                    $mailer->send($email);
                    $this->addFlash('success', 'Message envoyé avec succès à ' . $userToMessage->getEmail());
                } catch (\Exception $e) {
                    $this->addFlash('warning', 'Message simulé/envoyé (Erreur SMTP: ' . $e->getMessage() . ')');
                }
            } else {
                $this->addFlash('error', 'Impossible d\'envoyer le message.');
            }
            return $this->redirectToRoute('app_administration');
        }

        // Handle create user
        if ($request->isMethod('POST') && $request->request->has('create_user')) {
            $email = trim((string) $request->request->get('email', ''));
            $password = (string) $request->request->get('password', '');
            $role = (string) $request->request->get('role', 'ROLE_USER');

            $errors = [];

            if (!$email) {
                $errors[] = 'L\'email est requis.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'L\'email est invalide.';
            }

            if (!$password || strlen($password) < 8) {
                $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
            }

            if (!in_array($role, ['ROLE_USER', 'ROLE_ADMIN'], true)) {
                $role = 'ROLE_USER';
            }

            if (empty($errors)) {
                $existingUser = $userRepository->findOneBy(['email' => $email]);
                if ($existingUser) {
                    $this->addFlash('error', 'Cet email existe déjà.');
                } else {
                    $newUser = new User();
                    $newUser->setEmail($email);
                    $baseName = strstr($email, '@', true) ?: 'user';
                    $newUser->setNomUtilisateur($baseName . '_' . random_int(100, 999));
                    $newUser->setPseudonyme(ucfirst($baseName));
                    $hashedPassword = $passwordHasher->hashPassword($newUser, $password);
                    $newUser->setPassword($hashedPassword);
                    $newUser->setRoles([$role]);

                    $entityManager->persist($newUser);
                    $entityManager->flush();
                    $this->addFlash('success', 'Utilisateur créé avec succès.');
                }
            } else {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error);
                }
            }

            return $this->redirectToRoute('app_administration');
        }

        // Handle create reservation
        if ($request->isMethod('POST') && $request->request->has('create_reservation')) {
            $email = trim((string) $request->request->get('user_email', ''));
            $nom = trim((string) $request->request->get('nom', ''));
            $prenom = trim((string) $request->request->get('prenom', ''));
            $typeRendezvous = trim((string) $request->request->get('type_rendezvous', ''));
            $motif = trim((string) $request->request->get('motif', ''));
            $horaire = (string) $request->request->get('horaire', '');

            $errors = [];

            if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Un email valide est requis.';
            }
            if (!$nom) {
                $errors[] = 'Le nom est requis.';
            }
            if (!$prenom) {
                $errors[] = 'Le prénom est requis.';
            }
            if (!$typeRendezvous) {
                $errors[] = 'Le type de rendez-vous est requis.';
            }
            if (!$motif) {
                $errors[] = 'Le motif est requis.';
            }
            if (!$horaire) {
                $errors[] = 'La date et l\'heure sont requises.';
            }

            if (empty($errors)) {
                $reservationUser = $userRepository->findOneBy(['email' => $email]);
                if (!$reservationUser) {
                    $errors[] = 'Cet utilisateur n\'existe pas.';
                } else {
                    try {
                        $horaireDateTime = new \DateTime($horaire);
                        $reservation = new Rendezvous();
                        $reservation->setHoraire($horaireDateTime);
                        $reservation->setNom($nom);
                        $reservation->setPrenom($prenom);
                        $reservation->setTypeRendezvous($typeRendezvous);
                        $reservation->setMotif($motif);
                        $reservation->setUser($reservationUser);
                        $reservation->setConfirmation(false);

                        $entityManager->persist($reservation);
                        $entityManager->flush();
                        $this->addFlash('success', 'Réservation créée avec succès.');
                    } catch (\Exception $e) {
                        $errors[] = 'Erreur lors de la création : ' . $e->getMessage();
                    }
                }
            }

            if (!empty($errors)) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error);
                }
            }

            return $this->redirectToRoute('app_administration');
        }

        $users = $userRepository->findAll();
        $reservations = $rendezvousRepository->findAll();
        usort($reservations, function ($a, $b) {
            return $b->getHoraire() <=> $a->getHoraire();
        });

        $serializedReservations = [];
        foreach ($reservations as $reservation) {
            $serializedReservations[] = [
                'id' => $reservation->getId(),
                'nom' => $reservation->getNom(),
                'prenom' => $reservation->getPrenom(),
                'typeRendezvous' => $reservation->getTypeRendezvous(),
                'horaire' => $reservation->getHoraire()->format(\DateTimeInterface::ATOM),
                'motif' => $reservation->getMotif(),
                'confirmation' => $reservation->isConfirmation(),
                'user' => [
                    'id' => $reservation->getUser()->getId(),
                    'email' => $reservation->getUser()->getEmail(),
                ]
            ];
        }

        return $this->render('id_baali/administration/dashboard.html.twig', [
            'users' => $users,
            'reservations' => $reservations,
            'serializedReservations' => $serializedReservations,
        ]);
    }

    #[Route('/administration/utilisateurs', name: 'app_admin_users')]
    public function administrationUsers(
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User || !in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à cette page.');
        }

        // Handle delete user
        if ($deleteId = $request->request->getInt('delete_user_id')) {
            $userToDelete = $userRepository->find($deleteId);
            if ($userToDelete && $userToDelete->getId() !== $user->getId()) {
                $entityManager->remove($userToDelete);
                $entityManager->flush();
                $this->addFlash('success', 'Utilisateur supprimé avec succès.');
            } elseif ($userToDelete && $userToDelete->getId() === $user->getId()) {
                $this->addFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
            }
            return $this->redirectToRoute('app_admin_users');
        }

        // Handle create user
        if ($request->isMethod('POST') && $request->request->has('create_user')) {
            $email = trim((string) $request->request->get('email', ''));
            $password = (string) $request->request->get('password', '');
            $role = (string) $request->request->get('role', 'ROLE_USER');

            $errors = [];

            if (!$email) {
                $errors[] = 'L\'email est requis.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'L\'email est invalide.';
            }

            if (!$password || strlen($password) < 8) {
                $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
            }

            if (!in_array($role, ['ROLE_USER', 'ROLE_ADMIN'], true)) {
                $role = 'ROLE_USER';
            }

            if (empty($errors)) {
                $existingUser = $userRepository->findOneBy(['email' => $email]);
                if ($existingUser) {
                    $this->addFlash('error', 'Cet email existe déjà.');
                } else {
                    $newUser = new User();
                    $newUser->setEmail($email);
                    $baseName = strstr($email, '@', true) ?: 'user';
                    $newUser->setNomUtilisateur($baseName . '_' . random_int(100, 999));
                    $newUser->setPseudonyme(ucfirst($baseName));
                    $hashedPassword = $passwordHasher->hashPassword($newUser, $password);
                    $newUser->setPassword($hashedPassword);
                    $newUser->setRoles([$role]);

                    $entityManager->persist($newUser);
                    $entityManager->flush();
                    $this->addFlash('success', 'Utilisateur créé avec succès.');
                }
            } else {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error);
                }
            }

            return $this->redirectToRoute('app_admin_users');
        }

        $users = $userRepository->findAll();

        return $this->render('id_baali/administration/users.html.twig', [
            'users' => $users,
        ]);
    }

    #[Route('/administration/reservations', name: 'app_admin_reservations')]
    public function administrationReservations(
        Request $request,
        RendezvousRepository $rendezvousRepository,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User || !in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à cette page.');
        }

        // Handle delete reservation
        if ($deleteId = $request->request->getInt('delete_reservation_id')) {
            $reservation = $rendezvousRepository->find($deleteId);
            if ($reservation) {
                $entityManager->remove($reservation);
                $entityManager->flush();
                $this->addFlash('success', 'Réservation supprimée avec succès.');
            }
            return $this->redirectToRoute('app_admin_reservations');
        }

        // Handle create reservation
        if ($request->isMethod('POST') && $request->request->has('create_reservation')) {
            $email = trim((string) $request->request->get('user_email', ''));
            $nom = trim((string) $request->request->get('nom', ''));
            $prenom = trim((string) $request->request->get('prenom', ''));
            $typeRendezvous = trim((string) $request->request->get('type_rendezvous', ''));
            $motif = trim((string) $request->request->get('motif', ''));
            $horaire = (string) $request->request->get('horaire', '');

            $errors = [];

            if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Un email valide est requis.';
            }
            if (!$nom) {
                $errors[] = 'Le nom est requis.';
            }
            if (!$prenom) {
                $errors[] = 'Le prénom est requis.';
            }
            if (!$typeRendezvous) {
                $errors[] = 'Le type de rendez-vous est requis.';
            }
            if (!$motif) {
                $errors[] = 'Le motif est requis.';
            }
            if (!$horaire) {
                $errors[] = 'La date et l\'heure sont requises.';
            }

            if (empty($errors)) {
                $reservationUser = $userRepository->findOneBy(['email' => $email]);
                if (!$reservationUser) {
                    $errors[] = 'Cet utilisateur n\'existe pas.';
                } else {
                    try {
                        $horaireDateTime = new \DateTime($horaire);
                        $reservation = new Rendezvous();
                        $reservation->setHoraire($horaireDateTime);
                        $reservation->setNom($nom);
                        $reservation->setPrenom($prenom);
                        $reservation->setTypeRendezvous($typeRendezvous);
                        $reservation->setMotif($motif);
                        $reservation->setUser($reservationUser);
                        $reservation->setConfirmation(false);

                        $entityManager->persist($reservation);
                        $entityManager->flush();
                        $this->addFlash('success', 'Réservation créée avec succès.');
                    } catch (\Exception $e) {
                        $errors[] = 'Erreur lors de la création : ' . $e->getMessage();
                    }
                }
            }

            if (!empty($errors)) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error);
                }
            }

            return $this->redirectToRoute('app_admin_reservations');
        }

        $reservations = $rendezvousRepository->findAll();
        usort($reservations, function ($a, $b) {
            return $b->getHoraire() <=> $a->getHoraire();
        });

        $users = $userRepository->findAll();

        return $this->render('id_baali/administration/reservations.html.twig', [
            'reservations' => $reservations,
            'users' => $users,
        ]);
    }
}
