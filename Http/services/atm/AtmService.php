<?php

namespace Http\services\atm;

use Core\Session;
use Http\models\Atm;
use Http\exceptions\AtmNotInitialised;
use Http\exceptions\AtmAlreadyInitialised;
use Http\services\dispense\BacktrackingDispenseStrategy;

/**
 * Loads the ATM from the session, runs the action and saves on success only.
 */
class AtmService
{
    public const ATM_KEY = 'atm';
    public const HISTORY_KEY = 'history';

    public function __construct(protected BacktrackingDispenseStrategy $strategy)
    {
    }

    /**
     * @throws AtmAlreadyInitialised
     * @throws \InvalidArgumentException On invalid counts.
     */
    public function initialise(array $counts): void
    {
        if ($this->initialised()) {
            throw new AtmAlreadyInitialised();
        }

        Session::put(self::ATM_KEY, (new Atm($counts, $this->strategy))->notes());
    }

    /**
     * @throws AtmNotInitialised
     */
    public function withdraw(int $amount): array
    {
        $atm = $this->atm();
        $result = $atm->withdraw($amount);

        if ($result['success']) {
            Session::put(self::ATM_KEY, $atm->notes());
        }

        $history = $this->history();
        $history[] = $result;
        Session::put(self::HISTORY_KEY, $history);

        return $result;
    }

    /**
     * @throws AtmNotInitialised
     */
    public function atm(): Atm
    {
        if (!$this->initialised()) {
            throw new AtmNotInitialised();
        }

        return new Atm(Session::get(self::ATM_KEY), $this->strategy);
    }

    public function initialised(): bool
    {
        return Session::get(self::ATM_KEY) !== null;
    }

    public function history(): array
    {
        return Session::get(self::HISTORY_KEY, []);
    }

    public function reset(): void
    {
        Session::renew();
    }

    /**
     * Snapshot sent back with every API response.
     */
    public function state(): array
    {
        $atm = $this->initialised() ? $this->atm() : null;

        return [
            'initialised' => $atm !== null,
            'notes' => $atm?->notes(),
            'total' => $atm?->total() ?? 0,
            'history' => $this->history(),
        ];
    }
}
