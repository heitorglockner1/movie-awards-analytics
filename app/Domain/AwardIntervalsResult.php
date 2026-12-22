<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\ValueObjects\AwardInterval;

final readonly class AwardIntervalsResult
{
    /**
     * @param  list<AwardInterval>  $min
     * @param  list<AwardInterval>  $max
     */
    private function __construct(
        public array $min,
        public array $max,
    ) {}

    /**
     * Recebe os intervalos de menor e de maior duração, com todos os empates, e define a ordem de saída.
     *
     * @param  list<AwardInterval>  $min
     * @param  list<AwardInterval>  $max
     */
    public static function fromExtremes(array $min, array $max): self
    {
        return new self(self::sorted($min), self::sorted($max));
    }

    /**
     * @param  list<AwardInterval>  $intervals
     * @return list<AwardInterval>
     */
    private static function sorted(array $intervals): array
    {
        usort($intervals, static fn (AwardInterval $a, AwardInterval $b): int => $a->previousWin <=> $b->previousWin
            ?: strcmp($a->producer->sortKey(), $b->producer->sortKey())
            ?: strcmp($a->producer->identityKey(), $b->producer->identityKey()));

        return $intervals;
    }
}
