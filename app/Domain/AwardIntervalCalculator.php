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
        $winsByProducer = [];

        foreach ($wins as $win) {
            $winsByProducer[$win->producer->identityKey()][] = $win;
        }

        $intervals = [];

        foreach ($winsByProducer as $producerWins) {
            usort($producerWins, static fn (ProducerWin $a, ProducerWin $b): int => $a->year <=> $b->year);

            for ($i = 1; $i < count($producerWins); $i++) {
                $intervals[] = AwardInterval::between($producerWins[$i - 1], $producerWins[$i]);
            }
        }

        return AwardIntervalsResult::extremesOf($intervals);
    }
}
