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
}
