<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spectator\Spectator;

abstract class TestCase extends BaseTestCase
{
    protected const ENDPOINT = '/api/v1/producers/award-intervals';

    protected function setUp(): void
    {
        // Um MOVIES_CSV_PATH exportado no terminal não pode trocar o arquivo dos testes.
        $this->forgetCsvPath();

        parent::setUp();
    }

    protected function tearDown(): void
    {
        $this->forgetCsvPath();

        parent::tearDown();
    }

    private function forgetCsvPath(): void
    {
        unset($_ENV['MOVIES_CSV_PATH'], $_SERVER['MOVIES_CSV_PATH']);
        putenv('MOVIES_CSV_PATH');
    }

    /**
     * Sobe a aplicação de novo com o CSV do cenário.
     */
    protected function bootWith(string $fixture): void
    {
        $_ENV['MOVIES_CSV_PATH'] = $_SERVER['MOVIES_CSV_PATH'] = "tests/fixtures/{$fixture}";

        $this->refreshApplication();
    }

    /**
     * @param  array{min: list<array<string, mixed>>, max: list<array<string, mixed>>}  $expected
     */
    protected function assertAwardIntervals(array $expected): void
    {
        config(['spectator.sources.local.base_path' => base_path()]);
        Spectator::using('openapi.yaml');

        $response = $this->getJson(self::ENDPOINT);
        // Macros do Spectator: sem encadear, porque a análise estática não conhece o retorno.
        $response->assertValidRequest();
        $response->assertValidResponse(200);

        // assertExactJson reordena as listas, e a ordem faz parte do contrato.
        $this->assertSame($expected, $response->json());
    }

    /**
     * @return array{producer: string, interval: int, previousWin: int, followingWin: int}
     */
    protected function entry(string $producer, int $previousWin, int $followingWin): array
    {
        return [
            'producer' => $producer,
            'interval' => $followingWin - $previousWin,
            'previousWin' => $previousWin,
            'followingWin' => $followingWin,
        ];
    }
}
