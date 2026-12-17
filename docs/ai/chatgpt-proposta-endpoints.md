# Proposta de endpoints gerada pelo ChatGPT

> Texto gerado pelo ChatGPT a partir da especificação do projeto e usado como comparação no design. As referências de origem foram generalizadas.

## 1. Contexto e objetivo

A aplicação tem como objetivo disponibilizar uma API RESTful para consulta dos filmes indicados e vencedores da categoria Pior Filme do Golden Raspberry Awards, importando os dados de um arquivo CSV para um banco de dados embarcado em memória durante a inicialização.

O requisito funcional explícito da API é identificar os produtores que obtiveram dois prêmios consecutivos no menor e no maior intervalo de tempo, retornando todos os intervalos empatados nos extremos, conforme o contrato da especificação.

A proposta é manter a API enxuta, priorizando a aderência ao nível 2 de maturidade de Richardson, a precisão dos resultados, a qualidade do código e a separação de responsabilidades. Não há necessidade de implementar funcionalidades que não atendam ao escopo da aplicação.

## 2. Endpoints propostos

| Método | Endpoint | Finalidade | Prioridade |
|---|---|---|---|
| `GET` | `/api/v1/producers/award-intervals` | Obter os menores e maiores intervalos entre premiações consecutivas | Obrigatório |
| `GET` | `/api/v1/movies` | Listar filmes indicados e vencedores, com filtros opcionais | Recomendado |
| `GET` | `/api/v1/movies/{id}` | Consultar um filme específico | Recomendado, dispensável |
| `GET` | `/health` | Verificar a disponibilidade operacional da aplicação | Opcional |

A nomenclatura em inglês mantém a consistência com o contrato JSON da especificação. O prefixo `/api/v1` é uma escolha de organização e versionamento, não uma exigência da especificação. A URI exata do endpoint obrigatório também não é determinada pela especificação.

## 3. Detalhamento dos endpoints

### 3.1. `GET /api/v1/producers/award-intervals`

**Objetivo:** retornar os menores e maiores intervalos entre duas premiações consecutivas de um mesmo produtor, considerando todos os empates.

É o endpoint principal e atende ao único requisito funcional explicitamente enumerado na seção de requisitos da API.

#### Justificativa

- `producers` identifica o recurso de domínio analisado.
- `award-intervals` representa a informação derivada das premiações.
- `GET` representa uma operação de leitura, segura e idempotente.
- Os extremos mínimo e máximo são retornados juntos porque fazem parte da mesma análise e o contrato solicitado exige ambos na mesma resposta.
- O cálculo deve considerar todos os dados importados, sem filtros que alterem o escopo definido na especificação.

#### Resposta — HTTP 200 OK

Exemplo de contrato, com dados fictícios:

```json
{
  "min": [
    {
      "producer": "Producer 1",
      "interval": 1,
      "previousWin": 2008,
      "followingWin": 2009
    },
    {
      "producer": "Producer 2",
      "interval": 1,
      "previousWin": 2018,
      "followingWin": 2019
    }
  ],
  "max": [
    {
      "producer": "Producer 1",
      "interval": 99,
      "previousWin": 1900,
      "followingWin": 1999
    },
    {
      "producer": "Producer 2",
      "interval": 99,
      "previousWin": 2000,
      "followingWin": 2099
    }
  ]
}
```

Os nomes, tipos e estrutura dos campos devem respeitar o contrato definido na especificação, sem envelopes adicionais como `data`, `success` ou `metadata`.

| Campo | Tipo | Descrição |
|---|---|---|
| `min` | Array | Todos os intervalos que correspondem ao mínimo global |
| `max` | Array | Todos os intervalos que correspondem ao máximo global |
| `producer` | String | Nome do produtor |
| `interval` | Integer | Diferença em anos entre as duas premiações |
| `previousWin` | Integer | Ano da premiação anterior |
| `followingWin` | Integer | Ano da premiação seguinte |

