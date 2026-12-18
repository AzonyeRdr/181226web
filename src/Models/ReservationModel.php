<?php
declare(strict_types=1);

namespace Bungalows\Models;

use PDO;

final class ReservationModel
{
    public function __construct(private PDO $db)
    {
    }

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
}
