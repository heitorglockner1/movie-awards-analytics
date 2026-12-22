# Decisões de projeto: Movie Awards Analytics

Registro das decisões de arquitetura deste projeto. Cada seção traz o contexto, as decisões tomadas e o motivo de cada uma. As alternativas e as justificativas foram discutidas com agentes de IA, antes e durante a implementação; aprovei, modifiquei ou rejeitei cada uma, e parte dos motivos foi redigida por eles.

## 1. Stack e ciclo de vida do banco em memória

**Contexto.** A especificação pede banco em memória, com SGBD embarcado, populado a partir do CSV ao iniciar a aplicação e sem instalação externa. Em plataformas de processo persistente, como a JVM, a aplicação sobe uma vez e o banco continua vivo entre requisições. No PHP, com PHP-FPM ou `php artisan serve`, cada requisição inicia e encerra a aplicação: um SQLite `:memory:` populado numa requisição não existe na seguinte.

**Decisões.**

- **Stack: PHP com Laravel.** Motivo: é o framework com que tenho mais familiaridade, e preferi não introduzir ferramenta nova.
- **Carga do CSV: no boot da aplicação, com dois modos de execução.**
  - `php artisan serve`: o boot roda a cada requisição, então o CSV é lido a cada chamada. Não exige nada além do PHP.
  - Laravel Octane com FrankenPHP, via Docker: o boot roda uma vez por worker e o CSV é lido uma vez, como numa aplicação de processo persistente.
  - O código de carga é o mesmo nos dois modos; muda só o servidor.
  - Motivo: a especificação pede a leitura do CSV ao iniciar a aplicação, e com o Octane a aplicação inicia uma vez, como numa plataforma de processo persistente. Há também o desempenho: sem servidor persistente, o custo da carga se repete em toda requisição e cresce com o tamanho do arquivo. O modo `artisan serve` continua disponível para quem não tiver Docker.
  - O modo Docker sobe com `docker compose up --build`, e não só com um `Dockerfile`, que exigiria um `docker run` longo, com porta, volume e variável. Motivo: o Docker Compose reúne porta, volume e variável, e um comando constrói e sobe a aplicação a partir do `Dockerfile`.
  - **No container, o CSV é copiado na partida**, para fora do volume, pelo `scripts/docker-entrypoint.sh`, e todos os workers leem só essa cópia. A reciclagem padrão do Octane é mantida. Trocar o arquivo passa a valer após `docker compose restart`. Alternativas descartadas: desligar a reciclagem (com `--max-requests=0` o worker não atende nada, e um limite muito alto perde a proteção) e apenas documentar o reinício (as respostas poderiam misturar dados antigos e novos). Motivo: garante a consistência dos dados durante todo o ciclo de vida do container, sem abrir mão da proteção contra vazamentos de memória.
  - Em consequência: Dockerfile com FrankenPHP e Octane, e um script que sobe o container e verifica, entre outras coisas, que o banco em memória continua populado entre requisições (seção 5).
- **Caminho do CSV: configurável.** O código lê `config('movies.csv_path')`, que vem da variável de ambiente `MOVIES_CSV_PATH`; o padrão é o CSV incluído no projeto. Motivo: a aplicação precisa aceitar outros arquivos, e trocar o CSV não deve exigir alteração de código nem rebuild da imagem Docker. Os testes de integração usam o mesmo mecanismo para carregar cenários próprios.
- **O CSV incluído fica em `storage/app/Movielist.csv`.** Motivo: seguir o padrão do framework.

## 2. Camadas e responsabilidades

**Contexto.** O projeto tem um único endpoint. Colocar tudo no controller mistura responsabilidades; criar uma interface para cada classe seria desproporcional ao tamanho do problema.

**Decisões.**

- **Organização: estrutura padrão do Laravel, com o domínio isolado.**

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

  Existe uma única interface, a do repositório, porque ela é a fronteira com o banco; as demais classes são concretas. Ela fica em `app/Contracts`, nome que o próprio Laravel usa para as suas (`Illuminate\Contracts`), separada da implementação: assim o Deptrac consegue impedir que a action dependa do Eloquent.

  Esta organização substitui a hexagonal leve (`Domain`, `Application`, `Infrastructure`, `Http`) adotada no início. Motivo: fora da estrutura padrão do framework, um desenvolvedor Laravel que pegasse o projeto ficaria perdido. A nova organização equilibra a familiaridade com o Laravel, a clareza das responsabilidades e o desacoplamento, sem adicionar complexidade: a regra de negócio continua isolada e verificada pelo Deptrac, e a interface do repositório preserva a inversão de dependências.