Caso não existam produtores com pelo menos duas premiações válidas, a proposta é retornar HTTP 200 com arrays vazios:

```json
{
  "min": [],
  "max": []
}
```

#### Regras de negócio

1. Considerar somente filmes vencedores.
2. Identificar individualmente cada produtor associado ao filme.
3. Agrupar as vitórias por produtor.
4. Ordenar as vitórias cronologicamente.
5. Calcular os intervalos entre vitórias consecutivas, não entre todas as combinações possíveis de vitórias.
6. Identificar os extremos globais.
7. Retornar todos os intervalos que correspondam a cada extremo.

Por exemplo, um produtor premiado em 2000, 2003 e 2010 possui intervalos consecutivos de 3 e 7 anos. O intervalo de 10 anos não deve entrar no cálculo, pois essas premiações não são consecutivas.

Se houver apenas um intervalo válido no conjunto de dados, ele poderá aparecer tanto em `min` quanto em `max`.

A ordenação da resposta pode ser determinística (por produtor e anos), sem alterar o significado dos resultados.

### 3.2. `GET /api/v1/movies`

**Objetivo:** listar os filmes importados do CSV, incluindo indicados e vencedores.

#### Justificativa

- Atende à descrição geral da aplicação, que menciona a leitura de indicados e vencedores.
- Facilita a verificação dos dados utilizados para calcular os intervalos.
- Permite investigar inconsistências na importação e no processamento.
- Evita a criação de endpoints separados para cada combinação de filtros.

#### Query parameters opcionais

| Parâmetro | Tipo | Finalidade |
|---|---|---|
| `year` | Integer | Filtrar pelo ano |
| `winner` | Boolean | Filtrar vencedores ou não vencedores |
| `producer` | String | Filtrar pelo produtor |
| `studio` | String | Filtrar pelo estúdio |
| `title` | String | Buscar pelo título |

Filtros informados simultaneamente devem ser combinados de forma consistente. A semântica de correspondência textual (exata ou parcial, sensibilidade a maiúsculas) deve ser documentada.

#### Exemplos de requisições

```http
GET /api/v1/movies
GET /api/v1/movies?winner=true
GET /api/v1/movies?year=2018
GET /api/v1/movies?year=2018&winner=true
GET /api/v1/movies?producer=Producer%201
```

#### Resposta — HTTP 200 OK

Exemplo ilustrativo de um possível contrato:

```json
[
  {
    "id": 1,
    "year": 2018,
    "title": "Movie Title",
    "studios": ["Studio 1"],
    "producers": ["Producer 1", "Producer 2"],
    "winner": true
  }
]
```

| Status HTTP | Situação |
|---|---|
| `200 OK` | Consulta realizada, inclusive quando nenhum filme corresponde aos filtros (array vazio) |
| `400 Bad Request` | Parâmetro inválido |

Não criaria `/movies/winners`, pois a mesma necessidade é atendida por `/movies?winner=true`.

### 3.3. `GET /api/v1/movies/{id}`

**Objetivo:** consultar individualmente um filme importado.

#### Justificativa

Complementa o recurso de filmes, permitindo acessar a coleção ou um item específico. É dispensável caso a implementação seja limitada aos requisitos expressos da especificação.

```http
GET /api/v1/movies/1
```

| Status HTTP | Situação |
|---|---|
| `200 OK` | Filme encontrado |
| `404 Not Found` | Filme inexistente |
| `400 Bad Request` | Identificador inválido, se essa for a convenção adotada pela API |

O identificador pode ser gerado durante a importação. Como o banco é volátil, não se deve prometer estabilidade dos identificadores entre inicializações sem uma estratégia específica para isso.

### 3.4. `GET /health`

**Objetivo:** informar se a aplicação está disponível e apta a atender às consultas.

#### Justificativa

É um endpoint operacional, útil para monitoramento e diagnóstico. Não faz parte do domínio de filmes e premiações, portanto pode ficar fora do prefixo `/api/v1`.

