<?php

declare(strict_types=1);

// O padrão do framework registra as rotas storage/{path}; a API expõe só o que está no contrato.
return [
    'disks' => [
        'local' => ['driver' => 'local', 'root' => storage_path('app/private'), 'serve' => false],
    ],
];
