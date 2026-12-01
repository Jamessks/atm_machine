<?php

use Http\services\atm\AtmService;
use Http\services\dispense\BacktrackingDispenseStrategy;

function atmService()
{
    return new AtmService(new BacktrackingDispenseStrategy());
}
