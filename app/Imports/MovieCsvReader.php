<?php

declare(strict_types=1);

namespace App\Imports;

use App\Data\MovieData;
use App\Domain\ValueObjects\ProducerName;
use App\Exceptions\InvalidMovieFileException;

final class MovieCsvReader
{
    private const DELIMITER = ';';

    private const COLUMNS = ['year', 'title', 'studios', 'producers', 'winner'];

    private const REQUIRED_VALUES = ['title', 'studios', 'producers'];

    private const WINNER_VALUE = 'yes';

    private const FIRST_YEAR = 1000;

    private const LAST_YEAR = 9999;

    private const PRODUCER_SEPARATORS = '/,|&|(?<![^\s,&])and(?![^\s,&])/iu';

    private const BOM = "\xEF\xBB\xBF";

    private const UTF8_MULTIBYTE = '/[\xC2-\xDF][\x80-\xBF]|[\xE0-\xEF][\x80-\xBF]{2}|[\xF0-\xF4][\x80-\xBF]{3}/';

    /**
     * Lê e valida o arquivo inteiro: um erro em qualquer linha impede a carga.
     *
     * @return list<MovieData>
     */
    public function read(string $path): array
    {
        $stream = $this->openAsUtf8($path);
        $header = null;
        $rows = [];
        $firstLines = [];
        $line = 0;

        while (($fields = fgetcsv($stream, null, self::DELIMITER, '"', '')) !== false) {
            $line++;

            // Aspa sem fechamento faz o fgetcsv engolir as linhas seguintes, que sumiriam sem erro.
            if (preg_match('/[\r\n]/', implode('', $fields)) === 1) {
                throw InvalidMovieFileException::atLine($line, 'quebra de linha dentro de um campo (aspa sem fechamento?)');
            }

            $values = array_map($this->trimmed(...), $fields);

            if (implode('', $values) === '') {
                continue;
            }

            if ($header === null) {
                $header = $this->header($values, $line);

                continue;
            }

            $movie = $this->row($header, $values, $line);
            $film = $movie->filmKey();

            if (! isset($rows[$film])) {
                $rows[$film] = $movie;
                $firstLines[$film] = $line;

                continue;
            }

            // Repetição idêntica é ignorada; com dados diferentes, não há como saber qual vale.
            if (! $rows[$film]->isEquivalentTo($movie)) {
                throw InvalidMovieFileException::atLine(
                    $line,
                    "registro conflita com o da linha {$firstLines[$film]} (mesmo ano e título, dados diferentes)",
                );
            }
        }

        fclose($stream);

        if ($header === null) {
            throw InvalidMovieFileException::atLine(1, 'cabeçalho ausente');
        }

        return array_values($rows);
    }

    // O trim() não remove o espaço não separável, comum em texto colado.
    private function trimmed(?string $field): string
    {
        return (string) preg_replace('/^\s+|\s+$/u', '', (string) $field);
    }

    /**
     * @return resource
     */
    private function openAsUtf8(string $path)
    {
        $content = is_file($path) && is_readable($path) ? file_get_contents($path) : false;

        if ($content === false) {
            throw InvalidMovieFileException::unreadable($path);
        }

        if (str_starts_with($content, self::BOM)) {
            $content = substr($content, strlen(self::BOM));
        }

        if (! mb_check_encoding($content, 'UTF-8')) {
            $this->rejectMixedEncodings($content);
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $stream = fopen('php://temp', 'r+') ?: throw InvalidMovieFileException::unreadable($path);
        fwrite($stream, $content);
        rewind($stream);

        return $stream;
    }

    // Converter um arquivo com trechos em UTF-8 corromperia os nomes desses trechos sem aviso.
    private function rejectMixedEncodings(string $content): void
    {
        $lines = explode("\n", $content);
        $utf8 = array_key_first(preg_grep(self::UTF8_MULTIBYTE, $lines) ?: []);

        if ($utf8 === null) {
            return;
        }

        $invalid = array_key_first(array_filter($lines, fn (string $line): bool => ! mb_check_encoding($line, 'UTF-8')));

        throw InvalidMovieFileException::atLine(
            (int) $invalid + 1,
            'codificações misturadas (há UTF-8 na linha '.((int) $utf8 + 1).'); salve o arquivo em UTF-8',
        );
    }

    /**
     * @param  array<int, string>  $names
     * @return list<string>
     */
    private function header(array $names, int $line): array
    {
        // Um `;` sobrando no fim não cria coluna.
        while ($names !== [] && end($names) === '') {
            array_pop($names);
        }

        $missing = array_diff(self::COLUMNS, $names);

        if ($missing !== []) {
            throw InvalidMovieFileException::atLine($line, 'cabeçalho sem as colunas: '.implode(', ', $missing));
        }

        return array_values($names);
    }

    /**
     * @param  list<string>  $header
     * @param  array<int, string>  $values
     */
    private function row(array $header, array $values, int $line): MovieData
    {
        $expected = count($header);

        if (count($values) < $expected) {
            throw InvalidMovieFileException::atLine($line, 'colunas faltando');
        }

        if (implode('', array_slice($values, $expected)) !== '') {
            throw InvalidMovieFileException::atLine($line, 'colunas a mais');
        }

        $data = array_combine($header, array_slice($values, 0, $expected));

        foreach (self::REQUIRED_VALUES as $column) {
            if ($data[$column] === '') {
                throw InvalidMovieFileException::atLine($line, "campo '{$column}' vazio");
            }
        }

        // Um ano com dígitos a mais ou a menos, como 20150, mudaria os intervalos sem nenhum aviso.
        if (! ctype_digit($data['year']) || $data['year'] < self::FIRST_YEAR || $data['year'] > self::LAST_YEAR) {
            throw InvalidMovieFileException::atLine(
                $line,
                "ano inválido '{$data['year']}' (aceitos de ".self::FIRST_YEAR.' a '.self::LAST_YEAR.')',
            );
        }

        return new MovieData(
            (int) $data['year'],
            $data['title'],
            $data['studios'],
            $this->producers($data['producers'], $line),
            strcasecmp($data['winner'], self::WINNER_VALUE) === 0,
        );
    }

    /**
     * @return list<ProducerName>
     */
    private function producers(string $field, int $line): array
    {
        $producers = [];

        foreach (preg_split(self::PRODUCER_SEPARATORS, $field) ?: [] as $name) {
            if ($this->trimmed($name) === '') {
                continue;
            }

            $producer = ProducerName::fromString($name);
            // O mesmo nome repetido na linha é um único crédito no filme.
            $producers[$producer->identityKey()] ??= $producer;
        }

        if ($producers === []) {
            throw InvalidMovieFileException::atLine($line, "nenhum produtor em '{$field}'");
        }

        return array_values($producers);
    }
}
