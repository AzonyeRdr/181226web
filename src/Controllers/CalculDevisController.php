<?php

declare(strict_types=1);

namespace Bungalows\Controllers;

use Bungalows\Dates;
use Bungalows\Models\BungalowModel;
use Bungalows\Models\ReservationModel;
use Bungalows\Models\SaisonModel;
use InvalidArgumentException;

use Flight;

final class CalculDevisController
{
    public function __construct(
        private BungalowModel $bungalows,
        private ReservationModel $reservations,
        private SaisonModel $saisons,
    ) {}

    public function calculer(): void
    {
        $saisie = $this->demande();
        $resultat = $this->calculerResultat($saisie);
        $jour = $this->jourDuFormulaire();

        $this->rendre($saisie, $resultat, $jour);
    }

    public function reserver(): void
    {
        $saisie = $this->demande();
        $jour = $this->jourDuFormulaire();
        $resultat = $this->calculerResultat($saisie);
        $message = null;

        if ($resultat['erreurs'] === []) {
            $montants = $resultat['montants'];
            $id = $this->reservations->reserverSiDisponible(
                $saisie['id_bungalow'],
                $saisie['nom_client'],
                $saisie['email'],
                $saisie['arrivee'],
                $saisie['depart'],
                $saisie['adultes'],
                $saisie['enfants'],
                $montants['net'],
                $montants['taxe'],
                $montants['acompte'],
                $jour
            );

            if ($id === null) {
                $resultat['erreurs'][] = 'Le bungalow vient d’être réservé par un autre client. Veuillez choisir d’autres dates.';
            } else {
                $message = [
                    'type' => 'ok',
                    'texte' => sprintf('Réservation n°%d enregistrée. Acompte versé : %s Ar.', $id, number_format($montants['acompte'], 0, ',', ' ')),
                ];
            }
        }

        $resultat['reservable'] = false;
        $this->rendre($saisie, $resultat, $jour, $message);
    }

    private function rendre(array $saisie, array $resultat, string $jour, ?array $message = null): void
    {
        Flight::render('accueil', [
            'bungalows' => $this->bungalows->tous(),
            'reservations' => $this->reservations->toutesAvecBungalow(),
            'jour' => $jour,
            'saisie' => $saisie,
            'resultat' => $resultat,
            'message' => $message,
        ]);
    }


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

        $jourValide = Dates::lire($this->jourDuFormulaire());
        if ($jourValide === null) {
            $erreurs[] = 'La date de simulation est invalide.';
            return $this->resultat($erreurs, $lignes, $detail);
        }
        if ($arrivee < $jourValide) {
            $erreurs[] = "La date d'arrivee ne peut pas etre dans le passe.";
            return $this->resultat($erreurs, $lignes, $detail);
        }

        $bungalow = $this->bungalows->trouverParId((int) $saisie['id_bungalow']);
        if ($bungalow === null) {
            $erreurs[] = 'Le bungalow sélectionné n’existe pas.';
            return $this->resultat($erreurs, $lignes, $detail);
        }

        $erreursDemande = $this->reservations->verifierSejour(
            (int) $saisie['adultes'],
            (string) $saisie['arrivee'],
            (string) $saisie['depart']
        );
        $adultes = (int) $saisie['adultes'];
        $enfants = (int) $saisie['enfants'];

