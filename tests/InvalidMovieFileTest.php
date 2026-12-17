<?php

declare(strict_types=1);

namespace Tests;

use App\Exceptions\InvalidMovieFileException;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\DataProvider;

final class InvalidMovieFileTest extends TestCase
{
    #[DataProvider('invalidFiles')]
    public function test_application_does_not_boot_with_an_invalid_file(string $fixture, string $message): void
    {
        // "Ano atual" fixo, para o cenário do ano futuro não vencer.
        $this->travelTo('2026-06-01');
        $this->expectException(InvalidMovieFileException::class);
        $this->expectExceptionMessage($message);

        $this->bootWith($fixture);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidFiles(): array
    {
        return [
            'missing file' => ['does-not-exist.csv', 'arquivo CSV inexistente'],
            'header missing column' => ['header-missing-column.csv', 'linha 1: cabeçalho sem as colunas: winner'],
            'non numeric year' => ['non-numeric-year.csv', "linha 3: ano inválido 'abc'"],
            'year before 1950' => ['year-before-1950.csv', "linha 2: ano inválido '1949'"],
            'year after the current one' => ['year-after-the-current-one.csv', "linha 2: ano inválido '2027'"],
            'unclosed quote' => ['unclosed-quote.csv', 'linha 2: quebra de linha dentro de um campo'],
            'missing columns' => ['missing-columns.csv', 'linha 2: colunas faltando'],
            'extra columns' => ['extra-columns.csv', 'linha 2: colunas a mais'],
            'empty title' => ['empty-title.csv', "linha 2: campo 'title' vazio"],
            'empty studios' => ['empty-studios.csv', "linha 2: campo 'studios' vazio"],
            'empty producers' => ['empty-producers.csv', "linha 2: campo 'producers' vazio"],
            'only separators as producers' => ['producers-with-only-separators.csv', 'linha 2: nenhum produtor'],
            'utf-8 then windows-1252' => ['utf8-then-windows-1252.csv', 'linha 3: codificações misturadas (há UTF-8 na linha 2)'],
            'windows-1252 then utf-8' => ['windows-1252-then-utf8.csv', 'linha 2: codificações misturadas (há UTF-8 na linha 3)'],
            'two encodings in one line' => ['two-encodings-in-one-line.csv', 'linha 2: codificações misturadas'],
            'same film with other producers' => ['same-film-with-other-producers.csv', 'linha 3: registro conflita com o da linha 2'],
            'same film with other winner flag' => ['same-film-with-other-winner-flag.csv', 'linha 3: registro conflita com o da linha 2'],
            'same film with other studios' => ['same-film-with-other-studios.csv', 'linha 3: registro conflita com o da linha 2'],
        ];
    }

    public function test_serve_command_aborts_before_starting_the_server(): void
    {
        // Processo real: em testes o Laravel não dispara os eventos de console.
        $result = Process::path(base_path())
            ->env(['APP_ENV' => 'local', 'MOVIES_CSV_PATH' => 'tests/fixtures/non-numeric-year.csv'])
            ->timeout(30)
            ->run([PHP_BINARY, 'artisan', 'serve', '--port=8799']);

        $this->assertTrue($result->failed());
        $this->assertStringContainsString("linha 3: ano inválido 'abc'", $result->output().$result->errorOutput());
    }
}
