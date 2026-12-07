# Bazar Universitário

Plataforma web para estudantes da UNAERP **doarem e trocarem** livros, eletrônicos, materiais de estudo e móveis. O aluno anuncia um item (com foto opcional), os colegas manifestam interesse e o dono vê o nome e o e-mail dos interessados para combinar a entrega. Desenvolvido em **PHP 8 puro com arquitetura MVC** (sem frameworks), **orientação a objetos** (classe abstrata `Item` com as subclasses `ItemDoacao` e `ItemTroca`), **MySQL via PDO** e **Bootstrap 5** nas cores da UNAERP.

🌐 **Aplicação em produção:** http://bazar-universitario.infinityfree.me

---

## Como rodar localmente (XAMPP)

1. **Copiar o projeto** para `C:\xampp\htdocs\bazar-universitario\` e iniciar Apache e MySQL no XAMPP.
2. **Configurar o ambiente:** copiar `.env.example` para `.env` (na raiz do projeto). Os valores padrão já servem para o XAMPP.
3. **Criar o banco:** em http://localhost/phpmyadmin, clicar em **Novo**, criar `bazar_universitario` (`utf8mb4_unicode_ci`), **selecioná-lo** e importar:
   - `sql/schema.sql` (tabelas, chaves e categorias);
   - `sql/dados_demo.sql` (opcional: contas e itens de exemplo).
4. **Acessar** http://localhost/bazar-universitario/

---

## Deploy na nuvem (InfinityFree)

- **Arquivos:** o projeto inteiro vai para `htdocs/`. O `.htaccess` da raiz encaminha internamente tudo para `public/`; `config/`, `src/`, `sql/` e o `.env` não são acessíveis pela web.
- **Banco:** criado no painel (MySQL Databases); com ele selecionado no phpMyAdmin, importar `sql/schema.sql`.
- **Credenciais:** criar `htdocs/.env` a partir do `.env.example`, com os dados de **MySQL Details** e `APP_ENV=production`. O `.env` nunca vai para o GitHub.
- **HTTPS:** com o certificado SSL ativo no painel, definir `FORCE_HTTPS=true` no `.env`. A detecção de HTTPS considera o proxy da hospedagem, sem redirecionamento em loop.

---

## Contas de demonstração

Criadas pelo script `sql/dados_demo.sql`. A senha de todas é **`bazar123`**.

| E-mail | Perfil |
|---|---|
| `ana@unaerp.br` | Anunciante de doações e trocas, já com interessados |
| `bruno@unaerp.br` | Interessado em itens da Ana |
| `carla@unaerp.br` | Anunciante e interessada |
