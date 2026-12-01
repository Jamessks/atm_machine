<?php

namespace Http\models;

use LogicException;
use InvalidArgumentException;
use Http\services\dispense\BacktrackingDispenseStrategy;

/**
 * The ATM and its notes, e.g. [50 => 5, 20 => 10]. Notes can only be taken out, never added.
 */
class Atm
{
    // Supported notes, largest first. Adding a note is one more value here.
    public const NOTES = [50, 20];

    public const INVALID_AMOUNT = 'INVALID_AMOUNT';
    public const INSUFFICIENT_FUNDS = 'INSUFFICIENT_FUNDS';
    public const NO_VALID_COMBINATION = 'NO_VALID_COMBINATION';

    protected array $notes = [];

    /**
     * @throws InvalidArgumentException On an unsupported note or a negative count.
     */
    public function __construct(array $notes, protected BacktrackingDispenseStrategy $strategy)
    {
        foreach ($notes as $value => $count) {
            if (!in_array($value, self::NOTES, true)) {
                throw new InvalidArgumentException("Unsupported note: \${$value}.");
            }

            if (!is_int($count) || $count < 0) {
                throw new InvalidArgumentException("Count for \${$value} notes must be a whole number of 0 or more.");
            }
        }

        foreach (self::NOTES as $value) {
            $this->notes[$value] = $notes[$value] ?? 0;
        }
    }

    /**
     * Dispenses the amount if possible. The notes only change on success.
     *
     * @return array ['amount', 'success', 'notes', 'error', 'message']
     */
    public function withdraw(int $amount): array
    {
        if ($amount <= 0) {
            return $this->failure($amount, self::INVALID_AMOUNT);
        }

        if ($amount > $this->total()) {
            return $this->failure($amount, self::INSUFFICIENT_FUNDS);
        }

        $plan = $this->strategy->plan($amount, $this->notes);

        if ($plan === null) {
            return $this->failure($amount, self::NO_VALID_COMBINATION);
        }

        $planTotal = 0;
        foreach ($plan as $value => $count) {
            if ($count > $this->notes[$value]) {
                throw new LogicException("Strategy used more \${$value} notes than available.");
            }

            $planTotal += $value * $count;
        }

        if ($planTotal !== $amount) {
            throw new LogicException("Strategy returned a plan of \${$planTotal} for \${$amount}.");
        }

        foreach ($plan as $value => $count) {
            $this->notes[$value] -= $count;
        }

        return [
            'amount' => $amount,
            'success' => true,
            'notes' => $plan,
            'error' => null,
            'message' => null,
        ];
    }

    public function notes(): array
    {
        return $this->notes;
    }

    public function total(): int
    {
        $total = 0;

        foreach ($this->notes as $value => $count) {
            $total += $value * $count;
        }

        return $total;
    }

    protected function failure(int $amount, string $error): array
    {
        $message = match ($error) {
            self::INVALID_AMOUNT => "Invalid amount \${$amount}. The amount must be greater than 0.",
            self::INSUFFICIENT_FUNDS => "Cannot dispense \${$amount}. The ATM does not hold enough cash.",
            self::NO_VALID_COMBINATION => "Cannot dispense \${$amount}. No valid combination of available notes.",
        };

        return [
            'amount' => $amount,
            'success' => false,
            'notes' => null,
            'error' => $error,
            'message' => $message,
        ];
    }
}