- **Nomes: convenções do Laravel, com o tipo da classe no nome.** `Controller`, `Resource`, `ServiceProvider`, `Action`, `Repository` e `Exception` como sufixo; `Data` para DTOs (`MovieData`) e `Result` para objetos de resultado (`AwardIntervalsResult`). Models não levam sufixo, como no framework. Value Objects também não: o tipo é dado pela pasta `Domain/ValueObjects`, como acontece com `Models`, e um sufixo `ValueObject` alongaria as assinaturas sem acrescentar informação. Motivo: quem conhece Laravel identifica o papel de cada classe pelo nome ou pela pasta.
- **Carga do CSV: leitura, gravação e orquestração em classes separadas.**
  - `MovieCsvReader` (`Imports`) lê, interpreta e valida o arquivo e devolve `list<MovieData>`. Motivo: leitura, interpretação e validação pertencem à mesma responsabilidade, o formato do arquivo; a validação depende do cabeçalho e do número da linha que a leitura produz.
  - `MovieRepository` (`Repositories`) grava os filmes, produtores e créditos em blocos, numa transação. Motivo: a persistência tem outro motivo para mudar, o schema. Fica num repository próprio, sem interface: o único consumidor é o loader, e não há dependência a inverter. O `EloquentWinningProducerRepository` não recebe a escrita porque implementa a interface de leitura usada pelo domínio.
  - `MovieDatabaseLoader` (`Imports`) roda as migrations, chama o reader e entrega o resultado ao repository. Motivo: ele deve cuidar apenas da orquestração da inicialização do banco, sem conhecer o formato do arquivo nem o schema.
  - `MovieData` fica em `app/Data`. Motivo: representa dados já normalizados (ano numérico, produtores separados, vencedor como booleano) e independentes do formato CSV, o que evita vincular conceitualmente o repository à importação; `Imports` depende de `Repositories` (o loader chama o `MovieRepository`), mas não o contrário, e os dois usam `Data`. Com o DTO dentro de `Imports`, o repository passaria a depender de `Imports`, e as duas pastas formariam um ciclo.
  - No `artisan serve`, a validação antes de o servidor subir usa só o `MovieCsvReader`.
- **Modelo de dados: `movies`, `producers` e `movie_producer`.** Motivo: filmes e produtores têm relacionamento N para N, e as três tabelas tornam simples associar vários produtores a vários filmes. A separação dos nomes ("A, B and C") acontece uma única vez, na importação. Estúdios ficam como texto em `movies`, porque nenhum endpoint consulta estúdio.
- **Cálculo dos intervalos: classe PHP pura, no `Domain`.** O repositório entrega as vitórias (produtor e ano) numa lista, sem garantia de ordem. A calculadora ordena todas por ano e as percorre uma vez: a vitória anterior de cada produtor é a última vista dele, e o menor e o maior intervalo, com os empates, são acompanhados durante a passada. Só vira `AwardInterval` o intervalo que entra em `min` ou em `max`. A fórmula e as invariantes (mesmo produtor, anos em ordem) ficam em `ProducerWin::yearsSince()` e valem para todo par, vire ele objeto ou não. Motivo: mantém a regra de negócio fora da infraestrutura, coerente com o domínio isolado, e legível numa revisão. A passada única responde à issue do cliente sobre o número de loops; a ordenação global foi preferida à ordenação por produtor porque, com a mesma complexidade na prática, guarda só a última vitória de cada produtor e não tem loop aninhado. O resultado não depende da ordem em que o banco devolve os dados, pelo mesmo raciocínio da ordem das entradas (seção 4); por isso o repositório não entrega as vitórias já ordenadas, nem por `cursor()`, o que levaria parte da regra para o SQL em troca de alguns KB de memória. Calcular no SQL com `LAG()` levaria a regra para dentro da query e prenderia o código ao dialeto do SQLite.

## 3. Regra de negócio e casos de borda

