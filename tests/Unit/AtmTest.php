<?php

use Http\models\Atm;
use Http\services\dispense\BacktrackingDispenseStrategy;

function atm(array $notes)
{
    return new Atm($notes, new BacktrackingDispenseStrategy);
}

it('rejects negative counts', function () {
    atm([20 => -1, 50 => 5]);
})->throws(InvalidArgumentException::class);

it('rejects unsupported notes', function () {
    atm([20 => 1, 100 => 1]);
})->throws(InvalidArgumentException::class);

it('counts missing notes as zero', function () {
    expect(atm([20 => 3])->notes())->toBe([50 => 0, 20 => 3]);
});

it('removes exactly the dispensed notes', function () {
    $atm = atm([20 => 10, 50 => 5]);

    $result = $atm->withdraw(110);

    expect($result['success'])->toBeTrue();
    expect($result['notes'])->toBe([50 => 1, 20 => 3]);
    expect($atm->notes())->toBe([50 => 4, 20 => 7]);
});

it('keeps its notes when a withdrawal fails', function ($amount, $error) {
    $atm = atm([20 => 10, 50 => 5]);

    $result = $atm->withdraw($amount);

    expect($result['success'])->toBeFalse();
    expect($result['error'])->toBe($error);
    expect($atm->notes())->toBe([50 => 5, 20 => 10]);
})->with([
    'zero' => [0, Atm::INVALID_AMOUNT],
    'negative' => [-50, Atm::INVALID_AMOUNT],
    'more than it holds' => [1000, Atm::INSUFFICIENT_FUNDS],
    'no combination' => [30, Atm::NO_VALID_COMBINATION],
]);

it('refuses a plan that uses notes it does not have', function () {
    $cheater = new class extends BacktrackingDispenseStrategy {
        public function plan(int $amount, array $notes): ?array
        {
            return [20 => 5];
        }
    };

    (new Atm([20 => 1, 50 => 1], $cheater))->withdraw(70);
})->throws(LogicException::class);
