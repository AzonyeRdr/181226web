<?php
declare(strict_types=1);

use Bungalows\Controllers\AccueilController;
use Bungalows\Controllers\CalculDevisController;
use Bungalows\Base;
use Bungalows\Models\BungalowModel;
use Bungalows\Models\ReservationModel;

$db = Base::ouvrir();
$bungalows = new BungalowModel($db);
$reservations = new ReservationModel($db);

$accueil = new AccueilController(
    $bungalows,
    $reservations
);

$calculDevis = new CalculDevisController(
    $bungalows,
    $reservations
);

Flight::route('GET /', [$accueil, 'index']);
Flight::route('POST /devis', [$calculDevis, 'calculer']);

// À ajouter selon tp-etudiant.md :
// POST /reserver
// POST /annuler/@id
