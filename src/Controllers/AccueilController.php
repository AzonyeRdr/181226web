<?php

declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\Models\BungalowModel;
use Bungalows\Models\ReservationModel;
use Flight;

final class AccueilController
{
    public function __construct(
        private BungalowModel $bungalows,
        private ReservationModel $reservations
    ) {}

    /**
     * Affiche la page. Variables transmises à la vue (toutes facultatives) :
     *   saisie    : tableau des champs du formulaire, pour les réafficher
     *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
     *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
     *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
     */
    public function index(): void
    {
        $this->afficher();
    }

    public function afficher(array $extra = []): void
    {
        Flight::render('accueil', $extra + [
            'bungalows' => $this->bungalows->tous(),
            'reservations' => $this->reservations->toutesAvecBungalow(),
            'jour' => $this->jourDuFormulaire(),
            'saisie' => [],
            'resultat' => null,
            'message' => null,
        ]);
    }

    /** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
    private function jourDuFormulaire(): string
    {
        $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
        return $jour !== '' ? $jour : date('Y-m-d');
    }

    public function devis(): void
    {
        require_once dirname(__DIR__) . '/Controllers/CalculDevisController.php';

        $saisie = $this->demande();
        $jour = $this->jourDuFormulaire();
        $bungalow = $this->bungalows->trouverParId($saisie['id_bungalow']);

        $resultat = calculerDevis(
            $saisie,
            $jour,
            (int) ($bungalow['prix_base'] ?? 0)
        );

        $this->afficher([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => $resultat,
        ]);
    }
}