        if ($enfants < 0) {
            $erreursDemande[] = "Le nombre d'enfants ne peut pas etre negatif.";
        }
        if ($adultes >= 0 && $enfants >= 0
            && !$this->reservations->verifierCapacite((int) $saisie['id_bungalow'], $adultes, $enfants)) {
            $erreursDemande[] = 'La capacite du bungalow est depassee.';
        }
        if ($erreursDemande !== []) {
            return $this->resultat($erreursDemande, $lignes, $detail);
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
        $nuitsMinimum = $this->saisons->nombreNuitsMinimum(
            (string) $saisie['arrivee'],
            (string) $saisie['depart']
        );

        if ($nombreNuits < $nuitsMinimum) {
            $erreurs[] = sprintf(
                'Le séjour doit durer au moins %d nuits pour cette période.',
                $nuitsMinimum
            );
        }

        if ($erreurs !== []) {
            return $this->resultat($erreurs, $lignes, $detail);
        }

        $prixParNuit = (int) $bungalow['prix_base'];
        $sousTotal = 0;
        foreach (Dates::nuits((string) $saisie['arrivee'], (string) $saisie['depart']) as $nuit) {
            $prixNuit = $this->saisons->prixPourNuit($prixParNuit, $nuit);
            $sousTotal += $prixNuit;
            $detail[] = [$nuit, $prixNuit];
        }
        $remiseDuree = $this->remiseLongueDuree($nombreNuits, $sousTotal);
        $nombreSejoursTermines = $this->reservations->nombreSejoursTermines(
            (string) $saisie['email'],
            $this->jourDuFormulaire()
        );
        $remiseFidelitePourcentage = $this->remiseFidelitePourcentage(
            $nombreSejoursTermines,
            $this->contientHauteSaison((string) $saisie['arrivee'], (string) $saisie['depart'])
        );

        if ($remiseDuree['pourcentage'] >= $remiseFidelitePourcentage) {
            $typeRemise = $remiseDuree['pourcentage'] > 0 ? 'longue durée' : 'aucune';
            $pourcentageRemise = $remiseDuree['pourcentage'];
            $montantRemise = $remiseDuree['montant'];
        } else {
            $typeRemise = 'fidélité';
            $pourcentageRemise = $remiseFidelitePourcentage;
            $montantRemise = $this->arrondirPourcentage($sousTotal, $pourcentageRemise);
        }

        $net = $sousTotal - $montantRemise;
        $taxeSejour = 2000 * max(0, (int) $saisie['adultes']) * min(7, $nombreNuits);
        $total = $net + $taxeSejour;
        $jour = $jourValide->format('Y-m-d');
        $acompte = $this->calculerAcompte($net, Dates::ecartJours($jour, (string) $saisie['arrivee']));

        $lignes[] = ['Nombre de nuits', $nombreNuits];
        $lignes[] = ['Sous-total selon les saisons', $sousTotal];
        $lignes[] = [
            sprintf('Remise %s (%d %%)', $typeRemise, $pourcentageRemise),
            -$montantRemise,
        ];
        $lignes[] = ['Net après remise', $net];
        $lignes[] = ['Acompte à verser en ligne', $acompte];
        $lignes[] = ['Taxe de séjour (à payer sur place)', $taxeSejour];
        $lignes[] = ['Total (net + taxe)', $total];

        for ($nuit = 0; $nuit < $nombreNuits; $nuit++) {
            $dateNuit = Dates::ajouter((string) $saisie['arrivee'], $nuit);
            $detail[] = [$dateNuit, $prixParNuit];
        }

        return $this->resultat($erreurs, $lignes, $detail, $disponible, [
            'net' => $net,
            'taxe' => $taxeSejour,
            'acompte' => $acompte,
        ]);
    }

    private function calculerAcompte(int $net, int $joursAvantArrivee): int
    {
        if ($joursAvantArrivee < 7) {
            return $net;
        }

        $acompteArrondiAuMillier = intdiv($net * 3 + 9999, 10000) * 1000;

        return min($net, $acompteArrondiAuMillier);
    }

    private function remiseFidelitePourcentage(int $nombreSejoursTermines, bool $contientHauteSaison): int
    {
        if ($contientHauteSaison) {
            return 0;
        }

        return match (true) {
            $nombreSejoursTermines >= 5 => 8,
            $nombreSejoursTermines >= 2 => 5,
            default => 0,
        };
    }

    private function contientHauteSaison(string $arrivee, string $depart): bool
    {
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            if ($this->saisons->nuitEnHauteSaison($nuit)) {
                return true;
            }
        }

        return false;
    }

    private function arrondirPourcentage(int $montant, int $pourcentage): int
    {
        return intdiv($montant, 100) * $pourcentage
            + intdiv(($montant % 100) * $pourcentage + 50, 100);
    }

    /** @param list<string> $erreurs
     *  @param list<array{string, int|string}> $lignes
     *  @param list<array{string, int}> $detail
     */
    private function resultat(
        array $erreurs,
        array $lignes,
        array $detail,
        bool $reservable = false,
        array $montants = ['net' => 0, 'taxe' => 0, 'acompte' => 0]
    ): array
    {
        return [
            'erreurs' => $erreurs,
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => $reservable && $erreurs === [],
            'montants' => $montants,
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
