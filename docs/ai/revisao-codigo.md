# Revisão de código pela IA

`/code-review high` do Claude Code sobre o projeto, rodado em 2026-12-17. A revisão foi só por leitura; os itens 1 a 3 foram reproduzidos antes da decisão.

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
