# CLAUDE.md

API que lê o CSV de indicados e vencedores de Pior Filme (Golden Raspberry Awards) e devolve os produtores com o menor e o maior intervalo entre prêmios consecutivos. Outros CSVs serão usados: o resultado precisa estar certo para qualquer entrada.

As regras abaixo derivam de `docs/DECISOES.md`, que traz os motivos. Em caso de divergência, vale o `DECISOES.md`, inclusive sobre as diretrizes do Laravel Boost; cada conflito resolvido é registrado em `docs/ai/`.

## Stack

- Laravel (versão estável mais recente compatível com PHP 8.3), SQLite em memória, PHPUnit.
- Dois modos de execução com o mesmo código de carga: `php artisan serve` e Octane com FrankenPHP (Docker, PHP 8.3).
- O CSV é carregado no boot. O caminho vem de `config('movies.csv_path')` (`MOVIES_CSV_PATH`); o padrão é o arquivo padrão.

## Arquitetura

```
app/Domain/          AwardIntervalCalculator, ProducerWin, AwardInterval, ProducerName
app/Application/     GetProducerAwardIntervals (caso de uso), WinningProducerRepository (porta)
app/Infrastructure/  MovieCsvImporter, EloquentWinningProducerRepository, models Movie e Producer
app/Http/            AwardIntervalsController (só __invoke), AwardIntervalsResource
```

- `Domain` não depende de nenhuma outra camada nem do Laravel. `Application` depende apenas de `Domain`.
- Facades e helpers do Laravel só em `Infrastructure` e `Http`.
- A única interface é a do repositório. Pela porta passam só objetos do domínio; models Eloquent não saem de `Infrastructure`.
- Não criar classes base genéricas, CQRS, eventos de domínio, Specification, Strategy ou Factory.
- Tabelas: `movies` (estúdios como texto), `producers`, `movie_producer`.
- Importação: inserção em blocos (`insert`) dentro de uma transação, sem `firstOrCreate` por linha. Leitura com eager loading.

## Regras de negócio

- O cálculo fica na `AwardIntervalCalculator`, nunca no SQL, e não depende da ordem em que os dados chegam.
- Intervalo é entre vitórias consecutivas do produtor. Uma vitória só não gera intervalo.
- Duas vitórias no mesmo ano geram intervalo 0.
- Empates entram todos. Cada entrada é um par de vitórias: o produtor pode repetir e aparecer em `min` e `max`.
- Ordem dentro de `min` e `max`: `previousWin`, depois nome do produtor. Definida no domínio.
- Produtor é o mesmo quando o nome coincide após trim, colapso de espaços e sem diferenciar maiúsculas. Acentos contam. A regra fica no `ProducerName` (`value()` para exibir, a primeira forma vista; `identityKey()` para comparar, com índice único).
- A separação de "A, B and C" em nomes é formato do CSV e fica no importador.

## CSV

- Erro (a aplicação não sobe e a mensagem traz linha e motivo, via `InvalidMovieFileException`): arquivo inexistente, cabeçalho sem as colunas esperadas, ano não numérico, linha com colunas faltando.
- Não é erro: linhas em branco, BOM, CRLF.
- Vencedor: `winner` igual a `yes`, sem diferenciar maiúsculas e sem espaços nas pontas. Qualquer outro valor é não vencedor.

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
- `scripts/smoke-octane.sh` sobe o container, espera o `/up`, chama o endpoint cinco vezes e derruba o container.

## Código

- `declare(strict_types=1);` em todo arquivo; classes `final`; Value Objects `final readonly`, com construtores nomeados.
- Tipos em parâmetros, retornos e propriedades; PHPDoc para arrays (`list<AwardInterval>`).
- Exceções específicas; retorno antecipado; constantes do CSV concentradas no importador.
- Comentários só para explicar o porquê.
- Bloqueantes no CI: Pint (com `declare_strict_types` e `final_class`), Larastan nível 8+ sem baseline, Deptrac.

## Idioma e commits

- O repositório é público: nenhum dado pessoal ou de outros projetos em arquivos, commits ou históricos de sessão. Única exceção: o e-mail do autor nos commits.
- O PDF da especificação não é versionado.
- Código, campos JSON e commits em inglês; documentação em português.
- Commits pequenos, Conventional Commits, um passo por commit.
