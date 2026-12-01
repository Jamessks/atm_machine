<?php

use Http\services\dispense\BacktrackingDispenseStrategy;

$plenty = [50 => 100, 20 => 100];

it('finds a valid plan where greedy would fail', function ($stock, $amount, $expected) {
    expect((new BacktrackingDispenseStrategy)->plan($amount, $stock))->toBe($expected);
})->with([
    '$100 prefers 2 x 50' => [$plenty, 100, [50 => 2]],
    '$60' => [$plenty, 60, [20 => 3]],
    '$80' => [$plenty, 80, [20 => 4]],
    '$110' => [$plenty, 110, [50 => 1, 20 => 3]],
    '$130' => [$plenty, 130, [50 => 1, 20 => 4]],
    'limited 50s' => [[50 => 1, 20 => 10], 150, [50 => 1, 20 => 5]],
    'only 20s in stock' => [[50 => 0, 20 => 5], 100, [20 => 5]],
    'only 50s in stock' => [[50 => 3, 20 => 0], 150, [50 => 3]],
]);

it('returns null when no combination exists', function ($stock, $amount) {
    expect((new BacktrackingDispenseStrategy)->plan($amount, $stock))->toBeNull();
})->with([
    '$30' => [$plenty, 30],
    '$10' => [$plenty, 10],
    '$70 without 20s' => [[50 => 10, 20 => 0], 70],
    '$60 with only 2 x 20' => [[50 => 5, 20 => 2], 60],
    'not a multiple of 10' => [$plenty, 125],
    'zero' => [$plenty, 0],
    'empty ATM' => [[50 => 0, 20 => 0], 20],
]);

it('agrees with brute force on small stocks', function () {
    $strategy = new BacktrackingDispenseStrategy;

    for ($twenties = 0; $twenties <= 6; $twenties++) {
        for ($fifties = 0; $fifties <= 4; $fifties++) {
            for ($amount = 10; $amount <= 400; $amount += 10) {
                $possible = false;
                for ($f = 0; $f <= $fifties; $f++) {
                    for ($t = 0; $t <= $twenties; $t++) {
                        $possible = $possible || ($f * 50 + $t * 20 === $amount);
                    }
                }

                $plan = $strategy->plan($amount, [50 => $fifties, 20 => $twenties]);

                if (!$possible) {
                    expect($plan)->toBeNull();
                    continue;
                }

                expect(($plan[50] ?? 0) * 50 + ($plan[20] ?? 0) * 20)->toBe($amount);
                expect($plan[20] ?? 0)->toBeLessThanOrEqual($twenties);
                expect($plan[50] ?? 0)->toBeLessThanOrEqual($fifties);
            }
        }
    }
});
