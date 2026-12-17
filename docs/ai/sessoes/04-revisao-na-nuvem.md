# Revisão na nuvem

### Usuário

/ultrareview 68c5c67

### Claude

Ultrareview em andamento na nuvem. Os achados chegam por notificação e aí eu trato.

### Usuário

Resultado da revisão na nuvem:

~~~~~~text
[{"file_path":"app/Imports/MovieCsvReader.php","severity":"normal","pr_comment":"The empty-name skip in producers() uses byte-level trim(), so a producer piece made only of Unicode whitespace (NBSP, ideographic space) is not skipped. It goes to ProducerName::fromString, which collapses it with /\\s+/u, finds it empty, and throws InvalidProducerNameException with no line number. The same row with ASCII spaces is accepted.","reasoning":"Take a producers field like \"Ana, \u00a0, Bob\" (or \"Ana,\u00a0and Bob\"), which is common in pasted text. The outer trimmed() only strips the ends of the whole field, so splitting on the comma leaves an inner piece \" \u00a0\". trim() leaves the NBSP in place, so the piece is not skipped and ProducerName::fromString throws. The exception is the domain InvalidProducerNameException, not InvalidMovieFileException, and it carries no line context. As a result, `serve`/`octane:start` and every HTTP boot fail with \"nome de produtor vazio\". The equivalent \"Ana, , Bob\" with regular spaces loads fine. Fix: skip pieces with the same Unicode-aware check (e.g. `$this->trimmed($name) === ''`), and/or catch InvalidProducerNameException and rethrow it as InvalidMovieFileException::atLine($line, ...).\n\n**Verification:** normal (rare input). Trigger: a producers field where a separator-delimited piece holds only Unicode whitespace, e.g. `Ana,\u003cNBSP>, Bob` or `Ana,\u003cNBSP>and Bob`. Note: the candidate's line 687 does not exist. The code is at app/Imports/MovieCsvReader.php:165-170.\n\nHow it happens:\n- Line 45 trims each field with `trimmed()` (line 72, `/^\\s+|\\s+$/u`). That only removes Unicode whitespace at the ends of the whole field, so spaces inside it are untouched.\n- `preg_split(self::PRODUCER_SEPARATORS, $field)` (line 165) splits on `,`, `&` and `and`, which leaves a piece like `\" \\xC2\\xA0\"`.","start_line":682,"end_line":687},{"file_path":".github/workflows/ci.yml","severity":"normal","pr_comment":"Possible CI break: the octane job runs `scripts/smoke-octane.sh` directly, but the diff creates that script as mode 100644 (not executable), and the diff also changes artisan from 100755 to 100644.","reasoning":"This applies if the change is committed with the modes the diff shows (scripts/smoke-octane.sh created as 100644; artisan changed 100755 -> 100644). Then the CI step `run: scripts/smoke-octane.sh` fails with 'Permission denied' (exit 126), so the octane job fails on every push and PR, and the in-memory-DB-across-requests smoke check never runs. Running ./artisan directly also stops working. Fix: commit both files as 100755 (e.g. `git update-index --chmod=+x`), or call the script as `bash scripts/smoke-octane.sh` in ci.yml.\n\n**Verification:** normal. Trigger: the change is committed with the file modes the diff shows. `git diff --summary 68c5c67 --` reports `create mode 100644 scripts/smoke-octane.sh` and `mode change 100755 => 100644 artisan`. The new workflow's octane job calls the script directly, not through an interpreter: `.github/workflows/ci.yml:29` has `- run: scripts/smoke-octane.sh`. The script starts with the shebang `#!/usr/bin/env bash`. On a checkout of a 100644 blob the exec bit is not set, so the step fails with \"Permission denied\" (exit 126).","start_line":29,"end_line":29},{"file_path":"app/Repositories/MovieRepository.php","severity":"normal","pr_comment":"This applies where the linked SQLite is older than 3.32.0 and built with the default 999 bound-parameter cap, for example RHEL/Rocky/Alma 8, which ship SQLite 3.26.0 (the minimum Laravel documents). There, CHUNK_SIZE = 500 rows does not fit the cap. A full movies chunk binds 500 x 5 = 2500 parameters, producers bind 1500 and credits bind 1000. The bundled 206-row Movielist.csv alone needs 1030 parameters for the movies insert, so the import fails with 'too many SQL variables'. Fix: size each chunk from the parameter cap and the column count, e.g. intdiv(999, number of columns), for all three inserts.","reasoning":"An evaluator follows the README's no-Docker path ('PHP 8.3 with pdo_sqlite' plus `php artisan serve`) on a host whose system libsqlite3 predates 3.32 and keeps the default SQLITE_MAX_VARIABLE_NUMBER of 999. Since PHP 7.4, pdo_sqlite links the system library instead of a bundled copy. The CommandStarting guard only runs MovieCsvReader, so `serve` starts normally. Then every request (/up, /docs and the API) runs MovieDatabaseLoader in AppServiceProvider::boot. The first chunk of Movie::query()->insert() holds all 206 movies x 5 columns = 1030 placeholders, so SQLite raises 'too many SQL variables' and every request returns 500. Before this change there was no import at all. The CI runners and the Docker image use a modern SQLite (cap 32766), so neither the tests nor the Octane smoke test catches this. A correct fix bounds each chunk by the parameter count (rows x columns \u003c= 999) instead of using a fixed row count of 500 for tables with 5, 3 and 2 columns.\n\n**Verification:** normal \u2014 triggers when the no-Docker path (README \"Sem Docker\": \"PHP 8.3 ou superior, com a extens\u00e3o `pdo_sqlite`\") runs against a system libsqlite3 older than 3.32.0 built with the default SQLITE_MAX_VARIABLE_NUMBER of 999 (e.g. EL8's SQLite 3.26.0, which is the minimum Laravel documents). The mechanism is in app/Repositories/MovieRepository.php. Line 14 sets `private const CHUNK_SIZE = 500;`, and lines 43-44 run `foreach (array_chunk($movieRows, self::CHUNK_SIZE) as $chunk) { Movie::query()->insert($chunk); }`.","start_line":881,"end_line":919},{"file_path":"app/Imports/MovieCsvReader.php","severity":"nit","pr_comment":"Encoding fallback works on the whole file. If any single byte is not valid UTF-8, the entire file is reinterpreted as Windows-1252. Text that was correctly encoded as UTF-8 in the other rows then silently becomes mojibake (\"Jos\u00e9\" -> \"Jos\u00c3\u00a9\"). The same producer is split into two identities and no error is raised. Fix: detect encoding per row/line, or refuse a file that mixes valid UTF-8 multibyte sequences with invalid bytes (raise InvalidMovieFileException with the line), so a mixed file is never partly mangled without notice.","reasoning":"Trigger: a CSV that is mostly UTF-8 but has at least one row in Windows-1252, for example a row appended or pasted from an Excel/Windows source, or a single stray 0xE9/0xA0 byte. mb_check_encoding($content, 'UTF-8') on line 90 returns false for the whole buffer. Line 91 then converts every byte from Windows-1252, so the valid UTF-8 rows' \"Jos\u00e9 Silva\" (C3 A9) becomes \"Jos\u00c3\u00a9 Silva\", while the 1252 row's E9 becomes \"Jos\u00e9 Silva\". ProducerName::identityKey differs between the two, so MovieRepository stores two producers and AwardIntervalCalculator never pairs their wins. The intervals from /api/v1/producers/award-intervals are then silently wrong or missing, and the displayed names are garbled. Every other malformed-input case in this reader aborts startup with a line-numbered InvalidMovieFileException (the README promises the app \"n\u00e3o sobe\" on bad input), but here the app starts and returns 200 with wrong data. The base branch had no reader, so this behaviour is introduced by the change.\n\n**Verification:** nit. Trigger: the movie CSV is mostly UTF-8 but contains at least one byte sequence that is not valid UTF-8, for example a row pasted from an Excel or Windows-1252 source.\n\nThe mechanism is as the candidate describes. In app/Imports/MovieCsvReader.php, openAsUtf8() checks the whole buffer once: `if (! mb_check_encoding($content, 'UTF-8')) { $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252'); }` (lines 90-91). One invalid byte anywhere makes that check fail, and the whole file is then reinterpreted as Windows-1252. Valid UTF-8 sequences like C3 A9 (\"\u00e9\") turn into \"\u00c3\u00a9\".","start_line":90,"end_line":91}]
~~~~~~

