# Conflitos entre o Laravel Boost e as decisões do projeto

As diretrizes geradas pelo Boost 2.11 ficam no bloco `<laravel-boost-guidelines>` do `CLAUDE.md`, sem edição manual, porque o `boost:update` o reescreve. Onde conflitam, vale o `DECISOES.md`.

| Diretriz do Boost | O que vale no projeto | Seção do `DECISOES.md` |
|---|---|---|
| Manter a estrutura de pastas existente; não criar pastas base sem aprovação | `app/Domain`, `app/Actions`, `app/Contracts`, `app/Repositories`, `app/Data` e `app/Imports`, aprovadas | 2 |
| Criar arquivos com `php artisan make:`, que usa os locais padrão do Laravel | Models e controllers nos locais padrão; as demais classes nas pastas da seção 2 | 2 e 8 |
| Preferir factories nos testes (seção sobre o Tinker) | Um CSV por cenário em `tests/fixtures/` | 5 |
| Isolar dependências nos testes (skill `testing-best-practices`) | Sem mocks | 5 |

## Diretrizes que saíram com o esqueleto

Na instalação havia também orientações para criar factory e seeder para cada model, escrever testes unitários, usar Eloquent API Resources por padrão e rodar `npm run build`. Depois que o esqueleto não usado foi removido, o `boost:update` deixou de gerá-las.
