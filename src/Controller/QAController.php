<?php

namespace App\Controller;

use App\Entity\Question;
use App\Entity\Reponse;
use App\Entity\User;
use App\Repository\QuestionRepository;
use App\Repository\ReponseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/faq', name: 'app_admin_faq_')]
final class QAController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(QuestionRepository $questionRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $questionsEnAttente = $questionRepository->findEnAttenteModerations();

        return $this->render('admin/faq/index.html.twig', [
            'questionsEnAttente' => $questionsEnAttente,
        ]);
    }

    #[Route('/question/{id}/approuver', name: 'approuver_question', methods: ['POST'])]
    public function approuverQuestion(
        Question $question,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $question->setModeration(Question::MODERATION_APPROUVEE);
        $entityManager->flush();

        $this->addFlash('success', 'Question approuvée.');

        return $this->redirectToRoute('app_admin_faq_index');
    }

    #[Route('/question/{id}/rejeter', name: 'rejeter_question', methods: ['POST'])]
    public function rejeterQuestion(
        Question $question,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $question->setModeration(Question::MODERATION_REJETEE);
        $entityManager->flush();

        $this->addFlash('success', 'Question rejetée.');

        return $this->redirectToRoute('app_admin_faq_index');
    }

    #[Route('/question/{id}/reponse', name: 'ajouter_reponse', methods: ['POST'])]
    public function ajouterReponse(
        int $id,
        Request $request,
        QuestionRepository $questionRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $user = $this->getUser();

        $question = $questionRepository->find($id);
        if (!$question) {
            throw $this->createNotFoundException('Question non trouvée.');
        }

        $contenu = trim((string) $request->request->get('contenu', ''));
        $errors = [];

        if (strlen($contenu) < 20) {
            $errors[] = 'La réponse doit contenir au minimum 20 caractères.';
        }

        if (empty($errors) && $user instanceof User) {
            $reponse = new Reponse();
            $reponse->setQuestion($question);
            $reponse->setAuteur($user);
            $reponse->setContenu($contenu);

            $entityManager->persist($reponse);
            $entityManager->flush();

            $this->addFlash('success', 'Réponse ajoutée avec succès.');
        }

        foreach ($errors as $error) {
            $this->addFlash('error', $error);
        }

        return $this->redirectToRoute('app_faq');
    }
}
