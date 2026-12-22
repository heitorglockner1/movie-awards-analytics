<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\ValueObjects\AwardInterval;
use App\Domain\ValueObjects\ProducerWin;

final class AwardIntervalCalculator
{
    /**
     * @param  list<ProducerWin>  $wins
     */
    public function calculate(array $wins): AwardIntervalsResult
    {
        // Em ordem cronológica, a vitória anterior de um produtor é sempre a última vista dele.
        usort($wins, static fn (ProducerWin $a, ProducerWin $b): int => $a->year <=> $b->year);

        $lastWins = [];
        $minLength = PHP_INT_MAX;
        $maxLength = -1;
        $min = [];
        $max = [];

        foreach ($wins as $win) {
            $key = $win->producer->identityKey();
            $previous = $lastWins[$key] ?? null;
            $lastWins[$key] = $win;

            if ($previous === null) {
                continue;
            }

            $length = $win->yearsSince($previous);

            // Só vira objeto o intervalo que entra em min ou em max.
            if ($length > $minLength && $length < $maxLength) {
                continue;
            }

            $interval = AwardInterval::between($previous, $win);

            if ($length < $minLength) {
                $minLength = $length;
                $min = [$interval];
            } elseif ($length === $minLength) {
                $min[] = $interval;
            }

            if ($length > $maxLength) {
                $maxLength = $length;
                $max = [$interval];
            } elseif ($length === $maxLength) {
                $max[] = $interval;
            }
        }

        return AwardIntervalsResult::fromExtremes($min, $max);
    }
}
