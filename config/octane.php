<?php

declare(strict_types=1);

use Laravel\Octane\Octane;

// O aquecimento padrão resolve o `encrypter`, que exige APP_KEY; sem ela o worker não sobe.
return [
    'warm' => array_values(array_filter(
        Octane::defaultServicesToWarm(),
        static fn (mixed $service): bool => $service !== 'encrypter',
    )),
];
