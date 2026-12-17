<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Fora dos grupos `web` e `api`: não precisa de sessão nem de APP_KEY.
Route::view('docs', 'docs');
Route::get('docs/openapi.yaml', fn () => response()->file(base_path('openapi.yaml'), ['Content-Type' => 'application/yaml']));