Exemplo de resposta — HTTP 200 OK:

```json
{
  "status": "UP"
}
```

Pode verificar a disponibilidade do banco e a conclusão da importação inicial, retornando `503 Service Unavailable` caso a aplicação esteja executando, mas não esteja pronta para receber consultas.

Não é uma exigência da especificação. Caso o framework já disponibilize um mecanismo de health check, pode-se utilizá-lo sem implementar uma solução própria.

## 4. Endpoints que não seriam implementados

| Endpoint | Motivo |
|---|---|
| `POST /movies` | Não existe requisito de cadastro manual. |
| `PUT /movies/{id}` | Não existe requisito de atualização. |
| `PATCH /movies/{id}` | Não existe requisito de atualização parcial. |
| `DELETE /movies/{id}` | Não existe requisito de exclusão. |
| `POST /import` | A importação deve ocorrer na inicialização. |
| `GET /movies/winners` | Redundante com o filtro `winner=true`. |
| `GET /producers/min-interval` | Já contemplado pelo endpoint principal. |
| `GET /producers/max-interval` | Já contemplado pelo endpoint principal. |
| `POST /auth/login` | Não existe requisito de autenticação. |

Implementar funcionalidades adicionais sem necessidade aumenta a complexidade, a quantidade de código a ser revisado e a superfície de possíveis problemas.

## 5. Aderência ao nível 2 de maturidade de Richardson

| Nível | Característica | Aplicação na proposta |
|---|---|---|
| 0 | HTTP como transporte | Superado |
| 1 | Identificação de recursos por URIs | Recursos de filmes e intervalos de premiações |
| 2 | Uso adequado de métodos e semântica HTTP | `GET`, códigos de status e representação dos recursos |
| 3 | Hypermedia (HATEOAS) | Não exigido |

Uma API exclusivamente de leitura pode atender ao nível 2 de Richardson. Não é necessário criar um CRUD completo nem utilizar todos os verbos HTTP.

A proposta utiliza URIs orientadas a recursos, métodos HTTP adequados à operação, códigos de status coerentes e representações JSON. Operações de leitura não devem produzir alterações nos dados de domínio.

## 6. Organização arquitetural sugerida

A arquitetura deve ser proporcional ao tamanho do problema, sem depender de uma linguagem ou framework específico.

```mermaid
flowchart TD
    C[Controllers] --> M[MovieService]
    C --> A[AwardIntervalService]
    M --> R[Repositories]
    A --> R
    R --> D[(Banco embarcado em memória)]
    I[CSV Importer] --> R
```

| Componente | Responsabilidade |
|---|---|
| Controllers | Receber requisições, validar parâmetros e produzir respostas HTTP |
| MovieService | Coordenar as consultas de filmes, quando houver lógica de aplicação relevante |
| AwardIntervalService | Coordenar e/ou executar o cálculo dos intervalos de premiações |
| Repositories | Encapsular o acesso aos dados persistidos |
| CSV Importer | Ler, interpretar, validar e importar o CSV na inicialização |
| Banco de dados | Armazenar os dados em memória, sem instalação externa |
| DTOs / Schemas | Definir os contratos de entrada e saída da API, quando aplicável |

A lógica de cálculo não deve ficar no controller. A estratégia concreta de cálculo pode utilizar consultas SQL ou processamento na aplicação, desde que seja correta, legível e eficiente. Não é necessário introduzir abstrações sem benefício concreto.

A importação deve ocorrer antes de a aplicação estar pronta para atender às consultas. Recomenda-se evitar disponibilizar dados parcialmente importados quando houver falha de leitura ou persistência.

## 7. Cenários de testes de integração

A especificação solicita **somente testes de integração**. Eles devem verificar se os dados retornados correspondem aos fornecidos. Além disso, a especificação informa que outros conjuntos de dados serão utilizados.

