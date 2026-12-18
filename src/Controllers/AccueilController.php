<?php
declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\Models\BungalowModel;
use Bungalows\Models\ReservationModel;
use Bungalows\Models\SaisonModel;
use Bungalows\Dates;
use Flight;

final class AccueilController
{
    public function __construct(
        private BungalowModel $bungalows,
        private ReservationModel $reservations,
        private SaisonModel $saisons
    ) {
    }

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

    public function annuler(string $id): void
    {
        $jour = $this->jourDuFormulaire();
        $reservation = ctype_digit($id) ? $this->reservations->trouverParId((int) $id) : null;

        if ($reservation === null) {
            $message = ['type' => 'erreur', 'texte' => 'Réservation inconnue.'];
        } elseif ($reservation['statut'] !== 'CONFIRMEE') {
            $message = ['type' => 'erreur', 'texte' => 'Cette réservation est déjà annulée.'];
        } elseif (Dates::lire($jour) === null) {
            $message = ['type' => 'erreur', 'texte' => 'La date d’annulation est invalide.'];
        } elseif ($jour >= $reservation['depart']) {
            $message = ['type' => 'erreur', 'texte' => 'Le séjour est terminé ou déjà commencé.'];
        } else {
            $joursAvantArrivee = Dates::ecartJours($jour, $reservation['arrivee']);
            $hauteSaison = $this->saisons->nuitEnHauteSaison($reservation['arrivee']);
            $pourcentage = $this->reservations->pourcentagePenalite($joursAvantArrivee, $hauteSaison);
            $montants = $this->reservations->calculerMontantsAnnulation(
                (int) $reservation['net'],
                (int) $reservation['verse'],
                $pourcentage
            );

            if ($this->reservations->enregistrerAnnulation(
                (int) $reservation['id'],
                $jour,
                $montants['penalite'],
                $montants['remboursement']
            )) {
                $message = [
                    'type' => 'ok',
                    'texte' => sprintf(
                        'Annulation enregistrée. Pénalité : %s Ar ; remboursement : %s Ar ; reste dû : %s Ar.',
                        number_format($montants['penalite'], 0, ',', ' '),
                        number_format($montants['remboursement'], 0, ',', ' '),
                        number_format($montants['reste_du'], 0, ',', ' ')
                    ),
                ];
            } else {
                $message = ['type' => 'erreur', 'texte' => 'La réservation ne peut plus être annulée.'];
            }
        }

        $this->afficher(['jour' => $jour, 'message' => $message]);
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
}
