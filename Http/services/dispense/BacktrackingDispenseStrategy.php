<?php

namespace Http\services\dispense;

/**
 * Works out which notes to hand out for a requested amount.
 *
 * Why not greedy?
 * The obvious approach is "take as many of the biggest note as possible, then move on to the next
 * one". With $20 and $50 notes that breaks easily:
 *
 *   $60  -> greedy takes 1 x $50, leaving $10, which can't be made. Correct answer: 3 x $20.
 *   $80  -> greedy takes 1 x $50, leaving $30, which can't be made. Correct answer: 4 x $20.
 *   $110 -> greedy takes 2 x $50, leaving $10, which can't be made. Correct answer: 1 x $50 + 3 x $20.
 *
 * The same problem applies to the usual "Chain of Responsibility" ATM example, where each note
 * handler takes what it can and passes the rest along. That is just greedy split across classes.
 *
 * How this works instead (backtracking):
 * Start with the biggest note and take as many as possible. Then try to make the remainder with the
 * smaller notes. If that fails, put one of the big notes back and try again, and so on down to
 * zero of that note. This is repeated for every note size, so every possible combination is
 * explored if needed and a solution is always found when one exists.
 *
 * Because the biggest notes are tried first, the first solution found uses as many big notes as
 * possible, which means fewer notes are handed out.
 *
 * It never changes anything. It only looks at the notes it is given and returns a plan, the Atm
 * decides whether to use it.
 */
class BacktrackingDispenseStrategy
{
    /**
     * @param int   $amount The amount requested, e.g. 110.
     * @param array $notes  Notes in stock keyed by value, e.g. [50 => 5, 20 => 10].
     *
     * @return array|null The notes to hand out, e.g. [50 => 1, 20 => 3], or null if it can't be done.
     */
    public function plan(int $amount, array $notes): ?array
    {
        // Nothing sensible can be dispensed for 0 or a negative amount.
        if ($amount <= 0) {
            return null;
        }

        // Make sure the biggest note comes first, then split the stock into two lists that line up
        // by position. For [50 => 5, 20 => 10] this gives:
        //   $values    = [50, 20]   the note values
        //   $available = [5, 10]    how many of each note are in stock
        // Working with positions (0, 1, ...) makes it easy to say "now try the next smaller note".
        krsort($notes);
        $values = array_keys($notes);
        $available = array_values($notes);

        // $remaining[$i] is the total cash held in note $i and all the smaller notes after it.
        // It is built from the smallest note backwards. For 5 x $50 and 10 x $20:
        //   $remaining[2] = 0                  (no notes left past the end)
        //   $remaining[1] = 0 + 20 * 10 = 200  (only the $20s)
        //   $remaining[0] = 200 + 50 * 5 = 450 (the $50s and the $20s)
        // During the search this lets us give up straight away when the amount still to make is more
        // than all the cash left in the smaller notes, instead of trying every count first.
        $remaining = [count($values) => 0];
        for ($i = count($values) - 1; $i >= 0; $i--) {
            $remaining[$i] = $remaining[$i + 1] + $values[$i] * $available[$i];
        }

        // Start the search with the full amount and the biggest note (position 0).
        return $this->solve($amount, 0, $values, $available, $remaining);
    }

    /**
     * Tries to make $amount using the note at position $index and the smaller notes after it.
     *
     * It calls itself once for each note size, so with two note sizes it goes at most two levels
     * deep. Each level picks how many of its note to use and leaves the rest to the next level.
     *
     * Example, $110 with 5 x $50 and 10 x $20:
     *
     *   solve(110, $50): can use at most 2 x $50 (2 x 50 = 100, 3 x 50 would be too much)
     *     try 2 x $50 -> solve(10, $20): $10 can't be made from $20s  -> fail
     *     try 1 x $50 -> solve(60, $20): 3 x $20 = $60                 -> success, [20 => 3]
     *   result: [50 => 1] + [20 => 3] = [50 => 1, 20 => 3]
     *
     * Example, $30 with the same stock:
     *
     *   solve(30, $50): can use at most 0 x $50
     *     try 0 x $50 -> solve(30, $20): 1 x $20 = $20, not $30        -> fail
     *   result: null, so the Atm reports "no valid combination"
     *
     * @return array|null The notes used from this position onwards, or null if the amount can't be made.
     */
    protected function solve(int $amount, int $index, array $values, array $available, array $remaining): ?array
    {
        // Nothing left to make, so the notes chosen so far add up exactly. An empty array means
        // "no more notes needed from here on".
        if ($amount === 0) {
            return [];
        }

        // Shortcut: even handing out every note from here down wouldn't reach the amount,
        // so there's no point trying any counts at this level.
        if ($amount > $remaining[$index]) {
            return null;
        }

        $value = $values[$index];

        // The most of this note we could possibly use. It's limited by two things:
        // how many are actually in stock, and how many fit into the amount without going over.
        // e.g. $110 with 5 x $50 in stock: min(5, 110 / 50 = 2) = 2.
        $max = min($available[$index], intdiv($amount, $value));

        // Last (smallest) note: there's no smaller note to make up a difference, so the only count
        // that can work is the one that makes the amount exactly. Checking it directly saves looping
        // through every count, which matters when there are lots of notes in stock.
        if ($index === count($values) - 1) {
            return $max * $value === $amount ? [$value => $max] : null;
        }

        // Try the most of this note first, then one fewer each time, down to none at all.
        // For each count, ask the next smaller note to make whatever is left.
        for ($count = $max; $count >= 0; $count--) {
            $rest = $this->solve($amount - $count * $value, $index + 1, $values, $available, $remaining);

            // The smaller notes managed to make the rest, so this is a valid plan. Add this note's
            // count in front of theirs. A count of 0 is left out so the plan only lists notes actually
            // handed out, e.g. [20 => 3] rather than [50 => 0, 20 => 3].
            if ($rest !== null) {
                return $count > 0 ? [$value => $count] + $rest : $rest;
            }

            // Otherwise put one of these notes back and try again on the next loop.
        }

        // No count of this note worked, so the amount can't be made from here.
        // The level above will put back one of its notes and call this again with a new amount.
        return null;
    }
}
