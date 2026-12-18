<?php
declare(strict_types=1);

use Bungalows\Controllers\AccueilController;
use Bungalows\Base;
use Bungalows\Models\BungalowModel;
use Bungalows\Models\ReservationModel;

$db = Base::ouvrir();
$accueil = new AccueilController(
    new BungalowModel($db),
    new ReservationModel($db)
);

Flight::route('GET /', [$accueil, 'index']);
Flight::route('POST /devis', [$accueil, 'verifierDisponibilite']);

// À ajouter selon tp-etudiant.md :
// POST /reserver
// POST /annuler/@id