### Claude

O review terminou com 4 achados. Antes de reportar, vou conferir cada um no código.

<details><summary>Bash: Check committed and on-disk file modes</summary>

~~~~~~text
git ls-files -s artisan scripts/ && git diff --summary && git config core.filemode; wsl.exe -d Ubuntu -- bash -c 'cd /home/usuario/Projetos/movie-awards-analytics && git status --short && git config core.filemode && ls -l artisan scripts/'
~~~~~~

Resultado:

~~~~~~text
100755 91edb682f9ab438b9eab97df63158ac4becf7063 0	artisan
100755 069d603303fc8b98ab138b29e4b7bc530f28f37f 0	scripts/docker-entrypoint.sh
100755 72d303dcb89e70a0da1ab1c19d0e14787de52d90 0	scripts/smoke-octane.sh
 mode change 100755 => 100644 artisan
 mode change 100755 => 100644 scripts/docker-entrypoint.sh
 mode change 100755 => 100644 scripts/smoke-octane.sh
true
true
-rwxr-xr-x 1 usuario usuario  451 Dec 16 22:09 artisan

scripts/:
total 8
-rwxr-xr-x 1 usuario usuario  403 Dec 17 17:29 docker-entrypoint.sh
-rwxr-xr-x 1 usuario usuario 1879 Dec 17 17:30 smoke-octane.sh
~~~~~~

