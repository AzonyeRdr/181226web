<?php
declare(strict_types=1);

namespace Bungalows\Models;

use Bungalows\Dates;
use PDO;

final class SaisonModel
{
    /** @var list<array{nom: string, debut_mmdd: string, fin_mmdd: string, pourcentage: int}>|null */
    private ?array $saisons = null;

    public function __construct(private PDO $db)
    {
    }

    public function pourcentagePourNuit(string $date): int
    {
        if (Dates::lire($date) === null) {
            throw new \InvalidArgumentException('Date de nuit invalide.');
        }

        if ($this->saisons === null) {
            $this->saisons = $this->db->query(
                'SELECT nom, debut_mmdd, fin_mmdd, pourcentage FROM saison ORDER BY id'
            )->fetchAll(PDO::FETCH_ASSOC);
        }

        $moisJour = substr($date, 5);

        foreach ($this->saisons as $saison) {
            $debut = $saison['debut_mmdd'];
            $fin = $saison['fin_mmdd'];
            $correspond = $debut <= $fin
                ? ($moisJour >= $debut && $moisJour <= $fin)
                : ($moisJour >= $debut || $moisJour <= $fin);

            if ($correspond) {
                return (int) $saison['pourcentage'];
            }
        }

        return 100;
    }

    public function nuitEnHauteSaison(string $date): bool
    {
        if (Dates::lire($date) === null) {
            throw new \InvalidArgumentException('Date de nuit invalide.');
        }

        if ($this->saisons === null) {
            $this->saisons = $this->db->query(
                'SELECT nom, debut_mmdd, fin_mmdd, pourcentage FROM saison ORDER BY id'
            )->fetchAll(PDO::FETCH_ASSOC);
        }

        $moisJour = substr($date, 5);
        foreach ($this->saisons as $saison) {
            if (strtolower($saison['nom']) !== 'haute') {
                continue;
            }

            $debut = $saison['debut_mmdd'];
            $fin = $saison['fin_mmdd'];
            if ($debut <= $fin
                ? ($moisJour >= $debut && $moisJour <= $fin)
                : ($moisJour >= $debut || $moisJour <= $fin)) {
                return true;
            }
        }

        return false;
    }
}
