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
     * @param  list<AwardInterval>  $intervals
     */
    public static function extremesOf(array $intervals): self
    {
        if ($intervals === []) {
            return new self([], []);
        }

        $lengths = array_column($intervals, 'interval');

        return new self(
            self::withLength($intervals, min($lengths)),
            self::withLength($intervals, max($lengths)),
        );
    }

    /**
     * @param  list<AwardInterval>  $intervals
     * @return list<AwardInterval>
     */
    private static function withLength(array $intervals, int $length): array
    {
        $matches = array_values(array_filter(
            $intervals,
            static fn (AwardInterval $interval): bool => $interval->interval === $length,
        ));

        usort($matches, static fn (AwardInterval $a, AwardInterval $b): int => $a->previousWin <=> $b->previousWin
            ?: strcmp($a->producer->sortKey(), $b->producer->sortKey())
            ?: strcmp($a->producer->identityKey(), $b->producer->identityKey()));

        return $matches;
    }
}
