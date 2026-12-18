<?php
use Bungalows\Models\BungalowModel;
function calculerDevis(array $saisie) : array
{
    $erreurs = [];
    $lignes = [];
    $detail = [];
    $reservable = false;

    if (empty($saisie['id_bungalow'])) {
        $erreurs[] = 'Veuillez sélectionner un bungalow.';
    }
    if (empty($saisie['nom_client'])) {
        $erreurs[] = 'Veuillez saisir votre nom.';
    }
    if (empty($saisie['email'])) {
        $erreurs[] = 'Veuillez saisir votre email.';
    }
    if (empty($saisie['arrivee'])) {
        $erreurs[] = 'Veuillez saisir la date d\'arrivée.';
    }
    if (empty($saisie['depart'])) {
        $erreurs[] = 'Veuillez saisir la date de départ.';
    }

    if (!verifierDate($saisie['arrivee'])) {
        $erreurs[] = 'La date d\'arrivée est invalide.';
    }
    if (!verifierDate($saisie['depart'])) {
        $erreurs[] = 'La date de départ est invalide.';
    }
    if (!verifierEcartDates($saisie['arrivee'], $saisie['depart'])) {
        $erreurs[] = 'La date de départ doit être après la date d\'arrivée.';
    }

    if (empty($erreurs)) {
        $nbNuits = (strtotime($saisie['depart']) - strtotime($saisie['arrivee'])) / 86400;
        $bungalowModel = new BungalowModel($GLOBALS['db']);
        $prixParNuit = $bungalowModel->trouverParId((int)$saisie['id_bungalow'])['prix_base'] ?? 0;
        $total = $nbNuits * $prixParNuit;

        $lignes[] = ['Nombre de nuits', $nbNuits];
        $lignes[] = ['Prix par nuit', number_format($prixParNuit, 0, ',', ' ') . ' Ar'];
        $lignes[] = ['Total', number_format($total, 0, ',', ' ') . ' Ar'];

        // Détail par nuit
        for ($i = 0; $i < $nbNuits; $i++) {
            $dateNuit = date('Y-m-d', strtotime("+$i days", strtotime($saisie['arrivee'])));
            $detail[] = [$dateNuit, number_format($prixParNuit, 0, ',', ' ') . ' Ar'];
        }

        // Vérification de la disponibilité fictive
        $reservable = estDisponible($saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart']);
    }

    return [
        'erreurs' => $erreurs,
        'lignes' => $lignes,
        'detail' => $detail,
        'reservable' => $reservable,
    ];

    function verifierDate(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }

    function verifierEcartDates(string $arrivee, string $depart): bool
    {
        $dateArrivee = DateTime::createFromFormat('Y-m-d', $arrivee);
        $dateDepart = DateTime::createFromFormat('Y-m-d', $depart);
        return $dateArrivee && $dateDepart && $dateArrivee < $dateDepart;
    }


    function remiseLongueDuree(int $nombreNuits, int $sousTotal): array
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
?>