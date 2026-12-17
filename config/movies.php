<?php

declare(strict_types=1);

$path = env('MOVIES_CSV_PATH', 'storage/app/Movielist.csv');
$path = is_string($path) ? $path : '';

// O servidor roda em `public/`: caminho relativo vale sempre a partir da raiz do projeto.
return [
    'csv_path' => preg_match('#^([a-z]:)?[\\\\/]#i', $path) === 1 ? $path : base_path($path),
];
