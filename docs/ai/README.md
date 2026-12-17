# Uso de IA neste projeto

O desenvolvimento foi feito com o Claude Code, em par: a IA apresentava as opções com prós e contras, uma pergunta por vez, e a decisão e o motivo eram do autor. As decisões estão em [DECISOES.md](../DECISOES.md), e as regras seguidas pelo agente, em [CLAUDE.md](../../CLAUDE.md). As citações abaixo têm a digitação corrigida.

## Registros desta pasta

| Arquivo | Conteúdo |
|---|---|
| [chatgpt-proposta-endpoints.md](chatgpt-proposta-endpoints.md) | Proposta de endpoints de outra IA, usada como comparação no design |
| [conflitos-boost.md](conflitos-boost.md) | Onde as diretrizes do Laravel Boost conflitavam com o projeto e o que prevaleceu |
| [revisao-codigo.md](revisao-codigo.md) | Apontamentos das duas revisões de código feitas pela IA, com decisão e motivo |

## Design

As decisões foram fechadas antes do código, numa sessão que não é anexada; o `DECISOES.md` a representa. Da proposta do ChatGPT foram aproveitados a resposta sem envelope `data`, a tabela de cenários de teste e o health check; o endpoint de listagem ficou fora do escopo.

## Implementação

Prompt de abertura: ler a especificação, os dados e o `DECISOES.md` e escrever o `CLAUDE.md`, apresentando opções para qualquer escolha fora das decisões.

| A IA propôs ou fez | Decisão e correção |
|---|---|
| Várias perguntas de uma vez | Corrigida pelo autor: uma por vez, com as opções |
| Anexar os históricos com prompts e ações intactos | Ela mesma apontou que caminhos e comandos tinham dados pessoais; os históricos passaram a ser filtrados |
| Manter o que o esqueleto do Laravel traz | O autor mandou remover tudo o que o projeto não usa |
| Opções para o `&` entre produtores | Passa a separar nomes, como a vírgula e o `and` |
| Opções para os CSVs com problema | Erro com linha e motivo, em vez de pular a linha |

## Arquitetura

O projeto começou com um layout hexagonal leve. Depois de ver o resultado, o autor avaliou que um desenvolvedor Laravel ficaria perdido fora da estrutura padrão e pediu a mudança.

- Adotadas a estrutura e a nomenclatura do Laravel, mantendo a interface do repositório, o domínio isolado em `Value Objects` e `Exceptions` e o Deptrac.
- A IA propôs separar leitura e gravação do CSV. O autor aceitou e acrescentou que a gravação não iria para o `MovieDatabaseLoader`, que só orquestra.
- O autor pediu que o DTO se chamasse `MovieData`, e não `MovieRowData`, para o repositório não ficar preso ao formato do arquivo.

## Regras de entrada e testes

- Linhas repetidas: a IA propôs ignorar as idênticas. O autor definiu que só valem as equivalentes depois da normalização, sem usar apenas ano e título, e que registros conflitantes não podem ser resolvidos em silêncio: o arquivo é recusado.
- Ano: a IA propôs exigir quatro dígitos e depois um intervalo a partir de 1980. O autor adotou de 1950 ao ano atual.
- Testes só de integração, com um CSV por cenário e a resposta validada contra o `openapi.yaml`.

## Revisão

Foram duas: `/code-review high`, com 9 apontamentos, e `/code-review ultra`, com 4. O detalhe está em [revisao-codigo.md](revisao-codigo.md). Onde o autor mudou a proposta da IA:

- **Reciclagem dos workers do Octane.** A sugestão de desligar a reciclagem impediria o worker de atender. O autor propôs copiar o CSV na partida do container.
- **Codificações misturadas.** A IA recomendou converter linha a linha. O autor preferiu recusar o arquivo: "não devemos correr o risco de retornar resultados incorretos silenciosamente".
- **Facades nos `Providers`.** O autor ajustou a regra em vez do código, para não contrariar as convenções do framework.

## Históricos das sessões

Os históricos das sessões de implementação e revisão são anexados depois de filtrados:

- Saem o contexto injetado pelo ambiente (dados da conta, instruções globais, lista de skills e conectores) e o raciocínio interno da IA.
- Dados pessoais no restante são substituídos, e uma checagem falha se sobrar algum termo de uma lista mantida fora do repositório.
- O autor revisa o resultado antes de publicar.
