<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Com um .env presente, o `serve` descarta do servidor as variáveis fora desta lista.
        ServeCommand::$passthroughVariables[] = 'MOVIES_CSV_PATH';
    }
}