**Contexto.** O resultado precisa estar correto também com dados que o CSV incluído não cobre. A especificação não trata de entradas inválidas nem de registros repetidos: as regras desta seção sobre erros, como recusar campo com quebra de linha, limitar o ano a uma faixa e recusar registros conflitantes, são premissas do projeto, e não exigências dela.

**Leituras da especificação.**

- "Prêmios consecutivos" são vitórias vizinhas na linha do tempo do produtor: vitórias em 1990, 1995 e 2000 geram dois intervalos (5 e 5), nunca 10.
- Em caso de empate, todos os produtores com o menor (ou maior) intervalo entram na lista.
- Cada entrada da resposta é um par de vitórias, não um produtor: o mesmo produtor pode aparecer em `min` e em `max`, ou mais de uma vez na mesma lista.
- Produtor com uma única vitória não tem intervalo e não entra no resultado.

**Decisões.**

- **Duas vitórias do mesmo produtor no mesmo ano: intervalo 0.** Motivo: a especificação fala em prêmios, e dois prêmios no mesmo ano são os dois prêmios obtidos mais rápido. Ignorar a repetição descartaria um prêmio sem aviso.
- **Separadores na coluna de produtores: vírgula, `and` e `&`.** No CSV incluído o `&` não aparece nessa coluna; a regra vale para os outros arquivos. Motivo: imagino que ninguém teria `&` no nome.
- **Identidade do produtor: comparação tolerante.** Dois nomes são o mesmo produtor quando coincidem depois de remover espaços das pontas, reduzir espaços repetidos a um e ignorar maiúsculas e minúsculas. Acentos são mantidos, porque "José" e "Jose" podem ser pessoas diferentes. A tabela `producers` guarda o nome para exibição e a chave de comparação, com índice único na chave, e a resposta mostra o nome na forma em que apareceu primeiro. Motivo: com comparação exata, uma variação de digitação criaria um segundo produtor, dividiria as vitórias entre os dois e produziria um intervalo errado sem nenhum aviso. Pelo mesmo motivo, o nome é convertido para uma única forma Unicode (NFC): o "é" gravado como um caractere e o gravado como "e" mais acento são o mesmo.
- **Nenhum produtor com duas vitórias: `200` com listas vazias** (`{"min": [], "max": []}`). Motivo: o retorno fica estável, com o mesmo formato em qualquer cenário. `404` indicaria que o recurso não existe, e `204` obrigaria quem chama a tratar uma resposta sem corpo.
- **CSV com problema: a aplicação não sobe, e a mensagem aponta a linha e o motivo** (por exemplo, "linha 37: ano inválido 'abc'"). Valem como erro: arquivo inexistente, cabeçalho sem as colunas esperadas, ano não numérico ou fora do intervalo aceito e linha com colunas faltando. Motivo: o que mais importa aqui é a precisão do resultado, e pular uma linha de vencedor mudaria o resultado sem aviso. É também a regra mais simples de explicar. Num sistema em produção com importações grandes, a alternativa seria pular a linha ruim e expor um relatório das linhas rejeitadas.
- **Ano aceito: de 1000 a 9999.** Motivo: o objetivo da validação é evitar erros de formato, como `20150`, e não impor uma restrição temporal que não existe na especificação. Anos no futuro são aceitos. Um erro que caia dentro da faixa continua passando. A regra anterior, de 1950 até o ano atual, impedia a aplicação de subir com um filme de ano futuro, como relatou o cliente.
- **CSV inválido no `artisan serve`: validado antes de o servidor iniciar.** Nesse modo o arquivo é lido a cada requisição, e não na partida; por isso o comando `serve` valida o CSV e aborta com a mensagem no terminal. Se o arquivo mudar depois, a requisição responde com erro. Motivo: é a única opção que cumpre as decisões anteriores nos dois modos de execução.
- **Arquivo que não está em UTF-8: convertido de Windows-1252.** A conversão só acontece quando o conteúdo não é UTF-8 válido; é a codificação que o Excel em português costuma usar ao salvar CSV. O risco aceito é um arquivo em outra codificação sair com nomes corrompidos. Motivo: parte-se do pressuposto de que quem envia um CSV é leigo.
- **Codificações misturadas: erro, com linha e orientação para salvar em UTF-8.** Vale quando o arquivo não é UTF-8 válido e também contém caracteres UTF-8 de mais de um byte; a linha apontada é a primeira fora de UTF-8. Motivo: a integridade dos dados é mais importante que a tolerância a arquivos inconsistentes, e tentar adivinhar a codificação arrisca retornar resultados incorretos sem aviso.
  - A detecção é por bytes e não pega toda inconsistência. Um trecho Windows-1252 cujos bytes formem UTF-8 válido (como "É’") passa num arquivo UTF-8; texto já corrompido antes de o arquivo ser salvo é lido como está; outras codificações são lidas como Windows-1252.
  - Há também o falso positivo: um arquivo todo em Windows-1252 que tenha uma dessas sequências é recusado, e salvá-lo em UTF-8 resolve.
