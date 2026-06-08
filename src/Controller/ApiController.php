<?php

namespace App\Controller;

use App\Repository\CreneauRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ApiController extends AbstractController
{
    #[Route('/api/creneaux-disponibles', name: 'api_creneaux_disponibles', methods: ['GET'])]
    public function creneauxDisponibles(Request $request, CreneauRepository $creneauRepository): JsonResponse
    {
        $duree = (int) $request->query->get('duree', 60);
        $allowedDurees = [30, 60, 90, 120, 150, 180];

        if (!in_array($duree, $allowedDurees, true)) {
            return $this->json(['error' => 'Durée invalide'], 400);
        }

        $now = new \DateTime();
        $maxDate = (clone $now)->modify('+3 months');

        $creneaux = $creneauRepository->findDisponibles($now, $maxDate, $duree);

        $data = [];
        foreach ($creneaux as $creneau) {
            $horaire = $creneau->getHoraire();
            $hour = (int) $horaire->format('H');
            $minute = (int) $horaire->format('i');
            $startMinutes = $hour * 60 + $minute;
            $endMinutes = $startMinutes + $creneau->getDuree();

            if ($startMinutes < 8 * 60 || $endMinutes > 18 * 60) {
                continue;
            }

            $dayOfWeek = (int) $horaire->format('N');
            if ($dayOfWeek >= 6) {
                continue;
            }

            $data[] = [
                'id' => $creneau->getId(),
                'horaire' => $horaire->format(\DateTimeInterface::ATOM),
                'duree' => $creneau->getDuree(),
                'label' => $horaire->format('d/m/Y') . ' à ' . $horaire->format('H:i'),
            ];
        }

        return $this->json($data);
    }
}
