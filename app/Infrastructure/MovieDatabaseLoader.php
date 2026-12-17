<?php

declare(strict_types=1);

namespace App\Infrastructure;

use Illuminate\Database\Migrations\Migrator;

final class MovieDatabaseLoader
{
    public function __construct(
        private readonly Migrator $migrator,
        private readonly MovieCsvImporter $importer,
    ) {}

    public function load(string $csvPath): void
    {
        $this->migrator->getRepository()->createRepository();
        $this->migrator->run([database_path('migrations')]);
        $this->importer->import($csvPath);
    }
}