| Cenário | Comportamento esperado |
|---|---|
| CSV original | Retornar os resultados esperados a partir dos dados fornecidos |
| Produtor com apenas uma vitória | Não participa do cálculo |
| Produtor com três ou mais vitórias | Considerar apenas os intervalos entre vitórias consecutivas |
| Empate no menor intervalo | Retornar todos os intervalos empatados |
| Empate no maior intervalo | Retornar todos os intervalos empatados |
| Múltiplos produtores no mesmo filme | Contabilizar individualmente cada produtor |
| Filmes fora da ordem cronológica | Ordenar antes de calcular os intervalos |
| Filme indicado, mas não vencedor | Desconsiderar no cálculo dos intervalos |
| Nenhum vencedor | Retornar arrays vazios |
| Apenas um intervalo válido | Retornar o intervalo tanto em `min` quanto em `max` |
| Duas vitórias distintas no mesmo ano | Considerar intervalo zero, conforme interpretação proposta |
| CSV alternativo | Calcular dinamicamente, sem resultados fixos |
| CSV inválido | Tratar explicitamente a falha de importação |
| Consulta de filmes sem correspondência | Retornar HTTP 200 e coleção vazia |
| Consulta com filtro inválido | Retornar o erro HTTP definido no contrato |
| Consulta individual inexistente | Retornar HTTP 404, se o endpoint for implementado |

Os testes devem exercitar a integração da API, da importação e da persistência real em memória, utilizando conjuntos de dados controlados e independentes. Os cenários específicos dos endpoints opcionais só são necessários se eles forem implementados.

## 8. Decisões a validar e documentar

A especificação não determina todos os detalhes de implementação. Portanto, as seguintes escolhas devem ser explicitadas no README e ajustadas após a inspeção do CSV real:

- URI do endpoint obrigatório e estratégia de versionamento.
- Inclusão ou não dos endpoints recomendados e opcionais.
- Formato exato da listagem de filmes, filtros e identificadores.
- Formato e separadores dos campos com múltiplos produtores e estúdios, conforme o CSV.
- Tratamento de registros duplicados, campos vazios e dados inválidos.
- Tratamento de duas premiações distintas no mesmo ano (intervalo zero na proposta).
- Comportamento quando não há intervalos válidos (arrays vazios na proposta).
- Ordenação determinística dos resultados.
- Estratégia de erro durante a importação inicial.

O arquivo CSV não foi disponibilizado nesta análise. Por esse motivo, os campos da listagem de filmes e as regras de interpretação não descritas na especificação são sugestões, não conclusões sobre a estrutura real dos dados.

## 9. Entregáveis complementares

### Obrigatórios conforme a especificação

- API RESTful baseada no nível 2 de Richardson.
- Importação automática do CSV na inicialização.
- Banco de dados embarcado em memória, sem instalação externa.
- Endpoint de intervalos conforme o contrato especificado.
- Somente testes de integração.
- README com instruções de execução da aplicação e dos testes.
- Código-fonte em repositório Git.
- Registro das interações com ferramentas de inteligência artificial, por exemplo, logs, prompts, skills utilizadas ou histórico de interações.

### Recomendados, não obrigatórios

- Documentação OpenAPI/Swagger.
- Tratamento consistente de erros HTTP.
- Documentação das decisões de domínio e casos de borda.
- Instruções para executar a aplicação com conjuntos de dados alternativos.

## 10. Recomendação final

Implementaria prioritariamente `GET /api/v1/producers/award-intervals`, seguido de `GET /api/v1/movies`. Se houver benefício concreto e baixo custo de implementação, acrescentaria `GET /api/v1/movies/{id}` e `GET /health`.

Não adicionaria autenticação, microsserviços, mensageria, cache distribuído ou abstrações arquiteturais excessivas. O foco da entrega deve ser a maturidade das decisões técnicas, a precisão dos resultados com diferentes conjuntos de dados, a legibilidade do código e a qualidade dos testes de integração, e não a complexidade da solução.

