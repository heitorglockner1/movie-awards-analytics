<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Application\WinningProducerRepository;
use App\Domain\ProducerName;
use App\Domain\ProducerWin;

final class EloquentWinningProducerRepository implements WinningProducerRepository
{
    public function wins(): array
    {
        $wins = [];

        foreach (Movie::query()->where('winner', true)->with('producers')->get() as $movie) {
            foreach ($movie->producers as $producer) {
                $wins[] = ProducerWin::of(ProducerName::fromString($producer->name), $movie->year);
            }
        }

        return $wins;
    }
}
