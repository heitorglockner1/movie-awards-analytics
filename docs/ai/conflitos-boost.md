# Conflitos entre o Laravel Boost e as decisões do projeto

As diretrizes geradas pelo Boost 2.11 ficam no bloco `<laravel-boost-guidelines>` do `CLAUDE.md`, sem edição manual, porque o `boost:update` o reescreve. Onde conflitam, vale o `DECISOES.md`.

| Diretriz do Boost | O que vale no projeto | Seção do `DECISOES.md` |
|---|---|---|
| Manter a estrutura de pastas existente; não criar pastas base sem aprovação | `app/Domain`, `app/Application` e `app/Infrastructure`, já aprovadas | 2 |
| Criar arquivos com `php artisan make:`, que usa os locais padrão do Laravel | Classes e models nas camadas; models só em `Infrastructure` | 2 e 8 |
| Criar factory e seeder para cada model | Os dados vêm do CSV; sem factories nem seeders | 1 e 5 |
| Usar factories nos testes | Um CSV por cenário em `tests/fixtures/` | 5 |
| Testes unitários e de feature (`--unit`) | Somente testes de integração | 5 |
| Isolar dependências nos testes (skill `testing-best-practices`) | Sem mocks | 5 |
| Eloquent API Resources | API Resource sobre objetos do domínio, sem model Eloquent | 8 |
| `npm run build` para problemas de frontend | Sem Node nem etapa de build | 4 |
