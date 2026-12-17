<?php

declare(strict_types=1);

namespace App\Imports;

use App\Repositories\MovieRepository;
use Illuminate\Database\Migrations\Migrator;

final class MovieDatabaseLoader
{
    public function __construct(
        private readonly Migrator $migrator,
        private readonly MovieCsvReader $reader,
        private readonly MovieRepository $movies,
    ) {}

    public function load(string $csvPath): void
    {
        $this->migrator->getRepository()->createRepository();
        $this->migrator->run([database_path('migrations')]);
        $this->movies->insertMany($this->reader->read($csvPath));
    }
}