- **Linha com colunas a mais: erro, com linha e motivo.** Colunas extras vazias no fim da linha são ignoradas. Motivo: o CSV deve sempre estar no formato correto, premissa adotada nas demais regras de leitura.
- **`title`, `studios` ou `producers` vazio: erro, com linha e motivo.** `winner` vazio continua contando como não vencedor. Motivo: parte-se sempre do pressuposto de que o CSV virá com todos os dados preenchidos.
- **Quebra de linha dentro de um campo: erro, com linha e motivo.** Vem de uma aspa sem fechamento. Motivo: sem o erro, as linhas seguintes somem e o resultado sai errado.
- **O que não é erro.** Linhas em branco são ignoradas, o BOM no início do arquivo é removido, a quebra de linha CRLF é aceita, e `winner` conta como vencedor quando vale `yes`, sem diferenciar maiúsculas e minúsculas e sem considerar espaços nas pontas; qualquer outro valor, inclusive vazio, conta como não vencedor.
- **Registro repetido: contado uma vez, só quando equivalente em todos os campos.** A comparação é feita depois da normalização: `title` e `studios` sem diferenciar espaços repetidos, maiúsculas ou forma Unicode; `producers` pela identidade de cada nome, sem importar a ordem ou o separador; `winner` como vencedor ou não. A ordem dos estúdios conta, porque eles são guardados como texto. Motivo: a linha repetida contaria a mesma vitória duas vezes e criaria um intervalo 0; usar só ano e título para identificá-la poderia descartar informações legítimas. Filmes diferentes do mesmo produtor no mesmo ano continuam contando como vitórias distintas.
- **Registros conflitantes (mesmo ano e título, com outros dados diferentes): erro, com as duas linhas.** Motivo: nenhuma informação deve prevalecer sem aviso, e o arquivo não diz qual está certa. O custo aceito é recusar dois filmes distintos com o mesmo título no mesmo ano, e arquivos com uma linha por produtor do mesmo filme.

## 4. API no nível 2 de Richardson

**Contexto.** O nível 2 exige recursos identificados por URI, verbos HTTP usados com seu significado e códigos de status corretos. O nível 3 (links na resposta) não é pedido.

**Decisões.**

