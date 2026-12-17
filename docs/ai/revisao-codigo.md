# Revisão de código pela IA

`/code-review high` do Claude Code sobre o projeto, rodado em 2026-12-17. A revisão foi só por leitura; os itens 1 a 3 foram reproduzidos antes da decisão.

Nas duas rodadas, as decisões são do autor; parte dos motivos foi redigida pela IA e aprovada por ele.

| # | Apontamento | Decisão | Motivo |
|---|---|---|---|
| 1 | Aspa sem fechamento faz linhas sumirem sem erro | Aceito: campo com quebra de linha é erro | As linhas seguintes somem e o resultado sai errado |
| 2 | Espaço não separável não era removido | Aceito: o corte de espaços considera Unicode | `yes` deixava de valer como vencedor, ou a aplicação caía sem indicar a linha |
| 3 | `;` no fim do cabeçalho recusava o arquivo | Aceito: nomes vazios no fim são ignorados | Um arquivo válido era recusado como "colunas faltando" |
| 4 | Nomes acentuados saíam depois de "z" nos empates | Aceito: a ordenação ignora acentos, sem `intl` | Resolve o caso realista sem criar requisito para quem for executar |
| 5 | O mesmo nome em duas formas Unicode virava dois produtores | Aceito: o nome é convertido para NFC | É um erro silencioso no resultado, do tipo que o projeto não aceita |
| 6 | `auth.json` entrava na imagem Docker | Aceito: incluído no `.dockerignore` | Um token local do Composer iria para dentro da imagem |
| 7 | A reciclagem dos workers do Octane relia o CSV e podia misturar dados antigos e novos | Aceito, com solução diferente da sugerida: o CSV é copiado na partida do container. A sugestão (`--max-requests=0`) impediria o worker de atender | Consistência dos dados durante a vida do container, sem perder a proteção contra vazamentos de memória |
| 8 | `MOVIES_CSV_PATH` do terminal afetava os testes | Aceito: os testes descartam a variável | O teste do CSV padrão falhava |
| 9 | O `AppServiceProvider` usa facade e helper fora das camadas permitidas | Aceito: a regra passa a permitir `Providers`; o código não muda | Os providers integram a aplicação com o framework; a restrição ali não dá ganho arquitetural e custaria legibilidade |

## `/code-review ultra`

Revisão na nuvem, rodada em 2026-12-17 sobre o diff desde `68c5c67` (73 arquivos).

| # | Apontamento | Decisão | Motivo |
|---|---|---|---|
| 1 | Um pedaço de `producers` só com espaço não separável derrubava a carga, sem número de linha | Aceito: o pedaço é ignorado, como o de espaços comuns | Uma linha aceita com espaços comuns não pode impedir a aplicação de subir |
| 2 | `artisan` e os scripts sem bit de execução quebrariam o CI | Falso positivo: estão versionados como 100755 | A diferença só aparecia no Git do Windows sobre a pasta do WSL |
| 3 | Blocos de 500 linhas passam do limite de 999 parâmetros do SQLite anterior a 3.32 | Aceito: o bloco passa a ter 100 linhas. Não testado em um SQLite antigo | Sem Docker, a aplicação responderia erro 500 nesses sistemas |
| 4 | Um byte fora de UTF-8 fazia o arquivo inteiro ser lido como Windows-1252 | Aceito: codificações misturadas são erro. A proposta da IA era converter linha a linha | A integridade dos dados é mais importante que a tolerância a arquivos inconsistentes; adivinhar a codificação arrisca resultado errado sem aviso |
