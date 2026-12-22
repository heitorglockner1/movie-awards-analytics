<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\WinningProducerRepository;
use App\Domain\ValueObjects\ProducerName;
use App\Domain\ValueObjects\ProducerWin;
use App\Models\Producer;

final class EloquentWinningProducerRepository implements WinningProducerRepository
{
    public function wins(): array
    {
        $rows = Producer::query()
            ->join('movie_producer', 'movie_producer.producer_id', '=', 'producers.id')
            ->join('movies', 'movies.id', '=', 'movie_producer.movie_id')
            ->where('movies.winner', true)
            ->toBase()
            ->get(['producers.id', 'producers.name', 'movies.year']);

        // Um ProducerName por produtor, válido só nesta consulta: o mesmo nome não é normalizado a cada vitória.
        $names = [];
        $wins = [];

        foreach ($rows as $row) {
            /** @var object{id: int, name: string, year: int} $row */
            $names[$row->id] ??= ProducerName::fromString($row->name);
            $wins[] = ProducerWin::of($names[$row->id], $row->year);
        }

        return $wins;
    }
}
