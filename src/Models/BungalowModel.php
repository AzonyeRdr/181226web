<?php
declare(strict_types=1);

namespace Bungalows\Models;

use PDO;

final class BungalowModel
{
    public function __construct(private PDO $db)
    {
    }

    /** @return list<array<string, mixed>> */
    public function tous(): array
    {
        return $this->db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll();
    }

    public function trouverParId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM bungalow WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $bungalow = $stmt->fetch();
        return $bungalow ?: null;
    }
}
