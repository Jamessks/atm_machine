<?php

use Core\App;
use Core\Response;
use Http\Forms\InitialiseForm;
use Http\services\atm\AtmService;
use Http\exceptions\AtmAlreadyInitialised;
use Http\models\api\Response as ApiResponse;

$atm = App::resolve(AtmService::class);

if (!is_array($data = jsonBody())) {
    (new ApiResponse)->send4xx(Response::BAD_REQUEST, 'Request body is not valid JSON.', $atm->state());
}

$form = new InitialiseForm($data);

if ($form->failed()) {
    (new ApiResponse)->send4xx(Response::BAD_REQUEST, $form->errors()['notes'], $atm->state());
}

try {
    $atm->initialise($form->counts());
} catch (AtmAlreadyInitialised $e) {
    (new ApiResponse)->send4xx(Response::CONFLICT, $e->getMessage(), $atm->state());
} catch (InvalidArgumentException $e) {
    (new ApiResponse)->send4xx(Response::UNPROCESSABLE, $e->getMessage(), $atm->state());
}

(new ApiResponse)->send2xx(Response::OK, 'ATM initialised.', $atm->state());