</details>

<details><summary>Read: \\wsl.localhost\Ubuntu\home\usuario\Projetos\movie-awards-analytics\app\Imports\MovieCsvReader.php</summary>

~~~~~~text
{
 "file_path": "\\\\wsl.localhost\\Ubuntu\\home\\usuario\\Projetos\\movie-awards-analytics\\app\\Imports\\MovieCsvReader.php"
}
~~~~~~

</details>

<details><summary>Read: \\wsl.localhost\Ubuntu\home\usuario\Projetos\movie-awards-analytics\app\Repositories\MovieRepository.php</summary>

~~~~~~text
{
 "file_path": "\\\\wsl.localhost\\Ubuntu\\home\\usuario\\Projetos\\movie-awards-analytics\\app\\Repositories\\MovieRepository.php"
}
~~~~~~

</details>

<details><summary>Grep: 1252|UTF-8|SQLite|sqlite|unicode|Unicode</summary>

~~~~~~text
{
 "pattern": "1252|UTF-8|SQLite|sqlite|unicode|Unicode",
 "path": "\\\\wsl.localhost\\Ubuntu\\home\\usuario\\Projetos\\movie-awards-analytics\\docs\\DECISOES.md",
 "output_mode": "content"
}
~~~~~~

</details>

<details><summary>Bash: Reproduce the non-breaking space producer bug</summary>

~~~~~~text
wsl.exe -d Ubuntu -- bash -c 'cd /home/usuario/Projetos/movie-awards-analytics && printf "year;title;studios;producers;winner\n2000;T;S;Ana,\302\240, Bob;yes\n" > /tmp/nbsp.csv && php artisan tinker --execute "try { app(App\Imports\MovieCsvReader::class)->read(\"/tmp/nbsp.csv\"); echo \"ok\"; } catch (Throwable \$e) { echo get_class(\$e), \": \", \$e->getMessage(); }"; rm /tmp/nbsp.csv; php -r "echo \"sqlite \", SQLite3::version()[\"versionString\"], PHP_EOL;"'
~~~~~~

Resultado:

~~~~~~text
ERROR  Command "tinker" is not defined.  

