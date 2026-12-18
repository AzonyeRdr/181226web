<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

Flight::set('flight.views.path', __DIR__ . '/views');

require __DIR__ . '/routes.php';

Flight::start();
