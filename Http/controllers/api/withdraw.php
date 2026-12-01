<?php

use Core\App;
use Core\Response;
use Http\Forms\WithdrawForm;
use Http\services\atm\AtmService;
use Http\exceptions\AtmNotInitialised;
use Http\models\api\Response as ApiResponse;

$atm = App::resolve(AtmService::class);

if (!is_array($data = jsonBody())) {
    (new ApiResponse)->send4xx(Response::BAD_REQUEST, 'Request body is not valid JSON.', $atm->state());
}

$form = new WithdrawForm($data);

if ($form->failed()) {
    (new ApiResponse)->send4xx(Response::BAD_REQUEST, $form->errors()['amount'], $atm->state());
}

try {
    $result = $atm->withdraw($form->amount());
} catch (AtmNotInitialised $e) {
    (new ApiResponse)->send4xx(Response::CONFLICT, $e->getMessage(), $atm->state());
}

if (!$result['success']) {
    (new ApiResponse)->send4xx(Response::UNPROCESSABLE, $result['message'], ['error' => $result['error']] + $atm->state());
}

$notes = [];
foreach ($result['notes'] as $value => $count) {
    $notes[] = "{$count} x \${$value}";
}

(new ApiResponse)->send2xx(Response::OK, 'Dispensed ' . implode(' + ', $notes) . '.', ['dispensed' => $result['notes']] + $atm->state());