sqlite 3.45.1
~~~~~~

</details>

<details><summary>Bash: Reproduce the non-breaking space producer bug</summary>

~~~~~~text
cd "[temp]/scratchpad" && cat > nbsp.php <<'EOF'
<?php
require '/home/usuario/Projetos/movie-awards-analytics/vendor/autoload.php';
file_put_contents('/tmp/nbsp.csv', "year;title;studios;producers;winner\n2000;T;S;Ana,\u{00A0}, Bob;yes\n");
try { (new App\Imports\MovieCsvReader)->read('/tmp/nbsp.csv'); echo "ok\n"; }
catch (Throwable $e) { echo get_class($e), ': ', $e->getMessage(), "\n"; }
unlink('/tmp/nbsp.csv');
EOF
wsl.exe -d Ubuntu -- php < nbsp.php
~~~~~~

Resultado:

~~~~~~text
App\Domain\Exceptions\InvalidProducerNameException: nome de produtor vazio ou fora de UTF-8: ' '
~~~~~~

</details>

### Claude

Dos 4 achados, 2 procedem, 1 é falso positivo e 1 depende de decisão sua.

| # | Achado | Verificação |
|---|---|---|
| 1 | Pedaço só com espaço não separável em `producers` (`Ana,<NBSP>, Bob`) derruba a carga, sem número de linha (MovieCsvReader.php:166) | **Confirmado**, reproduzi. A correção é trocar `trim` por `$this->trimmed` e cobrir com um fixture. |
| 2 | Scripts e `artisan` sem bit de execução quebrariam o CI | **Falso positivo**: estão commitados como 100755 e o `git status` no WSL está limpo. A diferença só aparece no git do Windows, então não faça commit por ele. |
| 3 | Blocos de 500 linhas estouram o limite de 999 parâmetros em SQLite anterior a 3.32 (MovieRepository.php:14) | **Procede pela contagem** (500 × 5 = 2500), mas não testei em SQLite antigo; o seu é 3.45. Baixar o bloco para 100 resolve. |
| 4 | Um único byte inválido faz o arquivo inteiro ser lido como Windows-1252, corrompendo os nomes que já eram UTF-8 (MovieCsvReader.php:90) | **Procede pelo código**. O `DECISOES.md` aceita o risco de outra codificação, mas não trata arquivo misto; é o próximo ponto a decidirmos. |

Posso corrigir o achado 1 em `app/Imports/MovieCsvReader.php`, com teste, e fazer o commit?

### Usuário

sim

<details><summary>Edit: \\wsl.localhost\Ubuntu\home\usuario\Projetos\movie-awards-analytics\app\Imports\MovieCsvReader.php</summary>

~~~~~~text
\\wsl.localhost\Ubuntu\home\usuario\Projetos\movie-awards-analytics\app\Imports\MovieCsvReader.php

