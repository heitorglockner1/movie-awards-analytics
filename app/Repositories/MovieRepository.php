<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\MovieData;
use App\Models\Movie;
use App\Models\Producer;
use Illuminate\Support\Facades\DB;

final class MovieRepository
{
    // SQLite anterior a 3.32 aceita no máximo 999 parâmetros por comando.
    private const CHUNK_SIZE = 100;

    /**
     * @param  list<MovieData>  $movies
     */
    public function insertMany(array $movies): void
    {
        $movieRows = [];
        $producers = [];
        $credits = [];

        foreach ($movies as $index => $movie) {
            $movieId = $index + 1;
            $movieRows[] = [
                'id' => $movieId,
                'year' => $movie->year,
                'title' => $movie->title,
                'studios' => $movie->studios,
                'winner' => $movie->winner,
            ];

            foreach ($movie->producers as $producer) {
                $key = $producer->identityKey();
                $producers[$key] ??= ['id' => count($producers) + 1, 'name' => $producer->value(), 'identity_key' => $key];
                $credits[] = ['movie_id' => $movieId, 'producer_id' => $producers[$key]['id']];
            }
        }

        DB::transaction(function () use ($movieRows, $producers, $credits): void {
            foreach (array_chunk($movieRows, self::CHUNK_SIZE) as $chunk) {
                Movie::query()->insert($chunk);
            }

            foreach (array_chunk(array_values($producers), self::CHUNK_SIZE) as $chunk) {
                Producer::query()->insert($chunk);
            }

            foreach (array_chunk($credits, self::CHUNK_SIZE) as $chunk) {
                DB::table('movie_producer')->insert($chunk);
            }
        });
    }
}