- **Endpoints: só o de intervalos, mais o health check que o Laravel já oferece (`/up`).** Motivo: a melhor estrutura possível dentro do escopo esperado. O único requisito de API é o dos intervalos, e cada endpoint a mais é mais código para revisar e testar. O `/up` não custa nada, indica se a aplicação subiu com o CSV carregado (a importação falha na subida) e é usado pelo teste do modo Octane para saber quando o container está pronto. A listagem de filmes fica registrada no README como fora de escopo.
- **URL: `GET /api/v1/producers/award-intervals`.** O recurso são os intervalos entre prêmios dos produtores. Motivo da versão na URL: custa uma linha, e o contrato da resposta foi definido externamente; uma mudança futura vira `v2` sem quebrar quem usa a `v1`.
- **Erros: sempre em JSON nas rotas sob `/api`.** O Laravel já responde 404 para rota inexistente e 405 para verbo não suportado; por padrão, em JSON só quando o cliente envia `Accept: application/json`, e em HTML nos demais casos. A aplicação usa o `shouldRenderJsonWhen`, recurso documentado do framework, para responder JSON em qualquer erro sob `/api`. Motivo: é comum testar uma API com `curl` ou pelo navegador, sem esse cabeçalho, e uma página HTML de erro passa a impressão de que os erros não são tratados.
- **Documentação: `openapi.yaml` escrito à mão, servido com Swagger UI.** O contrato da resposta vem da especificação, e o arquivo é a cópia fiel dele (abordagem contract-first). Motivo: gerar a documentação por anotações no código, como no L5-Swagger, deixa os controllers carregados de atributos, muitas vezes maiores que o próprio código. Um teste de integração valida a resposta real contra o `openapi.yaml`, o que impede que o contrato e o código divirjam.
- **Ordem das entradas: explícita no domínio, cronológica.** Dentro de `min` e de `max`, as entradas saem por `previousWin` e, no empate, pelo nome do produtor. Motivo: a ordem dos empates é regra de negócio, então fica no domínio, documentada e verificada pelos testes, em vez de depender do `ORDER BY` da query e da forma como o banco compara textos. A ordem cronológica foi escolhida porque um intervalo é uma medida de tempo. Na comparação dos nomes os acentos são ignorados, para "Álvaro" não sair depois de "Zed"; isso não muda a identidade do produtor, em que os acentos contam. Motivo: resolve o caso realista sem criar requisito, como a extensão `intl`, para quem for executar.
- **Corpo dos erros: padrão do Laravel, `{"message": "..."}`.** Motivo: é o formato que o framework já produz ao renderizar erros em JSON; o formato do RFC 9457 exigiria tratamento próprio, com ganho pequeno neste escopo.
- **Swagger UI em `/docs`, carregado por CDN com versão fixa.** Fica fora de `/api`, onde todas as respostas são JSON. Motivo: dispensa Node e etapa de build no projeto. Em troca, a página exige acesso à internet no navegador de quem a abre.

## 5. Testes de integração

**Contexto.** A especificação pede somente testes de integração, que garantam que os dados obtidos correspondem aos fornecidos. A aplicação também precisa funcionar com outros arquivos.

**Decisões.**

- **Cenários: um arquivo CSV por cenário, em `tests/fixtures/`.** O teste principal usa o CSV incluído; cada caso de borda (empate, duas vitórias no mesmo ano, nenhum vencedor, CSV inválido etc.) tem um arquivo próprio, com nome que descreve o cenário. Motivo: o teste fica curto e focado na verificação, e os dados ficam no mesmo formato dos arquivos reais. Como o CSV não aceita comentários, o nome do arquivo e o nome do teste explicam o cenário.
- **Validação contra o `openapi.yaml`: `hotmeteor/spectator`.** A validação é uma asserção dentro do próprio teste. A alternativa, `league/openapi-psr7-validator`, exigiria converter a resposta para PSR-7 e cobre só o OpenAPI 3.0. Motivo: sustenta melhor o que já foi definido até aqui.
- **Modo Octane: script de verificação, executado também no CI.** O `scripts/smoke-octane.sh` sobe o container, espera o `/up` responder, chama o endpoint cinco vezes e confere o resultado esperado; depois troca o CSV, confere que a resposta não muda antes do reinício e que reflete o novo arquivo depois de `docker compose restart`, e derruba o container. Usa uma cópia do CSV, sem alterar o incluído. O mesmo script roda no GitHub Actions, junto com a suíte do PHPUnit, a cada push. Motivo: os testes do PHPUnit rodam dentro do mesmo processo e não passam pelo Octane; só um teste contra o container real prova que o banco em memória continua populado entre requisições. Um teste do PHPUnit dependente de um container já em execução seria pulado em silêncio quando o container não estivesse no ar.
- **Cobertura: mínimo de 90% das linhas em `app/`, verificado no CI** (`php artisan test --coverage --min=90`, com PCOV). Rodar os testes localmente não exige driver de cobertura. Regra que vem antes do número: nenhum teste existe só para cobrir linhas. Cada teste corresponde a um cenário ou a uma decisão deste documento. Uma linha que só seria coberta por um teste artificial é código a remover, ou fica descoberta com justificativa. Motivo do número: com testes só de integração num projeto pequeno, 90% deixa folga apenas para código defensivo e acusa um cenário inteiro esquecido, o que 80% deixaria passar.
- **Framework de teste: PHPUnit.** Motivo: é o framework com que tenho experiência e é conhecido por qualquer revisor PHP; o Pest seria ferramenta nova, pelo mesmo critério da escolha do Laravel.

