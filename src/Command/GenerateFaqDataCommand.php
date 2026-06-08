<?php

namespace App\Command;

use App\Entity\Categorie;
use App\Entity\Question;
use App\Entity\Offre;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:generate-faq-data',
    description: 'Génère les catégories, questions FAQ de test pour chaque utilisateur et offres de test',
)]
class GenerateFaqDataCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $slugger = new AsciiSlugger();

        $io->title('Génération des données de test (FAQ & Offres)');

        // 1. Nettoyer les anciennes données pour éviter les doublons
        $io->section('Nettoyage de la base de données...');
        $this->entityManager->createQuery('DELETE FROM App\Entity\MessageInterne')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Entity\Conversation')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Entity\ReservationOffre')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Entity\Offre')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Entity\Reponse')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Entity\Question')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Entity\Categorie')->execute();
        $io->text('✓ Base de données nettoyée.');

        // 2. S'assurer que les utilisateurs existent
        $io->section('Vérification et création des utilisateurs...');
        $userRepo = $this->entityManager->getRepository(User::class);
        $users = $userRepo->findAll();

        if (count($users) < 5) {
            $io->text('Création des comptes de test...');
            
            // Créer l'administrateur
            $admin = new User();
            $admin->setEmail('admin@idbaali.test');
            $admin->setRoles(['ROLE_ADMIN']);
            $admin->setNomUtilisateur('admin');
            $admin->setPseudonyme('Administrateur');
            $admin->setPassword($this->passwordHasher->hashPassword($admin, 'Admin1234!'));
            $this->entityManager->persist($admin);

            // Créer 10 utilisateurs normaux
            for ($i = 1; $i <= 10; $i++) {
                $user = new User();
                $user->setEmail("user{$i}@idbaali.test");
                $user->setRoles(['ROLE_USER']);
                $user->setNomUtilisateur("user{$i}");
                $user->setPseudonyme("Utilisateur {$i}");
                $user->setPassword($this->passwordHasher->hashPassword($user, 'Password123!'));
                $this->entityManager->persist($user);
            }
            $this->entityManager->flush();
            $users = $userRepo->findAll();
            $io->text(sprintf('✓ %d utilisateurs créés en base.', count($users)));
        } else {
            $io->text(sprintf('✓ %d utilisateurs existants trouvés.', count($users)));
        }

        // Séparer les admins et utilisateurs normaux
        $admins = [];
        $regularUsers = [];
        foreach ($users as $u) {
            if (in_array('ROLE_ADMIN', $u->getRoles(), true)) {
                $admins[] = $u;
            } else {
                $regularUsers[] = $u;
            }
        }
        $mainAdmin = !empty($admins) ? $admins[0] : $users[0];

        // 3. Créer les catégories
        $io->section('Création des catégories FAQ...');
        $categoriesData = [
            [
                'nom' => 'Offres & Services',
                'description' => 'Questions concernant les offres proposées et nos prestations.',
            ],
            [
                'nom' => 'Paiement & Tarifs',
                'description' => 'Questions sur les tarifs, factures et modes de paiement.',
            ],
            [
                'nom' => 'Entreprise & Infos',
                'description' => 'Informations générales sur ID Baali et nos services.',
            ],
            [
                'nom' => 'Technique & Support',
                'description' => 'Signaler un bug ou obtenir du support technique.',
            ],
            [
                'nom' => 'Réservation & Créneaux',
                'description' => 'Toutes vos questions sur la réservation de créneaux et les horaires disponibles.',
            ],
            [
                'nom' => 'Compte & Profil',
                'description' => 'Aide sur la gestion de votre compte et profil utilisateur.',
            ],
        ];

        $categorieObjects = [];
        foreach ($categoriesData as $index => $catData) {
            $categorie = new Categorie();
            $categorie->setNom($catData['nom']);
            $categorie->setDescription($catData['description']);
            $categorie->setSlug($slugger->slug($catData['nom'])->lower());
            $categorie->setOrdre($index);
            $categorie->setVisible(true);

            $this->entityManager->persist($categorie);
            $categorieObjects[$catData['nom']] = $categorie;
        }
        $this->entityManager->flush();
        $io->text('✓ Catégories FAQ créées.');

        // 4. Générer des questions pour chaque utilisateur à propos du site
        $io->section('Génération des questions FAQ...');
        $userQuestionsPool = [
            'Offres & Services' => [
                'Quelles sont les garanties sur les offres de prestations publiées par les utilisateurs ?',
                'Comment puis-je évaluer la qualité d\'une offre avant de réserver ?',
                'Puis-je modifier la description de mon offre après publication ?',
                'Quels types de services sont interdits sur la plateforme ID Baali ?'
            ],
            'Paiement & Tarifs' => [
                'Est-ce qu\'on peut payer en plusieurs fois pour les prestations importantes ?',
                'Quels sont les frais de commission appliqués par ID Baali sur les transactions ?',
                'Comment se passe le remboursement si la prestation n\'est pas effectuée ?',
                'Quels sont les moyens de paiement acceptés sur le site ?'
            ],
            'Entreprise & Infos' => [
                'Où se trouve le siège social de l\'entreprise ID Baali ?',
                'Quels sont les horaires d\'ouverture de vos bureaux physiques ?',
                'ID Baali recrute-t-il des stagiaires ou des alternants en développement web ?',
                'Comment est née l\'idée de la plateforme ID Baali ?'
            ],
            'Technique & Support' => [
                'Le site web ID Baali est-il entièrement sécurisé contre les failles OWASP ?',
                'Comment puis-je signaler un comportement abusif ou suspect d\'un autre utilisateur ?',
                'J\'ai perdu mon mot de passe et je ne reçois pas le mail de réinitialisation, que faire ?',
                'L\'application est-elle compatible avec les anciens navigateurs comme Internet Explorer ?'
            ],
            'Réservation & Créneaux' => [
                'Est-il possible de réserver plusieurs créneaux horaires dans la même journée ?',
                'Comment annuler un rendez-vous si j\'ai un empêchement de dernière minute ?',
                'Que se passe-t-il si le prestataire ne se présente pas au rendez-vous réservé ?',
                'Puis-je réserver un créneau pour une autre personne ?'
            ],
            'Compte & Profil' => [
                'Comment puis-je supprimer définitivement toutes mes données personnelles du site ?',
                'Est-ce que je peux associer plusieurs adresses e-mail à mon compte utilisateur ?',
                'Comment changer mon pseudonyme et mon image de profil ?',
                'Puis-je transformer mon compte particulier en compte entreprise ?'
            ],
        ];

        // Créer des questions pour CHACUN des utilisateurs normaux
        $questionCount = 0;
        foreach ($regularUsers as $index => $user) {
            // Associer 2 questions à cet utilisateur
            $categoriesKeys = array_keys($userQuestionsPool);
            $catName1 = $categoriesKeys[$index % count($categoriesKeys)];
            $catName2 = $categoriesKeys[($index + 2) % count($categoriesKeys)];

            $qText1 = $userQuestionsPool[$catName1][$index % count($userQuestionsPool[$catName1])];
            $qText2 = $userQuestionsPool[$catName2][($index + 1) % count($userQuestionsPool[$catName2])];

            // Question 1
            $question1 = new Question();
            $question1->setTitre($qText1);
            $question1->setContenu("Bonjour, j'aimerais avoir plus d'informations concernant cette question : {$qText1}. Merci de votre réponse.");
            $question1->setAuteur($user);
            $question1->setCategorie($categorieObjects[$catName1]);
            $question1->setStatut(Question::STATUT_PUBLIEE);
            $question1->setModeration(Question::MODERATION_APPROUVEE);
            $this->entityManager->persist($question1);
            $questionCount++;

            // Question 2
            $question2 = new Question();
            $question2->setTitre($qText2);
            $question2->setContenu("Bonjour, est-ce que quelqu'un ou l'administrateur peut m'éclairer sur ce point : {$qText2} ? Cordialement.");
            $question2->setAuteur($user);
            $question2->setCategorie($categorieObjects[$catName2]);
            $question2->setStatut(Question::STATUT_PUBLIEE);
            $question2->setModeration(Question::MODERATION_APPROUVEE);
            $this->entityManager->persist($question2);
            $questionCount++;
        }

        // Ajouter des questions fréquentes officielles posées/répondues par l'admin
        $adminQuestions = [
            'Offres & Services' => [
                'Comment proposer une offre de service ?' => 'Connectez-vous à votre compte et allez dans la section "Offres". Cliquez sur "Proposer une offre" et remplissez les détails : titre, description, et prix (optionnel). Une fois publiée, votre offre sera visible à tous les utilisateurs.',
            ],
            'Réservation & Créneaux' => [
                'Comment réserver un créneau pour mon événement ?' => 'Pour réserver un créneau, connectez-vous à votre compte et allez dans la section "Réserver". Sélectionnez la durée souhaitée, choisissez un créneau disponible dans le calendrier, et remplissez les détails de votre réservation. Un code de confirmation vous sera envoyé par email.',
            ],
            'Compte & Profil' => [
                'Comment supprimer mon compte ?' => 'Si vous souhaitez supprimer votre compte, allez dans "Utilisateur" (en haut à droite), cliquez sur "Supprimer définitivement mon compte". Cette action est irréversible et supprimera toutes vos réservations.',
            ],
        ];

        foreach ($adminQuestions as $catName => $qData) {
            foreach ($qData as $title => $answerText) {
                $question = new Question();
                $question->setTitre($title);
                $question->setContenu($title);
                $question->setAuteur($mainAdmin);
                $question->setCategorie($categorieObjects[$catName]);
                $question->setStatut(Question::STATUT_PUBLIEE);
                $question->setModeration(Question::MODERATION_APPROUVEE);

                // Ajouter une réponse officielle de l'admin
                $reponse = new \App\Entity\Reponse();
                $reponse->setQuestion($question);
                $reponse->setAuteur($mainAdmin);
                $reponse->setContenu($answerText);
                $this->entityManager->persist($reponse);
                $question->addReponse($reponse);

                $this->entityManager->persist($question);
                $questionCount++;
            }
        }

        $this->entityManager->flush();
        $io->text(sprintf('✓ %d questions FAQ créées avec succès.', $questionCount));

        // 5. Générer des offres proposées par les utilisateurs
        $io->section('Génération des offres de test...');
        $offresPool = [
            [
                'titre' => 'Création de site vitrine WordPress',
                'description' => 'Je propose mes services pour concevoir un site web vitrine professionnel et responsive pour votre activité locale sous WordPress.',
                'prix' => '450.00'
            ],
            [
                'titre' => 'Conception de Logo & Identité Visuelle',
                'description' => 'Je crée pour vous un logo unique en haute définition avec sa charte graphique complète pour vos réseaux sociaux et supports papier.',
                'prix' => '150.00'
            ],
            [
                'titre' => 'Rédaction d\'articles de blog optimisés SEO',
                'description' => 'Spécialiste en référencement, je rédige des articles captivants de 800 à 1500 mots intégrant vos mots-clés stratégiques pour grimper sur Google.',
                'prix' => '60.00'
            ],
            [
                'titre' => 'Audit de performance et sécurité Symfony',
                'description' => 'Analyse approfondie de votre projet Symfony pour détecter les failles de sécurité, optimiser les requêtes SQL et améliorer le temps de chargement.',
                'prix' => '350.00'
            ],
            [
                'titre' => 'Montage vidéo pour réseaux sociaux',
                'description' => 'Je monte vos vidéos courtes (Reels, TikTok, Shorts) de manière dynamique avec sous-titres animés et effets sonores percutants.',
                'prix' => '80.00'
            ],
            [
                'titre' => 'Cours de soutien en développement Web',
                'description' => 'Je propose des sessions d\'accompagnement en direct (HTML, CSS, JavaScript, PHP) pour vous aider à débloquer vos projets étudiants ou personnels.',
                'prix' => '30.00'
            ],
        ];

        $offreCount = 0;
        foreach ($offresPool as $index => $offreData) {
            $user = $regularUsers[$index % count($regularUsers)];
            $offre = new Offre();
            $offre->setTitre($offreData['titre']);
            $offre->setDescription($offreData['description']);
            $offre->setPrix($offreData['prix']);
            $offre->setProprietaire($user);
            $offre->setStatut(Offre::STATUT_DISPONIBLE);
            $this->entityManager->persist($offre);
            $offreCount++;
        }

        $this->entityManager->flush();
        $io->text(sprintf('✓ %d offres de test créées avec succès.', $offreCount));

        $io->success('Génération terminée avec succès !');

        return Command::SUCCESS;
    }
}
