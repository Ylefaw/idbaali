#!/usr/bin/env php
<?php

use App\Entity\Categorie;
use App\Entity\Question;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;

#[AsCommand(name: 'app:generate-faq-data')]
class GenerateFaqDataCommand extends Command
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $slugger = new AsciiSlugger();

        $categories = [
            [
                'nom' => 'Réservation & Créneaux',
                'description' => 'Toutes vos questions sur la réservation de créneaux et les horaires disponibles.',
            ],
            [
                'nom' => 'Offres & Services',
                'description' => 'Questions concernant les offres proposées et nos prestations.',
            ],
            [
                'nom' => 'Compte & Profil',
                'description' => 'Aide sur la gestion de votre compte et profil utilisateur.',
            ],
            [
                'nom' => 'Paiement & Facturation',
                'description' => 'Questions sur les tarifs, factures et modes de paiement.',
            ],
            [
                'nom' => 'Technique & Support',
                'description' => 'Signaler un bug ou obtenir du support technique.',
            ],
            [
                'nom' => 'Entreprise & Infos',
                'description' => 'Informations générales sur ID Baali et nos services.',
            ],
        ];

        $questionsData = [
            'Réservation & Créneaux' => [
                [
                    'titre' => 'Comment réserver un créneau pour mon événement ?',
                    'contenu' => 'Pour réserver un créneau, connectez-vous à votre compte et allez dans la section "Réserver". Sélectionnez la durée souhaitée, choisissez un créneau disponible dans le calendrier, et remplissez les détails de votre réservation. Un code de confirmation vous sera envoyé par email.',
                ],
                [
                    'titre' => 'Peut-on modifier ou annuler une réservation après confirmation ?',
                    'contenu' => 'Oui, vous pouvez modifier ou annuler votre réservation jusqu\'à 48 heures avant la date prévue. Pour cela, accédez à votre historique de réservations et cliquez sur "Modifier" ou "Annuler".',
                ],
                [
                    'titre' => 'Les créneaux sont-ils disponibles les week-ends et jours fériés ?',
                    'contenu' => 'Nous proposons des créneaux du lundi au vendredi, de 8h à 18h. Les samedi, dimanche et jours fériés ne sont généralement pas disponibles, sauf pour certains événements spéciaux.',
                ],
                [
                    'titre' => 'Quelle est la durée minimale et maximale pour une réservation ?',
                    'contenu' => 'La durée minimale est de 30 minutes et la durée maximale de 3 heures. Vous pouvez choisir parmi les options suivantes : 30 min, 1h, 1h30, 2h, 2h30, ou 3h.',
                ],
            ],
            'Offres & Services' => [
                [
                    'titre' => 'Comment proposer une offre de service ?',
                    'contenu' => 'Connectez-vous à votre compte et allez dans la section "Offres". Cliquez sur "Proposer une offre" et remplissez les détails : titre, description, et prix (optionnel). Une fois publiée, votre offre sera visible à tous les utilisateurs.',
                ],
                [
                    'titre' => 'Quels types de prestations puis-je proposer sur ID Baali ?',
                    'contenu' => 'Vous pouvez proposer toute prestation professionnelle : création de sites web, design graphique, consulting, formation, rédaction, traduction, etc. Veuillez veiller à respecter nos conditions générales d\'utilisation.',
                ],
                [
                    'titre' => 'Combien de temps ma offre reste-t-elle visible ?',
                    'contenu' => 'Vos offres restent visibles indéfiniment jusqu\'à ce que vous les supprimiez vous-même ou qu\'elles soient modérées. Assurez-vous de garder vos offres à jour et pertinentes.',
                ],
                [
                    'titre' => 'Comment être sûr que ma prestation sera bien perçue ?',
                    'contenu' => 'Soyez clair et précis dans votre description. Listez vos points forts, donnez des exemples concrets, et soyez transparent sur le prix et les délais. Les clients apprécient la clarté et les avis positifs augmentent votre crédibilité.',
                ],
            ],
            'Compte & Profil' => [
                [
                    'titre' => 'Comment mettre à jour mon profil ?',
                    'contenu' => 'Allez dans "Utilisateur" (en haut à droite), cliquez sur "Modifier mon profil" et remplissez les champs que vous souhaitez mettre à jour : nom d\'utilisateur, pseudonyme, bio, photo, etc.',
                ],
                [
                    'titre' => 'Comment changer mon mot de passe ?',
                    'contenu' => 'Dans les paramètres de votre compte, allez dans la section "Sécurité" et cliquez sur "Changer le mot de passe". Entrez votre mot de passe actuel et le nouveau, puis confirmez.',
                ],
                [
                    'titre' => 'Comment supprimer mon compte ?',
                    'contenu' => 'Si vous souhaitez supprimer votre compte, allez dans "Paramètres du compte" et cliquez sur "Supprimer définitivement mon compte". Cette action est irréversible.',
                ],
            ],
            'Paiement & Facturation' => [
                [
                    'titre' => 'Quel est le coût pour proposer des offres sur ID Baali ?',
                    'contenu' => 'ID Baali est gratuit ! Vous pouvez proposer des offres sans frais. Cependant, une commission peut être appliquée si une transaction est finalisée (à confirmer avec les conditions).',
                ],
                [
                    'titre' => 'Quel est le prix pour réserver un créneau ?',
                    'contenu' => 'Les réservations de créneaux sont gratuites. Cependant, si la prestation elle-même est payante, le coût dépendra du service choisi.',
                ],
                [
                    'titre' => 'Comment puis-je recevoir une facture ?',
                    'contenu' => 'Toutes les factures sont disponibles dans votre historique de réservations et d\'achats. Vous pouvez les télécharger en PDF à tout moment.',
                ],
            ],
            'Technique & Support' => [
                [
                    'titre' => 'Je rencontre un bug sur le site. Comment le signaler ?',
                    'contenu' => 'Merci de nous aider à améliorer le site ! Vous pouvez signaler un bug en envoyant un email à support@idbaali.com avec une description détaillée et des captures d\'écran si possible.',
                ],
                [
                    'titre' => 'Je ne reçois pas mon email de confirmation. Que faire ?',
                    'contenu' => 'Vérifiez votre dossier "Spam" ou "Promotions". Si vous ne trouvez pas le mail, vous pouvez demander un renvoi en cliquant sur "Renvoyer l\'email" sur la page de connexion.',
                ],
                [
                    'titre' => 'Le site est lent. Comment puis-je améliorer mon expérience ?',
                    'contenu' => 'Essayez de vider le cache de votre navigateur ou utilisez une connexion internet différente. Si le problème persiste, contactez support@idbaali.com.',
                ],
            ],
            'Entreprise & Infos' => [
                [
                    'titre' => 'Qui est derrière ID Baali ?',
                    'contenu' => 'ID Baali est une plateforme créée pour connecter les professionnels et les clients qui cherchent des services de qualité. Nous sommes basés à Saint-Denis en France.',
                ],
                [
                    'titre' => 'Comment contacter ID Baali directement ?',
                    'contenu' => 'Vous pouvez nous contacter à support@idbaali.com ou appeler au numéro disponible sur notre site. Nos horaires sont du lundi au vendredi de 9h à 18h.',
                ],
                [
                    'titre' => 'ID Baali offre-t-il une garantie sur les services proposés ?',
                    'contenu' => 'ID Baali est une plateforme de mise en relation. Nous encourageons une communication claire entre les parties et offrons un support en cas de problème. Les conditions de garantie dépendent de chaque prestataire.',
                ],
            ],
        ];

        // Créer les catégories
        $categorieObjects = [];
        foreach ($categories as $index => $catData) {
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
        $output->writeln('<info>✓ Catégories créées</info>');

        // Récupérer les utilisateurs existants
        $users = $this->entityManager->getRepository('App\Entity\User')->findAll();
        if (empty($users)) {
            $output->writeln('<error>✗ Aucun utilisateur trouvé. Assurez-vous d\'avoir des utilisateurs en base.</error>');
            return Command::FAILURE;
        }

        // Créer les questions
        $questionCount = 0;
        foreach ($questionsData as $categoryName => $questions) {
            foreach ($questions as $questionData) {
                $user = $users[array_rand($users)];

                $question = new Question();
                $question->setTitre($questionData['titre']);
                $question->setContenu($questionData['contenu']);
                $question->setAuteur($user);
                $question->setCategorie($categorieObjects[$categoryName]);
                $question->setStatut(Question::STATUT_PUBLIEE);
                $question->setModeration(Question::MODERATION_APPROUVEE);

                $this->entityManager->persist($question);
                $questionCount++;
            }
        }

        $this->entityManager->flush();
        $output->writeln("<info>✓ {$questionCount} questions créées</info>");

        return Command::SUCCESS;
    }
}