## 6. Uso de IA e registro das interações

**Contexto.** O projeto foi desenvolvido com IA, e a especificação pede que o repositório guarde um registro das interações com o agente.

**Decisões.**

- **Registro: curado em `docs/ai/`, com históricos filtrados.** O `docs/ai/README.md` é a porta de entrada: como a IA foi usada em cada fase, o que ela propôs, o que foi decidido e onde a proposta foi corrigida. Os históricos anexos são registros representativos, filtrados e anonimizados: saem o contexto injetado pelo ambiente (dados da conta, instruções globais, lista de skills e conectores), o raciocínio interno da IA e o que identifica pessoas, empresas ou outros projetos, e uma checagem falha se sobrar algum termo de uma lista mantida fora do repositório. A fase de design está representada por este documento. Motivo da filtragem: o repositório é público e não deve liberar dado pessoal ou de outros projetos. Motivo do formato: o registro curado mostra o uso crítico da IA de forma legível, e os históricos permitem conferi-lo.
- **`CLAUDE.md` no repositório.** Instruções do projeto para o agente, derivadas deste documento: o domínio não depende do Laravel, só há testes de integração, o contrato está no `openapi.yaml`, entre outras. Motivo: a IA trabalha guiada por regras explícitas do projeto, e não por pedidos soltos. Minhas preferências de trabalho com o agente ficam fora do arquivo, porque são preferências minhas, e não regras do projeto.
- **Comparação com outra IA.** Uma proposta de endpoints gerada pelo ChatGPT fica em `docs/ai/`, e o README da pasta registra o que foi aproveitado e o que foi recusado. Motivo: mostra o uso de mais de uma ferramenta com avaliação crítica das respostas.
- **Revisão de código pela IA, registrada.** Ao final da implementação, a IA revisou o código com o `/code-review` do Claude Code, em duas rodadas (`high` e `ultra`), e o registro traz cada apontamento com a decisão tomada e o motivo. Motivo: aplicar ao projeto o ciclo de uma revisão de código tradicional.
- **Laravel Boost como dependência de desenvolvimento.** Pacote oficial do Laravel para agentes de IA: servidor MCP, diretrizes e skills carregadas sob demanda. O agente consulta a documentação da versão instalada do Laravel e enxerga rotas, schema e logs do projeto. Motivo: reduz o risco de a IA usar APIs de outra versão do framework e segue o padrão do próprio Laravel. O Boost é instalado antes de o `CLAUDE.md` receber as regras do projeto; as diretrizes dele refletem o Laravel tradicional, e onde conflitarem com este documento (pastas do domínio, actions, contratos e importação; models usados só por `Repositories`), este documento prevalece. Cada conflito resolvido é registrado em `docs/ai/`.
- **Arquivos do Boost só para o Claude Code.** Entram no repositório o `CLAUDE.md`, o `boost.json` e as skills de Laravel e de testes em `.claude/skills/`; o `.mcp.json` fica fora, porque contém um caminho da máquina local (`php artisan boost:install` o recria). Arquivos para outros agentes, como o `AGENTS.md`, não são gerados. Motivo: o projeto tem um só autor, que usa o Claude Code.
- Skills da comunidade (testes com Pest, clean architecture voltada a Symfony e similares) ficaram de fora: conflitam com decisões já tomadas, e instruções de terceiros executadas pelo agente exigiriam auditoria completa antes do uso.
- Uma skill própria (gerar cenário de teste) foi considerada e ficou de fora, para manter o foco no escopo do projeto.

## 7. README, repositório e commits

**Decisões.**

