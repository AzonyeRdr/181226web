<?php
declare(strict_types=1);

function dateValide(string $date): ?DateTimeImmutable
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $erreurs = DateTimeImmutable::getLastErrors();

    if (
        $d === false
        || ($erreurs !== false && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0))
        || $d->format('Y-m-d') !== $date
    ) {
        return null;
    }

    return $d;
}

function calculerDevis(array $saisie, string $jour, int $prixParNuit): array
{
    $erreurs = [];
    $arrivee = dateValide($saisie['arrivee'] ?? '');
    $depart = dateValide($saisie['depart'] ?? '');
    $dateDuJour = dateValide($jour);

    if ($dateDuJour === null) {
        $erreurs[] = 'La date du jour est invalide.';
    }
    if ($arrivee === null) {
        $erreurs[] = 'La date d’arrivée est invalide.';
    } elseif ($dateDuJour !== null && $arrivee < $dateDuJour) {
        $erreurs[] = 'La date d’arrivée ne peut pas être dans le passé.';
    }
    if ($depart === null) {
        $erreurs[] = 'La date de départ est invalide.';
    }
    if ($arrivee !== null && $depart !== null && $depart <= $arrivee) {
        $erreurs[] = 'La date de départ doit être après la date d’arrivée.';
    }

    if ($erreurs !== []) {
        return ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false];
    }

    $nuits = (int) $arrivee->diff($depart)->days;
    $total = $nuits * $prixParNuit;
    $detail = [];

    for ($i = 0; $i < $nuits; $i++) {
        $nuit = $arrivee->modify("+$i days")->format('Y-m-d');
        $detail[] = [$nuit, $prixParNuit];
    }

    return [
        'erreurs' => [],
        'lignes' => [
            ['Nombre de nuits', $nuits],
            ['Prix par nuit', $prixParNuit],
            ['Total', $total],
        ],
        'detail' => $detail,
        'reservable' => true,
    ];
}
