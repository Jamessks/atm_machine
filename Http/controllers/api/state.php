<?php

use Core\App;
use Core\Response;
use Http\services\atm\AtmService;
use Http\models\api\Response as ApiResponse;

$atm = App::resolve(AtmService::class);

(new ApiResponse)->send2xx(Response::OK, 'ATM state.', $atm->state());