- **Idioma: código e commits em inglês; documentação em português.** Classes, métodos, funções, variáveis e mensagens de commit em inglês, assim como os campos do contrato JSON e os prefixos dos commits. README, este documento e `docs/ai/` em português, a língua do autor e de quem o projeto se destina a ser lido.
- **Commits pequenos, no padrão Conventional Commits** (`feat:`, `test:`, `docs:` etc.), um passo por commit. Motivo: o histórico mostra a ordem do trabalho (decisões, domínio, importação, API, testes, Docker, CI) e facilita a revisão.
- **Versões: a versão estável mais recente do Laravel compatível com PHP 8.3, e PHP 8.3 na imagem Docker.** Motivo: o modo `artisan serve` precisa rodar no ambiente de quem for executar, e exigir uma versão de PHP muito recente dificultaria isso.
- **Esqueleto do Laravel enxuto.** Sai tudo o que o projeto não usa: rota `/` e página de boas-vindas, model `User` com factory, seeder e migrations padrão, arquivos de Node e Vite, testes de exemplo, arquivos de configuração que só repetem o padrão do framework e dependências sem uso. A aplicação roda sem `.env`; o `.env.example` existe só para o desenvolvimento, porque o Boost exige o ambiente `local`. Motivo: não faz sentido deixar lixo no projeto.
- **Autor dos commits: meu e-mail atual.** O endereço fica público no histórico do repositório; com o nome no `LICENSE`, é a exceção à regra de não publicar dados pessoais (seção 6).
- **Licença: MIT, em nome do autor.** Motivo: coerente com o `composer.json` e usual num portfólio. Cobre o código, e não os dados do CSV.
- **A especificação original, em PDF, não é versionada.**
- **O CSV que veio com ela é versionado, com a origem declarada no README.** Motivo: a aplicação roda com um comando, e o teste principal confere os dados fornecidos, como a especificação pede. O arquivo não traz licença própria.
- **CI no GitHub Actions**, rodando a suíte do PHPUnit e o script do modo Octane a cada push (ver seção 5).

## 8. Padrões de projeto e boas práticas de código

**Contexto.** Só entra padrão que resolve um problema que este projeto tem.

**Decisões.**

- **Padrões adotados.**

  ```
  Http            AwardIntervalsController (ação única) ──► AwardIntervalsResource
                           │
  Actions         GetProducerAwardIntervalsAction (caso de uso)
                           │ depende da interface
  Contracts       WinningProducerRepository
                           ▲ implementada por
  Repositories    EloquentWinningProducerRepository ──► Models Movie · Producer
  Imports         MovieDatabaseLoader: MovieCsvReader ──► MovieData ──► MovieRepository ──► Models
  Domain          AwardIntervalCalculator · ProducerWin · AwardInterval · ProducerName
  ```

  | Padrão | Papel no projeto |
  |---|---|
  | Repository (interface e implementação) | O caso de uso obtém as vitórias por uma interface, sem conhecer o banco |
  | Use Case | Uma classe por ação do sistema, com um único método público |
  | Value Object | `ProducerWin`, `AwardInterval` e `ProducerName` são imutáveis e não aceitam estado inválido |
  | Single Action Controller | O controller tem só `__invoke` e delega ao caso de uso |
  | API Resource | Transforma o resultado no JSON do contrato, sem o envelope `data` |
  | Injeção de dependência | Dependências recebidas pelo construtor; o container do Laravel liga a interface à implementação |

- **Fora de propósito.**
  - Facades e helpers do Laravel (`DB::`, `config()`) em `Domain`, `Actions` e `Contracts`: escondem dependências. São permitidos em `Repositories`, `Models`, `Imports`, `Http` e `Providers`. Os providers entram porque integram a aplicação com o framework; contrariar as convenções do Laravel ali sacrificaria a legibilidade sem ganho arquitetural.
  - Classes base genéricas (`BaseRepository`, `BaseService`): abstração sem um segundo uso que a justifique.
  - CQRS, eventos de domínio, Specification, Strategy e Factory: nenhum resolve um problema presente neste projeto.

- **Convenções de código PHP.**
  - `declare(strict_types=1);` em todos os arquivos: nas chamadas e nos retornos desses arquivos, um escalar de tipo errado gera `TypeError` em vez de ser convertido (a exceção é `int` para `float`). Operadores e comparações continuam com as conversões usuais do PHP.
  - Classes `final` por padrão: herança só onde foi planejada. Como há apenas testes de integração, não há mocks que dependam de herança.
  - Value Objects como `final readonly class`: imutáveis por garantia da linguagem.
  - Tipos declarados em parâmetros, retornos e propriedades; arrays documentados com PHPDoc (`list<AwardInterval>`).
  - Construtores nomeados nos Value Objects, como `AwardInterval::between($previousWin, $followingWin)`, que calcula o intervalo e garante a ordem dos anos.
  - Exceções específicas, como `InvalidMovieFileException` com número da linha e motivo, em vez de `Exception` genérica.
  - Constantes para nomes de colunas, separador e valor de vencedor do CSV, concentradas no `MovieCsvReader`.
  - Comentários apenas para explicar o porquê; nada de comentário que repete o código ou docblock que repete tipo declarado.
  - Retorno antecipado em vez de `if/else` aninhado.

