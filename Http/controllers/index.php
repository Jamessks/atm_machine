<?php

use Core\App;
use Http\models\Atm;
use Http\services\atm\AtmService;

$atm = App::resolve(AtmService::class);

// Loading the page always starts a fresh ATM.
$atm->reset();

view('index.view.php', [
    'heading' => 'ATM',
    'denominations' => Atm::NOTES,
]);
