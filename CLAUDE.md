# CLAUDE.md

API que lê o CSV de indicados e vencedores de Pior Filme (Golden Raspberry Awards) e devolve os produtores com o menor e o maior intervalo entre prêmios consecutivos. O resultado precisa estar certo para qualquer CSV no formato esperado, e não só para o incluído.

As regras abaixo derivam de `docs/DECISOES.md`, que traz os motivos. Em caso de divergência, vale o `DECISOES.md`, inclusive sobre as diretrizes do Laravel Boost; cada conflito resolvido é registrado em `docs/ai/`.

## Stack

- Laravel (versão estável mais recente compatível com PHP 8.3), SQLite em memória, PHPUnit.
- Dois modos de execução com o mesmo código de carga: `php artisan serve` e Octane com FrankenPHP (Docker, PHP 8.3).
- No container o CSV é copiado na partida (`scripts/docker-entrypoint.sh`); os workers leem só a cópia, e a reciclagem padrão do Octane é mantida.
- O CSV é carregado no boot. O caminho vem de `config('movies.csv_path')` (`MOVIES_CSV_PATH`); o padrão é o CSV incluído.

## Arquitetura

```
app/Domain/               AwardIntervalCalculator, AwardIntervalsResult
app/Domain/ValueObjects/  ProducerName, ProducerWin, AwardInterval
app/Domain/Exceptions/    InvalidProducerNameException, InvalidAwardIntervalException
app/Actions/              GetProducerAwardIntervalsAction (caso de uso)
app/Contracts/            WinningProducerRepository (interface do repositório)
app/Repositories/         EloquentWinningProducerRepository, MovieRepository
app/Models/               Movie, Producer
app/Data/                 MovieData
app/Imports/              MovieCsvReader, MovieDatabaseLoader
app/Exceptions/           InvalidMovieFileException
app/Http/Controllers/     AwardIntervalsController
app/Http/Resources/       AwardIntervalsResource
```

- Estrutura e nomes no padrão do Laravel, com o tipo no nome da classe: `Controller`, `Resource`, `Action`, `Repository`, `Exception`; `Data` para DTO e `Result` para objeto de resultado. Models e Value Objects sem sufixo; Value Objects em `Domain/ValueObjects`.
- `Domain` não depende de nenhuma outra camada nem do Laravel. `Actions` depende apenas de `Domain` e `Contracts`.
- Facades e helpers do Laravel em `Repositories`, `Models`, `Imports`, `Http` e `Providers`; nunca em `Domain`, `Actions` e `Contracts`.
- A única interface é a do repositório, em `Contracts`. Por ela passam só objetos do domínio; models só são usados por `Repositories`.
- Carga do CSV: `MovieCsvReader` lê e valida e devolve `list<MovieData>`; `MovieRepository` grava; `MovieDatabaseLoader` só orquestra (migrations, reader, repository).
- Não criar classes base genéricas, CQRS, eventos de domínio, Specification, Strategy ou Factory.
- Tabelas: `movies` (estúdios como texto), `producers`, `movie_producer`. Índices só os das chaves; um novo exige ganho medido.
- Importação: inserção em blocos (`insert`) dentro de uma transação, sem `firstOrCreate` por linha. Leitura das vitórias numa consulta só: join a partir de `Producer`, com `toBase()`, e um `ProducerName` por produtor, criado dentro da consulta e sem estado no repositório.

## Regras de negócio

- O cálculo fica na `AwardIntervalCalculator`, nunca no SQL, e não depende da ordem em que os dados chegam.
- Uma ordenação por ano e uma passada, com min e max acompanhados nela; só vira `AwardInterval` o que entra em um deles. A fórmula e as invariantes do intervalo ficam em `ProducerWin::yearsSince()`.
- Intervalo é entre vitórias consecutivas do produtor. Uma vitória só não gera intervalo.
- Duas vitórias no mesmo ano geram intervalo 0.
- Empates entram todos. Cada entrada é um par de vitórias: o produtor pode repetir e aparecer em `min` e `max`.
- Ordem dentro de `min` e `max`: `previousWin`, depois nome do produtor, ignorando acentos. Definida no domínio.
- Produtor é o mesmo quando o nome coincide após trim, colapso de espaços e sem diferenciar maiúsculas, na forma Unicode NFC. Acentos contam. A regra fica no `ProducerName` (`value()` para exibir, a primeira forma vista; `identityKey()` para comparar, com índice único).
- A separação em nomes (vírgula, `and` e `&`, como em "A, B and C") é formato do CSV e fica no `MovieCsvReader`.

## CSV

- Erro (a aplicação não sobe e a mensagem traz linha e motivo, via `InvalidMovieFileException`): arquivo inexistente, cabeçalho sem as colunas esperadas, ano não numérico ou fora de 1000 a 9999, linha com colunas faltando ou com colunas a mais preenchidas, `title`, `studios` ou `producers` vazio, quebra de linha dentro de um campo (aspa sem fechamento).
- No `artisan serve`, o próprio comando valida o CSV e aborta antes de iniciar o servidor.
- Não é erro: linhas em branco, BOM, CRLF. Arquivo que não é UTF-8 válido é convertido de Windows-1252, salvo se também tiver caracteres UTF-8 de mais de um byte (codificações misturadas), que é erro.
- Vencedor: `winner` igual a `yes`, sem diferenciar maiúsculas e sem espaços nas pontas. Qualquer outro valor é não vencedor.
- Registros equivalentes em todos os campos (após normalização) contam uma vez. Mesmo ano e título com dados diferentes é erro, com as duas linhas.

## API

- `GET /api/v1/producers/award-intervals`, além do `/up` do Laravel. Nenhum outro endpoint.
- Resposta sem envelope `data`. Sem intervalos: `200` com `{"min": [], "max": []}`.
- Erros sob `/api` sempre em JSON (`shouldRenderJsonWhen`), no padrão `{"message": "..."}`.
- O contrato está no `openapi.yaml`, escrito à mão (sem anotações no código). Swagger UI em `/docs`, por CDN com versão fixa.

## Testes

- Somente testes de integração, sem mocks.
- Um CSV por cenário em `tests/fixtures/`, carregado via `MOVIES_CSV_PATH`; o nome do arquivo e o do teste descrevem o cenário.
- A resposta real é validada contra o `openapi.yaml`.
- Cobertura mínima de 90% em `app/`, verificada no CI. Nenhum teste existe só para cobrir linhas.
- `scripts/smoke-octane.sh` sobe o container, espera o `/up`, chama o endpoint cinco vezes, troca o CSV, confere a resposta antes e depois do `restart` e derruba o container.

## Código

- `declare(strict_types=1);` em todo arquivo; classes `final`; Value Objects `final readonly`, com construtores nomeados.
- Tipos em parâmetros, retornos e propriedades; PHPDoc para arrays (`list<AwardInterval>`).
- Exceções específicas; retorno antecipado; constantes do CSV concentradas no `MovieCsvReader`.
- Comentários só para explicar o porquê.
- Bloqueantes no CI: Pint (com `declare_strict_types` e `final_class`), Larastan nível 8+ sem baseline, Deptrac.

## Idioma e commits

- O repositório é público: nenhum dado pessoal ou de outros projetos em arquivos, commits ou históricos de sessão. Únicas exceções: o e-mail do autor nos commits e o nome do autor no `LICENSE`.
- A especificação original, em PDF, não é versionada.
- Código, campos JSON e commits em inglês; documentação em português.
- Commits pequenos, Conventional Commits, um passo por commit.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

## Testing

- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