- **Ferramentas de qualidade, executadas no CI e bloqueantes.**
  - Laravel Pint: formatação no padrão do Laravel, aplicando também `declare_strict_types` e `final_class`, para que as convenções acima não dependam de memória.
  - Larastan (PHPStan com suporte ao Laravel), nível 8 ou superior e sem baseline: num projeto novo, uma lista de erros ignorados esconderia problemas em vez de resolvê-los.
  - Deptrac: verifica a arquitetura. `Domain` não depende de nenhuma outra camada nem do Laravel; `Actions` depende apenas de `Domain` e `Contracts`; só `Repositories` usa os models. A independência da regra de negócio passa a ser verificada, e não apenas declarada. É análise estática, não teste.

- **Persistência: Eloquent, com inserção em massa na importação.** Os models `Movie` e `Producer` declaram a relação `belongsToMany`. A leitura das vitórias é uma consulta só, com join a partir de `Producer` e `toBase()`: devolve id, nome e ano, sem montar models, e o repositório cria um `ProducerName` por produtor, válido só naquela consulta, sem estado entre requisições. Na importação, o `MovieRepository` insere os registros em blocos (`Movie::insert(...)`) dentro de uma transação, em vez de linha a linha com `firstOrCreate`, que geraria centenas de queries a cada requisição no modo `artisan serve`. Os models ficam em `app/Models` e só são usados pelos repositories: pela interface do repositório só passam objetos do domínio (`ProducerWin`), e o Deptrac impede que um model chegue a `Actions` ou ao `Domain`. Motivo: os models documentam a estrutura dos dados e tornam o adaptador mais legível que o Query Builder, e a inserção em massa evita o custo da importação linha a linha. Na leitura, a issue do cliente sobre o número de loops levou a trocar o eager loading (duas queries e um loop dentro de outro) pelo join: uma query, um loop e nenhum model montado. Com o CSV incluído, o caso de uso caiu de 3,3 ms para 0,3 ms. O join e o `toBase()` deixam a consulta menos apoiada nos models, mas o nome da tabela continua vindo de `Producer` e a mudança fica restrita ao adaptador. A escolha é reversível: trocar o Eloquent pelo Query Builder alteraria só o adaptador.
- **Índices: só os das chaves.** Ficam a chave primária de cada tabela, a chave composta de `movie_producer`, que o SQLite indexa e que cobre o join, e o índice único de `identity_key`. Pelo plano de execução, a leitura das vitórias percorre `movies` e acessa `movie_producer` e `producers` por índice. Foram medidas quatro opções de índice (`movies(winner)`, `movies(winner, year)`, `movies(year)` parcial com `winner = 1` e `movie_producer(producer_id)`), com o CSV incluído e com bases 100 e 1000 vezes maiores: nenhuma ficou fora da margem de ruído, de cerca de 10%, e todas aumentariam o tempo da carga e a memória de cada worker. Motivo: não se adiciona índice sem benefício demonstrável.
- **Identidade do produtor no domínio: Value Object `ProducerName`.** A leitura do CSV faz duas coisas de natureza diferente: separar "A, B and C" em nomes, que é formato do CSV e fica no `MovieCsvReader`, e decidir quando dois nomes são o mesmo produtor (seção 3), que é regra de negócio. Essa segunda regra fica no `ProducerName`: `value()` devolve o nome para exibição, e `identityKey()` devolve a forma normalizada usada na comparação e no índice único. A chave é calculada uma vez, na criação, e guardada no objeto, porque é comparada a cada vitória; o `sortKey()` continua calculado na hora, porque só serve para ordenar as listas finais. Motivo: a regra de identidade ganha nome e lugar no domínio, coerente com o domínio isolado; é coberta pelo cenário de integração com variações do mesmo nome.
