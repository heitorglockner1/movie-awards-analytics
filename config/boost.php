<?php

declare(strict_types=1);

// Sem isto o boost:update reinstala o que não se aplica a este projeto.
return [
    'guidelines' => [
        'exclude' => ['deployments'],
    ],
    'skills' => [
        'exclude' => ['infer-conventions', 'tailwindcss-development'],
    ],
];
