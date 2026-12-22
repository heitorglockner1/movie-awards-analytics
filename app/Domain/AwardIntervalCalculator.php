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
        $min = [];
        $max = [];
        $shortest = PHP_INT_MAX;
        $longest = -1;

        foreach ($this->consecutiveWins($wins) as [$previous, $following]) {
            $length = $following->yearsSince($previous);

            if ($length < $shortest) {
                $shortest = $length;
                $min = [];
            }

            if ($length > $longest) {
                $longest = $length;
                $max = [];
            }

            if ($length === $shortest) {
                $min[] = AwardInterval::between($previous, $following);
            }

            if ($length === $longest) {
                $max[] = AwardInterval::between($previous, $following);
            }
        }

        return AwardIntervalsResult::fromExtremes($min, $max);
    }

    /**
     * @param  list<ProducerWin>  $wins
     * @return iterable<array{ProducerWin, ProducerWin}>
     */
    private function consecutiveWins(array $wins): iterable
    {
        // Em ordem cronológica, a vitória anterior de um produtor é sempre a última vista dele.
        usort($wins, static fn (ProducerWin $a, ProducerWin $b): int => $a->year <=> $b->year);

        $lastWins = [];

        foreach ($wins as $win) {
            $key = $win->producer->identityKey();

            if (isset($lastWins[$key])) {
                yield [$lastWins[$key], $win];
            }

            $lastWins[$key] = $win;
        }
    }
}
