<?php

declare(strict_types=1);

namespace Bungalows\Models;

use Bungalows\Models\BungalowModel;
use Bungalows\Dates;


use PDO;

final class ReservationModel
{
    public function __construct(private PDO $db) {}

    /** @return list<array<string, mixed>> */
    public function toutesAvecBungalow(): array
    {
        return $this->db->query(
            'SELECT r.*, b.nom AS bungalow
             FROM reservation r
             JOIN bungalow b ON b.id = r.id_bungalow
             ORDER BY r.arrivee, r.id'
        )->fetchAll();
    }

    public function trouverParId(int $id): ?array
    {
        $requete = $this->db->prepare('SELECT * FROM reservation WHERE id = :id');
        $requete->execute(['id' => $id]);
        $reservation = $requete->fetch();

        return $reservation ?: null;
    }

    public function pourcentagePenalite(int $joursAvantArrivee, bool $hauteSaison): int
    {
        if ($joursAvantArrivee < 0) {
            return 100;
        }

        if ($hauteSaison) {
            return match (true) {
                $joursAvantArrivee >= 28 => 0,
                $joursAvantArrivee >= 14 => 30,
                $joursAvantArrivee >= 4 => 70,
                default => 100,
            };
        }

        return match (true) {
            $joursAvantArrivee >= 14 => 0,
            $joursAvantArrivee >= 7 => 30,
            $joursAvantArrivee >= 2 => 70,
            default => 100,
        };
    }

    /** @return array{penalite: int, remboursement: int, reste_du: int} */
    public function calculerMontantsAnnulation(int $net, int $verse, int $pourcentage): array
    {
        $penalite = intdiv($net * $pourcentage + 50, 100);

        return [
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }

    public function enregistrerAnnulation(int $id, string $jour, int $penalite, int $remboursement): bool
    {
        $requete = $this->db->prepare(
            "UPDATE reservation
             SET statut = 'ANNULEE', penalite = :penalite,
                 remboursement = :remboursement, annulee_le = :jour
             WHERE id = :id AND statut = 'CONFIRMEE' AND depart > :jour"
        );
        $requete->execute([
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'jour' => $jour,
            'id' => $id,
        ]);

        return $requete->rowCount() === 1;
    }

    public function estDisponible(
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $reservationIgnoree = null
    ): bool {
        $requete = $this->db->prepare(
            "SELECT arrivee AS debut, depart AS fin, id AS reservation_id
             FROM reservation
             WHERE id_bungalow = :id_reservation
               AND statut = 'CONFIRMEE'
             UNION ALL
             SELECT debut, fin, NULL AS reservation_id
             FROM fermeture
             WHERE id_bungalow = :id_fermeture"
        );
        $requete->execute([
            'id_reservation' => $idBungalow,
            'id_fermeture' => $idBungalow,
        ]);

        foreach ($requete->fetchAll() as $periode) {
            if (
                $reservationIgnoree !== null
                && $periode['reservation_id'] !== null
                && (int) $periode['reservation_id'] === $reservationIgnoree
            ) {
                continue;
            }

            if ($arrivee < $periode['fin'] && $depart > $periode['debut']) {
                return false;
            }
        }

        return true;
    }

    public function nombreSejoursTermines(string $email, string $jour): int
    {
        $requete = $this->db->prepare(
            "SELECT COUNT(*)
             FROM reservation
             WHERE statut = 'CONFIRMEE'
               AND depart <= :jour
               AND lower(trim(email)) = lower(trim(:email))"
        );
        $requete->execute([
            'jour' => $jour,
            'email' => $email,
        ]);

        return (int) $requete->fetchColumn();
    }

    function verifierCapacite(int $idBungalow, int $adultes, int $enfants): bool
    {
        $B = new BungalowModel($this->db);
        $Bungalow = $B->trouverParId($idBungalow);
        $capaciteRequis = $adultes + $enfants / 2;
        $resulte = ceil($capaciteRequis);
        if ($Bungalow["capacite"] < $capaciteRequis) {
            return false;
        }
        return true;
    }

    public function verifierSejour(int $adultes, string $arrivee, string $depart): array
    {
        $erreurs = [];

        if ($adultes < 1) {
            $erreurs[] = 'Le séjour doit compter au moins un adulte.';
        }

        $dateArrivee = \Bungalows\Dates::lire($arrivee);
        $dateDepart = \Bungalows\Dates::lire($depart);

        if ($dateArrivee === null || $dateDepart === null) {
            $erreurs[] = 'Les dates du séjour sont invalides.';
        } elseif ($dateDepart <= $dateArrivee) {
            $erreurs[] = 'Le départ doit être après l’arrivée.';
        } elseif (\Bungalows\Dates::ecartJours($arrivee, $depart) > 30) {
            $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits.';
        }

        return $erreurs;
    }
}
