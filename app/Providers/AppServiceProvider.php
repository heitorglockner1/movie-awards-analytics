<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\WinningProducerRepository;
use App\Infrastructure\EloquentWinningProducerRepository;
use App\Infrastructure\MovieCsvImporter;
use App\Infrastructure\MovieDatabaseLoader;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(WinningProducerRepository::class, EloquentWinningProducerRepository::class);
    }

    public function boot(): void
    {
        // Com um .env presente, o `serve` descarta do servidor as variáveis fora desta lista.
        ServeCommand::$passthroughVariables[] = 'MOVIES_CSV_PATH';

        // O servidor sobe antes de ler o arquivo; validar aqui impede que ele suba com CSV ruim.
        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            if (in_array($event->command, ['serve', 'octane:start'], true)) {
                $this->app->make(MovieCsvImporter::class)->read(config()->string('movies.csv_path'));
            }
        });

        // Demais comandos de console não precisam dos dados, e um CSV ruim quebraria até o `composer install`.
        if (! $this->app->runningInConsole() || $this->app->runningUnitTests()) {
            $this->app->make(MovieDatabaseLoader::class)->load(config()->string('movies.csv_path'));
        }
    }
}
