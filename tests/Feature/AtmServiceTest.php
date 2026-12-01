<?php

use Http\models\Atm;
use Http\exceptions\AtmNotInitialised;
use Http\exceptions\AtmAlreadyInitialised;

beforeEach(function () {
    $_SESSION = [];
});

it('saves the reduced stock after a successful withdrawal', function () {
    $atm = atmService();
    $atm->initialise([20 => 10, 50 => 5]);

    $result = $atm->withdraw(110);

    expect($result['notes'])->toBe([50 => 1, 20 => 3]);
    expect($_SESSION['atm'])->toBe([50 => 4, 20 => 7]);
    expect($atm->history())->toBe([$result]);
});

it('does not save anything when a withdrawal fails', function ($amount, $error) {
    $atm = atmService();
    $atm->initialise([20 => 10, 50 => 5]);

    $result = $atm->withdraw($amount);

    expect($result['error'])->toBe($error);
    expect($_SESSION['atm'])->toBe([50 => 5, 20 => 10]);
    expect($atm->history()[0]['success'])->toBeFalse();
})->with([
    'zero' => [0, Atm::INVALID_AMOUNT],
    'more than it holds' => [1000, Atm::INSUFFICIENT_FUNDS],
    'no combination' => [30, Atm::NO_VALID_COMBINATION],
]);

it('can be drained and then fails', function () {
    $atm = atmService();
    $atm->initialise([20 => 3, 50 => 2]);

    expect($atm->withdraw(100)['success'])->toBeTrue();
    expect($atm->withdraw(40)['success'])->toBeTrue();
    expect($atm->withdraw(20)['success'])->toBeTrue();
    expect($atm->withdraw(20)['error'])->toBe(Atm::INSUFFICIENT_FUNDS);
});

it('allows zero counts', function () {
    $atm = atmService();
    $atm->initialise([20 => 0, 50 => 0]);

    expect($atm->initialised())->toBeTrue();
});

it('rejects negative counts at initialisation', function () {
    atmService()->initialise([20 => -1]);
})->throws(InvalidArgumentException::class);

it('cannot be initialised twice', function () {
    $atm = atmService();
    $atm->initialise([20 => 1]);
    $atm->initialise([20 => 100]);
})->throws(AtmAlreadyInitialised::class);

it('cannot withdraw before initialisation', function () {
    atmService()->withdraw(20);
})->throws(AtmNotInitialised::class);

it('is empty again after a reset', function () {
    $atm = atmService();
    $atm->initialise([20 => 5, 50 => 5]);
    $atm->withdraw(70);

    $atm->reset();

    expect($atm->initialised())->toBeFalse();
    expect($atm->history())->toBe([]);
});

it('rejects corrupt session data', function () {
    $_SESSION['atm'] = [20 => 1, 100 => 1];

    atmService()->atm();
})->throws(InvalidArgumentException::class);
