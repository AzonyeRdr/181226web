<?php
declare(strict_types=1);

use Bungalows\Controllers\AccueilController;
use Bungalows\Controllers\CalculDevisController;
use Bungalows\Base;
use Bungalows\Models\BungalowModel;
use Bungalows\Models\ReservationModel;
use Bungalows\Models\SaisonModel;

$db = Base::ouvrir();
$bungalows = new BungalowModel($db);
$reservations = new ReservationModel($db);
$saisons = new SaisonModel($db);

$accueil = new AccueilController(
    $bungalows,
    $reservations,
    $saisons
);

$calculDevis = new CalculDevisController(
    $bungalows,
    $reservations,
    $saisons
);

Flight::route('GET /', [$accueil, 'index']);
Flight::route('POST /devis', [$calculDevis, 'calculer']);
Flight::route('POST /reserver', [$calculDevis, 'reserver']);
Flight::route('POST /annuler/@id', [$accueil, 'annuler']);