--- antes
            if (trim($name) === '') {
+++ depois
            if ($this->trimmed($name) === '') {
~~~~~~

</details>

<details><summary>Grep: nbsp|non.?breaking|separator|MOVIES_CSV_PATH|csv_path|function fixture|function loadFixture</summary>

~~~~~~text
{
 "pattern": "nbsp|non.?breaking|separator|MOVIES_CSV_PATH|csv_path|function fixture|function loadFixture",
 "path": "\\\\wsl.localhost\\Ubuntu\\home\\usuario\\Projetos\\movie-awards-analytics\\tests",
 "output_mode": "content",
 "-i": true
}
~~~~~~

</details>

<details><summary>Glob: tests/**/*</summary>

~~~~~~text
{
 "pattern": "tests/**/*"
}
~~~~~~

</details>

<details><summary>Glob: .ai/rules/**/*.md</summary>

~~~~~~text
{
 "pattern": ".ai/rules/**/*.md"
}
~~~~~~

</details>

<details><summary>Read: \\wsl.localhost\Ubuntu\home\usuario\Projetos\movie-awards-analytics\tests\fixtures\non-breaking-spaces.csv</summary>

~~~~~~text
{
 "file_path": "\\\\wsl.localhost\\Ubuntu\\home\\usuario\\Projetos\\movie-awards-analytics\\tests\\fixtures\\non-breaking-spaces.csv"
}
~~~~~~

</details>

<details><summary>Read: \\wsl.localhost\Ubuntu\home\usuario\Projetos\movie-awards-analytics\tests\AwardIntervalsTest.php</summary>

~~~~~~text
{
 "file_path": "\\\\wsl.localhost\\Ubuntu\\home\\usuario\\Projetos\\movie-awards-analytics\\tests\\AwardIntervalsTest.php",
 "offset": 95,
 "limit": 25
}
~~~~~~

</details>

<details><summary>Bash: Extend fixture, run Pint and tests with and without the fix</summary>

~~~~~~text
wsl.exe -d Ubuntu -- bash -s <<'EOF'
cd /home/usuario/Projetos/movie-awards-analytics
sed -i '2s/;S;Ana,/;S;Ana,\xc2\xa0, Ana,/' tests/fixtures/non-breaking-spaces.csv
vendor/bin/pint --dirty --format agent
php artisan test --compact 2>&1 | tail -n 5
git stash push -q app/Imports/MovieCsvReader.php && php artisan test --compact --filter=non_breaking 2>&1 | tail -n 4; git stash pop -q
git diff --stat
EOF
~~~~~~

Resultado:

~~~~~~text
{"tool":"pint","result":"passed"}  .........................

  Tests:    25 passed (74 assertions)
  Duration: 1.23s


  Tests:    1 failed (0 assertions)
  Duration: 0.22s

 app/Imports/MovieCsvReader.php         | 2 +-
 tests/fixtures/non-breaking-spaces.csv | 2 +-
 2 files changed, 2 insertions(+), 2 deletions(-)
[This command modified 2 files you've previously read: tests\fixtures\non-breaking-spaces.csv, app\Imports\MovieCsvReader.php. Call Read before editing.]
~~~~~~

</details>

<details><summary>Bash: Commit the fix from WSL</summary>

~~~~~~text
wsl.exe -d Ubuntu -- bash -s <<'EOF'
cd /home/usuario/Projetos/movie-awards-analytics
git add app/Imports/MovieCsvReader.php tests/fixtures/non-breaking-spaces.csv
git commit -q -m 'fix: skip producer pieces made only of Unicode whitespace' -m 'Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>'
git log --oneline -1; git status --short
EOF
~~~~~~

Resultado:

~~~~~~text
5a6beb5 fix: skip producer pieces made only of Unicode whitespace
~~~~~~

</details>

### Claude

Achado 1 corrigido no commit `5a6beb5`: os 25 testes passam, Pint também, e o teste estendido falha sem a correção.

**Achado 3 (SQLite antigo).** A falha só ocorreria sem Docker, num sistema com SQLite anterior a 3.32 (como o do RHEL 8).

- **Baixar o bloco para 100 (minha recomendação):** muda uma linha e o maior bloco fica com 500 parâmetros. O custo é um pouco mais de inserts na partida.
- **Manter 500:** nada muda, mas a aplicação responde 500 nesses ambientes.

Posso baixar `CHUNK_SIZE` para 100 em `app/Repositories/MovieRepository.php` e fazer o commit?

### Usuário

sim

<details><summary>Bash: Reduce chunk size, test and commit</summary>

~~~~~~text
wsl.exe -d Ubuntu -- bash -s <<'EOF'
cd /home/usuario/Projetos/movie-awards-analytics
sed -i 's|^    private const CHUNK_SIZE = 500;|    // SQLite anterior a 3.32 aceita no máximo 999 parâmetros por comando.\n    private const CHUNK_SIZE = 100;|' app/Repositories/MovieRepository.php
vendor/bin/pint --dirty --format agent; echo
php artisan test --compact 2>&1 | tail -n 4
git diff --stat
git commit -q -am 'fix: keep insert chunks within the old SQLite parameter limit' -m 'Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>' && git log --oneline -1
grep -n '500\|[Bb]loco' docs/DECISOES.md | cut -c1-200
EOF
~~~~~~

Resultado:

~~~~~~text
{"tool":"pint","result":"passed"}

  Tests:    25 passed (74 assertions)
  Duration: 0.84s

 app/Repositories/MovieRepository.php | 3 ++-
 1 file changed, 2 insertions(+), 1 deletion(-)
8e8fe81 fix: keep insert chunks within the old SQLite parameter limit
67:  - `MovieRepository` (`Repositories`) grava os filmes, produtores e créditos em blocos, numa transação. Motivo: a persistência tem outro motivo para mudar, o schema. Fica num repository própr
202:- **Persistência: Eloquent, com inserção em massa na importação.** Os models `Movie` e `Producer` declaram a relação `belongsToMany`; a leitura usa o Eloquent com eager loading. Na importa�
[This command modified 1 file you've previously read: app\Repositories\MovieRepository.php. Call Read before editing.]
~~~~~~

</details>

### Claude

Achado 3 corrigido no commit `8e8fe81`, com os 25 testes passando. Não testei em um SQLite antigo, e não mexi no `DECISOES.md`.

**Achado 4 (arquivo com duas codificações).** Exemplo: um CSV em UTF-8 em que alguém colou uma linha em Windows-1252. Hoje "José" das linhas certas vira "JosÃ©", o produtor se divide em dois e o intervalo sai errado sem aviso.

| Opção | A favor | Contra |
|---|---|---|
| **A. Converter linha a linha** (recomendo) | A aplicação sobe e os nomes saem certos; segue seu pressuposto de que quem envia o CSV é leigo | Duas codificações *na mesma linha* ainda corrompem, o que é bem mais raro |
| **B. Recusar arquivo misto, com o número da linha** | Nunca adivinha a codificação | A aplicação não sobe por algo que o leigo talvez não saiba corrigir |
| **C. Manter e documentar o risco** | Nenhum código | O resultado continua errado em silêncio, e outros CSVs serão usados |

Qual opção você escolhe, A, B ou C, e por qual motivo (para eu registrar no `DECISOES.md`)?

### Usuário

Prefiro a opção B. Nesse contexto, a integridade dos dados é mais importante do que a tolerância a arquivos inconsistentes. Não devemos correr o risco de retornar resultados incorretos silenciosamente ao tentar adivinhar a codificação.

Devemos continuar aceitando UTF-8 e Windows-1252, mas rejeitar codificações mistas quando detectáveis, indicando a linha problemática e orientando o usuário a salvar o arquivo em UTF-8.

Documente também as limitações da detecção de codificação, pois nem toda inconsistência é identificável com segurança, e cubra os cenários identificáveis com testes de integração.

<details><summary>Bash: Look up encoding docs, exception and invalid file tests</summary>

~~~~~~text
sed -n 82,100p docs/DECISOES.md; grep -n '1252\|UTF-8' README.md CLAUDE.md docs/*.md docs/ai/*.md | cut -c1-250; ls docs docs/ai; cat app/Exceptions/InvalidMovieFileException.php; sed -n 14,60p tests/InvalidMovieFileTest.php
~~~~~~

Resultado:

~~~~~~text
- Cada entrada da resposta é um par de vitórias, não um produtor: o mesmo produtor pode aparecer em `min` e em `max`, ou mais de uma vez na mesma lista.
- Produtor com uma única vitória não tem intervalo e não entra no resultado.

**Decisões.**

- **Duas vitórias do mesmo produtor no mesmo ano: intervalo 0.** Motivo: a especificação fala em prêmios, e dois prêmios no mesmo ano são os dois prêmios obtidos mais rápido. Ignorar a repetição descartaria um prêmio sem aviso.
- **Separadores na coluna de produtores: vírgula, `and` e `&`.** No CSV padrão o `&` não aparece nessa coluna; a regra vale para os outros arquivos. Motivo: imagino que ninguém teria `&` no nome.
- **Identidade do produtor: comparação tolerante.** Dois nomes são o mesmo produtor quando coincidem depois de remover espaços das pontas, reduzir espaços repetidos a um e ignorar maiúsculas e minúsculas. Acentos são mantidos, porque "José" e "Jose" podem ser pessoas diferentes. A tabela `producers` guarda o nome normalizado com índice único, e a resposta mostra o nome na forma em que apareceu primeiro. Motivo: com comparação exata, uma variação de digitação criaria um segundo produtor, dividiria as vitórias entre os dois e produziria um intervalo errado sem nenhum aviso. Pelo mesmo motivo, o nome é convertido para uma única forma Unicode (NFC): o "é" gravado como um caractere e o gravado como "e" mais acento são o mesmo.
- **Nenhum produtor com duas vitórias: `200` com listas vazias** (`{"min": [], "max": []}`). Motivo: o retorno fica estável, com o mesmo formato em qualquer cenário. `404` indicaria que o recurso não existe, e `204` obrigaria quem chama a tratar uma resposta sem corpo.
- **CSV com problema: a aplicação não sobe, e a mensagem aponta a linha e o motivo** (por exemplo, "linha 37: ano inválido 'abc'"). Valem como erro: arquivo inexistente, cabeçalho sem as colunas esperadas, ano não numérico e linha com colunas faltando. Motivo: o que mais importa é a precisão do resultado, e pular uma linha de vencedor mudaria o resultado sem aviso. É também a regra mais simples de explicar. Num sistema em produção com importações grandes, a alternativa seria pular a linha ruim e expor um relatório das linhas rejeitadas.
- **CSV inválido no `artisan serve`: validado antes de o servidor iniciar.** Nesse modo o arquivo é lido a cada requisição, e não na partida; por isso o comando `serve` valida o CSV e aborta com a mensagem no terminal. Se o arquivo mudar depois, a requisição responde com erro. Motivo: é a única opção que cumpre as decisões anteriores nos dois modos de execução.
- **Arquivo que não está em UTF-8: convertido de Windows-1252.** A conversão só acontece quando o conteúdo não é UTF-8 válido; é a codificação que o Excel em português costuma usar ao salvar CSV. O risco aceito é um arquivo em outra codificação sair com nomes corrompidos. Motivo: parte-se do pressuposto de que quem envia um CSV é leigo.
- **Linha com colunas a mais: erro, com linha e motivo.** Colunas extras vazias no
[… 59 linhas cortadas]
~~~~~~

</details>

### Claude

Vou implementar a opção B.

<details><summary>Bash: Implement mixed-encoding rejection with tests and docs, then run checks</summary>

~~~~~~text
cat > "[temp]/scratchpad/enc.py" <<'EOF'
import os
os.chdir('/home/usuario/Projetos/movie-awards-analytics')

def edit(path, old, new):
    with open(path, 'rb') as f:
        text = f.read().decode()
    assert text.count(old) == 1, (path, old)
    with open(path, 'wb') as f:
        f.write(text.replace(old, new).encode())

reader = 'app/Imports/MovieCsvReader.php'
edit(reader, "    private const BOM = \"\\xEF\\xBB\\xBF\";\n",
"""    private const BOM = "\\xEF\\xBB\\xBF";

    private const UTF8_MULTIBYTE = '/[\\xC2-\\xDF][\\x80-\\xBF]|[\\xE0-\\xEF][\\x80-\\xBF]{2}|[\\xF0-\\xF4][\\x80-\\xBF]{3}/';
""")
edit(reader, "            $content = mb_convert_encoding(",
"""            $this->rejectMixedEncodings($content);
            $content = mb_convert_encoding(""")
edit(reader, """    /**
     * @param  array<int, string>  $names""",
"""    // Converter um arquivo com trechos em UTF-8 corromperia os nomes desses trechos sem aviso.
    private function rejectMixedEncodings(string $content): void
    {
        $lines = explode("\\n", $content);
        $utf8 = array_key_first(preg_grep(self::UTF8_MULTIBYTE, $lines) ?: []);

        if ($utf8 === null) {
            return;
        }

        $invalid = array_key_first(array_filter($lines, fn (string $line): bool => ! mb_check_encoding($line, 'UTF-8')));

        throw InvalidMovieFileException::atLine(
            (int) $invalid + 1,
            'codificações misturadas (há UTF-8 na linha '.($utf8 + 1).'); salve o arquivo em UTF-8',
        );
    }

[… 43 linhas cortadas]
~~~~~~

Resultado:

~~~~~~text
{"tool":"pint","result":"passed"}

  ............................

  Tests:    28 passed (80 assertions)
  Duration: 0.89s

  118    Binary operation "." between 'codificações…' and mixed results in an  
         error.                                                                
         🪪  binaryOp.invalid                                                  
 ------ ---------------------------------------------------------------------- 


 [ERROR] Found 2 errors                                                         

  Uncovered            0    
  Allowed              45   
  Warnings             0    
  Errors               0    
 -------------------- ----- 

 M CLAUDE.md
 M README.md
 M app/Imports/MovieCsvReader.php
 M docs/DECISOES.md
 M tests/InvalidMovieFileTest.php
?? tests/fixtures/two-encodings-in-one-line.csv
?? tests/fixtures/utf8-then-windows-1252.csv
?? tests/fixtures/windows-1252-then-utf8.csv
~~~~~~

</details>

<details><summary>Bash: Cast the line key and rerun static analysis</summary>

~~~~~~text
wsl.exe -d Ubuntu -- bash -s <<'EOF'
cd /home/usuario/Projetos/movie-awards-analytics
sed -i "s/(\$utf8 + 1)/((int) \$utf8 + 1)/" app/Imports/MovieCsvReader.php
vendor/bin/phpstan analyse --no-progress --error-format=raw 2>&1 | tail -n 8
EOF
~~~~~~

Resultado:

~~~~~~text
Note: Using configuration file /home/usuario/Projetos/movie-awards-analytics/phpstan.neon.
[This command modified 1 file you've previously read: app\Imports\MovieCsvReader.php. Call Read before editing.]
~~~~~~

</details>

### Claude

Implementei a opção B: arquivo com codificações misturadas agora é recusado, com a linha e a orientação de salvar em UTF-8. Arquivos inteiramente em UTF-8 ou em Windows-1252 continuam aceitos. Os 28 testes passam, assim como Pint, PHPStan e Deptrac.

- **Cenários testados:** UTF-8 com uma linha em Windows-1252, o inverso e as duas codificações na mesma linha.
- **Linha apontada:** é sempre a primeira fora de UTF-8, e a mensagem cita também onde há UTF-8. Num arquivo Windows-1252 com uma linha UTF-8 colada, o trecho destoante é o segundo número.
- **Falso positivo:** um arquivo todo em Windows-1252 pode ser recusado se tiver uma sequência que coincide com UTF-8, como `É’` em "JOSÉ’S". É raro e se resolve salvando em UTF-8; documentei junto dos outros limites no `DECISOES.md`, com o seu motivo.

Também atualizei a regra no `README.md` e no `CLAUDE.md`, e removi da memória o lembrete de rodar o ultrareview, já cumprido. Com isso, os 4 achados estão tratados.

Posso fazer o commit dessas alterações?

### Usuário

sim

<details><summary>Bash: Commit the mixed-encoding rejection</summary>

~~~~~~text
wsl.exe -d Ubuntu -- bash -s <<'EOF'
cd /home/usuario/Projetos/movie-awards-analytics
git add CLAUDE.md README.md app/Imports/MovieCsvReader.php docs/DECISOES.md tests/InvalidMovieFileTest.php tests/fixtures
git commit -q -m 'fix: reject CSV files with mixed encodings' -m 'Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>'
git log --oneline -1; git status --short
EOF
~~~~~~

Resultado:

~~~~~~text
32a15d5 fix: reject CSV files with mixed encodings
~~~~~~

</details>

### Claude

Commit `32a15d5` feito e a árvore está limpa. Nada foi enviado ao remoto.
