<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\WinningProducerRepository;
use App\Domain\ValueObjects\ProducerName;
use App\Domain\ValueObjects\ProducerWin;
use App\Models\Movie;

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
