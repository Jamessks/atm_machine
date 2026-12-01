<?php

use Core\App;
use Core\Container;
use Http\services\atm\AtmService;
use Http\services\dispense\BacktrackingDispenseStrategy;

$container = new Container();

$container->bind(AtmService::class, function () {
    return new AtmService(new BacktrackingDispenseStrategy());
});

App::setContainer($container);
