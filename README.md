# API Golden Raspberry Awards

API REST que lê o CSV de indicados e vencedores da categoria Pior Filme e devolve os produtores com o menor e o maior intervalo entre prêmios consecutivos. O arquivo é carregado num SQLite em memória quando a aplicação sobe.

## Como executar

### Com Docker (recomendado)

Precisa apenas de Docker com o Compose. A aplicação roda no Laravel Octane com FrankenPHP e lê o CSV uma vez por worker.

```bash
docker compose up --build
```

Se a porta 8000 estiver ocupada: `APP_PORT=8080 docker compose up --build`.

### Sem Docker

Precisa de PHP 8.3 ou superior, com a extensão `pdo_sqlite`, e do Composer.

```bash
composer install
php artisan serve
```

Não é preciso criar `.env`, chave de aplicação nem banco. Neste modo o PHP inicia a aplicação a cada requisição, então o CSV é lido em toda chamada.

## Usando a API

```bash
curl http://127.0.0.1:8000/api/v1/producers/award-intervals
```

Resposta para o arquivo padrão:

```json
{
  "min": [{ "producer": "Joel Silver", "interval": 1, "previousWin": 1990, "followingWin": 1991 }],
  "max": [{ "producer": "Matthew Vaughn", "interval": 13, "previousWin": 2002, "followingWin": 2015 }]
}
```

- Documentação interativa (Swagger UI): http://127.0.0.1:8000/docs. A página carrega a interface por CDN, então o navegador precisa de acesso à internet.
- Contrato: [openapi.yaml](openapi.yaml).
- Health check: `GET /up`.

## Usando outro CSV

O arquivo padrão é [storage/app/Movielist.csv](storage/app/Movielist.csv).

**Com Docker:** o CSV é copiado quando o container inicia, e essa cópia vale até o próximo reinício. Não é preciso reconstruir a imagem.

Para substituir o arquivo em uso, sobrescreva `storage/app/Movielist.csv` e reinicie:

```bash
docker compose restart
```

Para apontar outro arquivo, copie-o para `storage/app/` e informe o nome (o `restart` não relê a variável):

```bash
MOVIES_CSV_PATH=storage/app/outro.csv docker compose up -d
```

**Sem Docker:** o caminho pode ser absoluto ou relativo à raiz do projeto.

```bash
MOVIES_CSV_PATH=/caminho/para/outro.csv php artisan serve
```

No PowerShell: `$env:MOVIES_CSV_PATH='C:\caminho\outro.csv'; php artisan serve`.

### Formato esperado

Separador `;` e cabeçalho com as colunas `year`, `title`, `studios`, `producers` e `winner`, em qualquer ordem. Vários produtores são separados por vírgula, `and` ou `&`. É vencedor o filme com `winner` igual a `yes`.

A aplicação **não sobe** e informa a linha e o motivo quando: o arquivo não existe, falta uma coluna no cabeçalho, o ano não é um número de 1950 até o ano atual, a linha tem colunas a menos ou colunas a mais preenchidas, `title`, `studios` ou `producers` está vazio, ou há quebra de linha dentro de um campo (em geral, uma aspa sem fechamento).

São aceitos: linhas em branco, BOM, quebra de linha CRLF e arquivos em Windows-1252, como os salvos pelo Excel. Um arquivo que misture UTF-8 e Windows-1252 é recusado quando a mistura é detectável: salve-o em UTF-8. Os limites da detecção estão em [docs/DECISOES.md](docs/DECISOES.md).

## Regras do cálculo

- O intervalo é medido entre vitórias consecutivas do mesmo produtor; quem tem uma única vitória não entra.
- Duas vitórias no mesmo ano geram intervalo 0.
- Empates entram todos, ordenados por `previousWin` e depois pelo nome, sem considerar acentos.
- Nomes que diferem só em maiúsculas, espaços ou na codificação Unicode dos acentos são o mesmo produtor; acentos diferenciam.
- Sem nenhum intervalo, a resposta é `200` com `{"min": [], "max": []}`.
- Linhas repetidas, com todos os campos equivalentes, contam uma vez. Linhas com o mesmo ano e título e dados diferentes impedem a aplicação de subir.

## Testes e qualidade

Há somente testes de integração, com um CSV por cenário em [tests/fixtures/](tests/fixtures/). A resposta é validada contra o `openapi.yaml`.

```bash
composer install
vendor/bin/phpunit           # testes
vendor/bin/pint --test       # formatação
vendor/bin/phpstan analyse   # análise estática
vendor/bin/deptrac analyse   # dependências entre camadas
scripts/smoke-octane.sh      # sobe o container e chama a API cinco vezes
```

A cobertura mínima de 90% em `app/` é verificada no CI (`php artisan test --coverage --min=90`, que exige PCOV). O que fica descoberto são principalmente guardas do domínio que nenhum CSV consegue disparar; não há teste escrito só para cobrir linhas.

## Estrutura

```
app/Domain/            regra de negócio, sem dependência do Laravel (ValueObjects/, Exceptions/)
app/Actions/           caso de uso
app/Contracts/         interface do repositório
app/Repositories/      leitura das vitórias e gravação dos filmes, com Eloquent
app/Data/              dados de um filme lido do CSV
app/Models/            models Movie e Producer
app/Imports/           leitura do CSV e carga do banco em memória
app/Exceptions/        erro de CSV inválido
app/Http/Controllers/  controller
app/Http/Resources/    formato da resposta
```

## Fora de escopo

Listagem de filmes e qualquer outro endpoint: o único requisito de API é o dos intervalos.

## Decisões e uso de IA

- [docs/DECISOES.md](docs/DECISOES.md): as decisões de projeto e seus motivos.
- [docs/ai/](docs/ai/): registro do uso de IA.
