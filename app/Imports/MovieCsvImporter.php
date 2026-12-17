<?php

declare(strict_types=1);

namespace App\Imports;

use App\Domain\ValueObjects\ProducerName;
use App\Exceptions\InvalidMovieFileException;
use App\Models\Movie;
use App\Models\Producer;
use Illuminate\Support\Facades\DB;

final class MovieCsvImporter
{
    private const DELIMITER = ';';

    private const COLUMNS = ['year', 'title', 'studios', 'producers', 'winner'];

    private const REQUIRED_VALUES = ['title', 'studios', 'producers'];

    private const WINNER_VALUE = 'yes';

    private const PRODUCER_SEPARATORS = '/,|&|(?<![^\s,&])and(?![^\s,&])/iu';

    private const BOM = "\xEF\xBB\xBF";

    private const CHUNK_SIZE = 500;

    public function import(string $path): void
    {
        $this->persist($this->read($path));
    }

    /**
     * Lê e valida o arquivo inteiro sem tocar no banco.
     *
     * @return list<MovieRowData>
     */
    public function read(string $path): array
    {
        $stream = $this->openAsUtf8($path);
        $header = null;
        $rows = [];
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

            $rows[] = $this->row($header, $values, $line);
        }

        fclose($stream);

        if ($header === null) {
            throw InvalidMovieFileException::atLine(1, 'cabeçalho ausente');
        }

        return $rows;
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
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $stream = fopen('php://temp', 'r+') ?: throw InvalidMovieFileException::unreadable($path);
        fwrite($stream, $content);
        rewind($stream);

        return $stream;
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
    private function row(array $header, array $values, int $line): MovieRowData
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

        if (! ctype_digit($data['year'])) {
            throw InvalidMovieFileException::atLine($line, "ano inválido '{$data['year']}'");
        }

        return new MovieRowData(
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
            if (trim($name) === '') {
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

    /**
     * @param  list<MovieRowData>  $rows
     */
    private function persist(array $rows): void
    {
        $movies = [];
        $producers = [];
        $credits = [];

        foreach ($rows as $index => $row) {
            $movieId = $index + 1;
            $movies[] = [
                'id' => $movieId,
                'year' => $row->year,
                'title' => $row->title,
                'studios' => $row->studios,
                'winner' => $row->winner,
            ];

            foreach ($row->producers as $producer) {
                $key = $producer->identityKey();
                $producers[$key] ??= ['id' => count($producers) + 1, 'name' => $producer->value(), 'identity_key' => $key];
                $credits[] = ['movie_id' => $movieId, 'producer_id' => $producers[$key]['id']];
            }
        }

        DB::transaction(function () use ($movies, $producers, $credits): void {
            foreach (array_chunk($movies, self::CHUNK_SIZE) as $chunk) {
                Movie::query()->insert($chunk);
            }

            foreach (array_chunk(array_values($producers), self::CHUNK_SIZE) as $chunk) {
                Producer::query()->insert($chunk);
            }

            foreach (array_chunk($credits, self::CHUNK_SIZE) as $chunk) {
                DB::table('movie_producer')->insert($chunk);
            }
        });
    }
}
