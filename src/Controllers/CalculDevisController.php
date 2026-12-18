<?php
declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\Dates;
use Bungalows\Models\BungalowModel;
use Bungalows\Models\ReservationModel;
use invalidArgumentException;

use Flight;

final class CalculDevisController
{
    public function __construct(
        private BungalowModel $bungalows,
        private ReservationModel $reservations,
    ) {
    }

    public function calculer(): void
    {
        $saisie = $this->demande();
        $resultat = $this->calculerResultat($saisie);
        $jour = $this->jourDuFormulaire();

        Flight::render('accueil', [
            'bungalows' => $this->bungalows->tous(),
            'reservations' => $this->reservations->toutesAvecBungalow(),
            'jour' => $jour,
            'saisie' => $saisie,
            'resultat' => $resultat,
            'message' => null,
        ]);
    }

    /** @param array<string, int|string> $saisie
     *  @return array{erreurs: list<string>, lignes: list<array{string, int|string}>, detail: list<array{string, int}>, reservable: bool}
     */
    private function calculerResultat(array $saisie): array
    {
        $erreurs = [];
        $lignes = [];
        $detail = [];

        $arrivee = Dates::lire((string) $saisie['arrivee']);
        $depart = Dates::lire((string) $saisie['depart']);

        if ($arrivee === null || $depart === null) {
            $erreurs[] = 'Les dates d’arrivée et de départ doivent être valides.';
            return $this->resultat($erreurs, $lignes, $detail);
        }

        if ($depart <= $arrivee) {
            $erreurs[] = 'La date de départ doit être après la date d’arrivée.';
            return $this->resultat($erreurs, $lignes, $detail);
        }

        $bungalow = $this->bungalows->trouverParId((int) $saisie['id_bungalow']);
        if ($bungalow === null) {
            $erreurs[] = 'Le bungalow sélectionné n’existe pas.';
            return $this->resultat($erreurs, $lignes, $detail);
        }

        $disponible = $this->reservations->estDisponible(
            (int) $saisie['id_bungalow'],
            (string) $saisie['arrivee'],
            (string) $saisie['depart']
        );

        if (!$disponible) {
            $erreurs[] = 'Le bungalow est indisponible sur cette période (réservation confirmée ou fermeture).';
        } else {
            $lignes[] = ['Disponibilité', 'Le bungalow est libre pour les dates demandées.'];
        }

        $nombreNuits = Dates::ecartJours((string) $saisie['arrivee'], (string) $saisie['depart']);
        $prixParNuit = (int) $bungalow['prix_base'];
        $sousTotal = $nombreNuits * $prixParNuit;
        $remise = $this->remiseLongueDuree($nombreNuits, $sousTotal);
        $net = $sousTotal - $remise['montant'];

        $lignes[] = ['Nombre de nuits', $nombreNuits];
        $lignes[] = ['Sous-total au tarif de base', $sousTotal];
        $lignes[] = [
            sprintf('Remise longue durée (%d %%)', $remise['pourcentage']),
            -$remise['montant'],
        ];
        $lignes[] = ['Net après remise longue durée', $net];

        for ($nuit = 0; $nuit < $nombreNuits; $nuit++) {
            $dateNuit = Dates::ajouter((string) $saisie['arrivee'], $nuit);
            $detail[] = [$dateNuit, $prixParNuit];
        }

        return $this->resultat($erreurs, $lignes, $detail);
    }

    /** @param list<string> $erreurs
     *  @param list<array{string, int|string}> $lignes
     *  @param list<array{string, int}> $detail
     */
    private function resultat(array $erreurs, array $lignes, array $detail): array
    {
        return [
            'erreurs' => $erreurs,
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => false,
        ];
    }

    /** @return array{id_bungalow: int, nom_client: string, email: string, arrivee: string, depart: string, adultes: int, enfants: int} */
    private function demande(): array
    {
        $donnees = Flight::request()->data;

        return [
            'id_bungalow' => (int) $donnees->id_bungalow,
            'nom_client' => trim((string) $donnees->nom_client),
            'email' => trim((string) $donnees->email),
            'arrivee' => (string) $donnees->arrivee,
            'depart' => (string) $donnees->depart,
            'adultes' => (int) $donnees->adultes,
            'enfants' => (int) $donnees->enfants,
        ];
    }

    private function jourDuFormulaire(): string
    {
        $requete = Flight::request();
        $jour = (string) ($requete->data->jour ?: $requete->query->jour);

        return $jour !== '' ? $jour : date('Y-m-d');
    }

    /** @return array{type: string, pourcentage: int, montant: int} */
    private function remiseLongueDuree(int $nombreNuits, int $sousTotal): array
    {
        if ($nombreNuits < 0 || $sousTotal < 0) {
            throw new InvalidArgumentException('Le nombre de nuits et le sous-total doivent être positifs ou nuls.');
        }

        $pourcentage = match (true) {
            $nombreNuits >= 14 => 15,
            $nombreNuits >= 7 => 10,
            default => 0,
        };

        $montant = intdiv($sousTotal, 100) * $pourcentage
            + intdiv(($sousTotal % 100) * $pourcentage + 50, 100);

        return [
            'type' => $pourcentage > 0 ? 'longue durée' : 'aucune',
            'pourcentage' => $pourcentage,
            'montant' => $montant,
        ];
    }
}
