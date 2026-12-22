# Uso de IA neste projeto

O projeto foi desenvolvido em par com o Claude Code, com uma proposta do ChatGPT como comparação no design. As alternativas e as justificativas foram discutidas com as IAs, e o autor aprovou, modificou ou rejeitou cada uma; parte dos motivos registrados foi redigida por elas. As decisões estão em [DECISOES.md](../DECISOES.md), e as regras seguidas pelo agente, em [CLAUDE.md](../../CLAUDE.md). As citações abaixo têm a digitação corrigida.

## Registros desta pasta

| Arquivo | Conteúdo |
|---|---|
| [chatgpt-proposta-endpoints.md](chatgpt-proposta-endpoints.md) | Proposta de endpoints do ChatGPT, usada como comparação |
| [conflitos-boost.md](conflitos-boost.md) | Onde as diretrizes do Laravel Boost conflitavam com o projeto e o que prevaleceu |
| [revisao-codigo.md](revisao-codigo.md) | Apontamentos das duas revisões de código, com decisão e motivo |
| [sessoes/](sessoes/) | Históricos filtrados das sessões |

## Design

As decisões principais foram fechadas antes do código e estão no `DECISOES.md`. Da proposta do ChatGPT foram aproveitados a resposta sem envelope `data`, a tabela de cenários de teste e o health check; ficaram de fora o endpoint de listagem e os estúdios como array.

## Implementação

Prompt de abertura: ler a especificação, os dados e o `DECISOES.md` e escrever o `CLAUDE.md`, apresentando opções para qualquer escolha fora das decisões.

| A IA propôs ou fez | Decisão e correção |
|---|---|
| Várias perguntas de uma vez | Corrigida pelo autor: uma por vez, com as opções |
| Anexar os históricos com prompts e ações intactos | Ela mesma apontou que caminhos e comandos tinham dados pessoais; os históricos passaram a ser filtrados |
| Manter o que o esqueleto do Laravel traz | O autor mandou remover tudo o que o projeto não usa |
| Opções para o `&` entre produtores | Passa a separar nomes, como a vírgula e o `and` |
| Opções para os CSVs com problema | Erro com linha e motivo, em vez de pular a linha |
| Opções para validar o contrato nos testes | Spectator, por sustentar melhor o que já estava definido |

## Arquitetura

O projeto começou com um layout hexagonal leve. Depois de ver o resultado, o autor avaliou que um desenvolvedor Laravel ficaria perdido fora da estrutura padrão e pediu a mudança.

- Adotadas a estrutura e a nomenclatura do Laravel, mantendo a interface do repositório, o domínio isolado com `ValueObjects` e `Exceptions` e o Deptrac.
- A IA propôs separar leitura e gravação do CSV. O autor aceitou e acrescentou que a gravação não iria para o `MovieDatabaseLoader`, que só orquestra.
- O autor pediu que o DTO se chamasse `MovieData`, e não `MovieRowData`, para o repositório não ficar preso ao formato do arquivo.

## Revisão

Foram duas: `/code-review high`, com 9 apontamentos, e `/code-review ultra`, com 4. O detalhe está em [revisao-codigo.md](revisao-codigo.md). Onde o autor mudou a proposta da IA:

- **Reciclagem dos workers do Octane.** A sugestão de desligar a reciclagem impediria o worker de atender. O autor propôs copiar o CSV na partida do container.
- **Codificações misturadas.** A IA recomendou converter linha a linha. O autor preferiu recusar o arquivo: "não devemos correr o risco de retornar resultados incorretos silenciosamente".
- **Facades nos `Providers`.** O autor ajustou a regra em vez do código, para não contrariar as convenções do framework.

## Issues do cliente

Duas issues: a aplicação não subia com anos no futuro (#1), e o cálculo fazia seis ou mais loops (#2). O planejamento foi feito antes do código, uma decisão por vez.

| A IA propôs ou fez | Decisão e correção |
|---|---|
| Aceitar anos de 1950 a 9999 | O autor definiu de 1000 a 9999: "o objetivo da validação é evitar erros de formato, como 20150, e não impor uma restrição temporal que não existe na especificação" |
| Trocar o eager loading por um join a partir de `Producer` | O autor acrescentou o `toBase()`, para não montar models |
| Analisar o `cursor()` com as vitórias já agrupadas e ordenadas pelo banco, proposto pelo autor | A IA mediu pouco ganho e apontou que a regra passaria a depender do SQL; o autor manteve a lista e a ordenação no domínio |
| Ordenação global por ano, com `AwardInterval` só para extremos e empates, e a fórmula em `ProducerWin::yearsSince()` | O autor pediu a comparação com a ordenação por produtor e exigiu que o `yearsSince()` não enfraquecesse as invariantes: elas valem para todo par |
| Guardar a chave de identidade no `ProducerName` e reaproveitar o nome por produtor no repositório | O autor restringiu o reaproveitamento à consulta, sem estado no repositório, e manteve o `sortKey()` sob demanda |
| Plano de execução e medição de quatro opções de índice | Nenhum índice novo: nenhum ganho acima do ruído |

Medido antes e depois, com o CSV incluído: o caso de uso caiu de 3,3 ms para 0,3 ms e o pico de memória, de 426 KB para 83 KB, com a mesma resposta. Quase todo o ganho veio do repositório, ao deixar de montar models.

## Históricos das sessões

São registros representativos do desenvolvimento, e não a transcrição de tudo o que foi feito.

| Histórico | Conteúdo |
|---|---|
| [01-inicio.md](sessoes/01-inicio.md) | `CLAUDE.md` e filtro dos históricos |
| [02-implementacao-e-revisao.md](sessoes/02-implementacao-e-revisao.md) | Criação do projeto, regras do CSV, testes, Docker, CI e as revisões |
| [03-arquitetura.md](sessoes/03-arquitetura.md) | Mudança para a estrutura do Laravel, feita em paralelo à 02 |
| [04-revisao-na-nuvem.md](sessoes/04-revisao-na-nuvem.md) | `/code-review ultra` e as correções |

Passaram por filtragem e anonimização:

- Saíram o contexto injetado pelo ambiente, o raciocínio interno da IA e os resumos automáticos de contexto.
- Das ações, ficaram as leituras, edições e comandos do projeto. Saídas aparecem só para comandos, perguntas e páginas consultadas, e conteúdos longos foram cortados. Anexos não são exportados.
- Nomes de pessoas e de empresas, caminhos, identificadores e referências ao contexto de origem foram substituídos por termos genéricos, e alguns trechos foram removidos, com marcação.
- Caminhos, nomes de arquivos e textos antigos do projeto aparecem como estavam na época, salvo essas substituições.
