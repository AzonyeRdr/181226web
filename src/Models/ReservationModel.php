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
