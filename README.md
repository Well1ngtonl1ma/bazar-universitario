# Bazar Universitario

**Plataforma Web de Doacao e Troca de Materiais Academicos - Documentacao Tecnica (Etapa 2)**


| Instituicao | UNAERP - Universidade de Ribeirao Preto |
| Curso / Disciplina | Engenharia de Software - Desenvolvimento Web II |
| Grupo | Wellington Lima (RA 842854), Nicolas Minghe (RA 842764), Leonardo Carvalho (RA 842806) |
| Aplicacao em producao | https://bazar-universitario.infinityfree.me |
| Repositorio | https://github.com/Well1ngtonl1ma/bazar-universitario |
| Data | Dezembro de 2026 |

> Este README espelha a documentacao entregue em PDF.

## Sumario

1. [Visao Geral e Evolucao para a Etapa 2](#1-visao-geral-e-evolucao-para-a-etapa-2)
2. [Arquitetura e Estrutura de Pastas](#2-arquitetura-e-estrutura-de-pastas)
3. [Banco de Dados em Nuvem (MySQL)](#3-banco-de-dados-em-nuvem-mysql)
4. [Documentacao de Rotas](#4-documentacao-de-rotas)
5. [Seguranca e Deploy em Producao (InfinityFree)](#5-seguranca-e-deploy-em-producao-infinityfree)
6. [Evidencias de Funcionamento](#6-evidencias-de-funcionamento)
7. [Conclusao](#7-conclusao)
8. [Contas de demonstracao](#contas-de-demonstracao)

---

## 1. Visao Geral e Evolucao para a Etapa 2

### 1.1 Problema, publico-alvo e objetivo

**Problema.** Ao fim de cada semestre, estudantes acumulam livros, apostilas, calculadoras, jalecos
e moveis que deixaram de usar, enquanto colegas que estao comecando as mesmas disciplinas precisam
exatamente desses materiais e acabam comprando-os novos. A troca entre alunos costuma depender de
grupos de mensagens informais, nos quais os anuncios se perdem, nao ha organizacao por categoria e
nao fica registrado quem se interessou por cada item.

**Publico-alvo.** Estudantes da UNAERP, tanto os que desejam doar ou trocar materiais quanto os que
procuram itens para os estudos. O sistema e acessado pelo navegador, no computador ou no celular,
sem necessidade de instalacao.

**Objetivo.** Oferecer um ponto unico, organizado e seguro para essas doacoes e trocas, descrito a
seguir.

O Bazar Universitario e uma plataforma web em que estudantes da UNAERP doam e trocam livros,
eletronicos, materiais de estudo e moveis entre si, sem envolver dinheiro. O aluno cadastrado
publica um anuncio, com foto opcional, classificado por categoria e marcado como doacao ou troca. Os
colegas consultam a vitrine publica, filtram por categoria e manifestam interesse, podendo deixar um
recado. O anunciante visualiza o nome, o e-mail e o recado de cada interessado para combinar a
entrega e, ao final, marca o item como concluido, retirando-o da vitrine.

Cada usuario dispoe de um painel com indicadores (itens anunciados, itens na vitrine, itens
concluidos e interesses recebidos), do historico dos seus anuncios, da lista dos interesses que
registrou e de uma area de conta na qual edita os proprios dados, altera a senha ou exclui o
cadastro.

### 1.2 Evolucao da Etapa 1 para a Etapa 2

A Etapa 1 resultou em um prototipo funcional executado localmente. A Etapa 2 levou o sistema para um
ambiente de producao na nuvem e o adequou aos requisitos tecnicos da disciplina: configuracao por
variaveis de ambiente, comunicacao exclusivamente por HTTPS, banco de dados hospedado e CRUD
completo nas entidades relacionadas. A Tabela 1 resume as principais diferencas.

**Tabela 1** - Comparativo entre a Etapa 1 e a Etapa 2

| Aspecto | Etapa 1 (prototipo local) | Etapa 2 (producao) |
|
| Execucao | Local, no XAMPP | Nuvem (InfinityFree), acessivel pela internet |
| Linguagem e arquitetura | Prototipo em PHP | PHP 8.2 puro em MVC, sem frameworks, com Front Controller e roteador proprio |
| Banco de dados | MySQL local do XAMPP | MySQL hospedado (sql311.infinityfree.com) |
| Configuracao | Credenciais escritas em config/database.php | Variaveis em .env, fora do Git; repositorio com .env.example |
| Protocolo | HTTP | HTTPS obrigatorio (FORCE_HTTPS=true) |
| CRUD completo | Itens | Usuarios, itens e interesses |
| Validacao de formularios | Somente no servidor | No navegador (HTML5 e JavaScript) e no servidor |

### 1.3 Requisitos Funcionais e Nao Funcionais

Os requisitos a seguir foram definidos a partir das funcionalidades efetivamente implementadas e
publicadas na Etapa 2. A Tabela 2 reune os requisitos funcionais, que descrevem o que o sistema faz
para o estudante, e a Tabela 3 reune os requisitos nao funcionais, que estabelecem como o sistema
deve funcionar em termos de seguranca, arquitetura, persistencia e usabilidade.

**Tabela 2** - Requisitos funcionais

| Codigo | Requisito funcional |
|
| RF01 | Cadastro e autenticacao de estudantes por nome, e-mail e senha, com login e logout. |
| RF02 | Consulta publica da vitrine de itens disponiveis, sem necessidade de login. |
| RF03 | Filtragem dos itens da vitrine por categoria: Livros, Eletronicos, Material de Estudo, Moveis e Outros. |
| RF04 | Publicacao de anuncios de doacao ou troca com nome do item, categoria, descricao e foto opcional. |
| RF05 | Manifestacao de interesse em itens de outros usuarios, com envio de recado opcional. |
| RF06 | Visualizacao dos interessados (nome, e-mail e recado) pelo anunciante, para combinar a entrega. |
| RF07 | Gerenciamento completo (CRUD) dos proprios anuncios (editar, marcar como concluido, reabrir ou excluir) e dos proprios interesses (editar recado ou cancelar). |
| RF08 | Painel do usuario com indicadores de resumo (itens anunciados, na vitrine, concluidos e interesses recebidos) e gestao da conta (alterar dados, alterar senha ou excluir a conta). |

**Tabela 3** - Requisitos nao funcionais

| Codigo | Categoria | Requisito nao funcional |
|
| RNF01 | Seguranca de dados | Senhas armazenadas exclusivamente como hash bcrypt; protecao contra SQL Injection com Prepared Statements do PDO; protecao contra XSS com escape de toda saida; validacao de token CSRF em todos os formularios POST. |
| RNF02 | Comunicacao segura | Trafego forcado pelo protocolo HTTPS (FORCE_HTTPS=true) e cookies de sessao com as flags Secure e HttpOnly. |
| RNF03 | Isolamento de credenciais | Configuracao sensivel isolada no arquivo .env, excluido do controle de versao pelo .gitignore e bloqueado para acesso externo pelo .htaccess. |
| RNF04 | Arquitetura e manutenibilidade | Aplicacao em PHP 8.2 puro, no padrao MVC, com Front Controller e roteador proprio, sem dependencia de frameworks. |
| RNF05 | Persistencia e integridade | Banco de dados relacional MySQL hospedado em nuvem, com motor InnoDB, codificacao utf8mb4 e integridade referencial garantida por chaves estrangeiras. |
| RNF06 | Portabilidade e responsividade | Interface web responsiva em HTML5, CSS3 com Bootstrap 5 e JavaScript, com validacao dos formularios no cliente e no servidor. |

A Figura 1 mostra como os requisitos funcionais se encadeiam no uso real do sistema: da consulta
livre a vitrine (RF02 e RF03) ao cadastro e login (RF01), a publicacao de itens (RF04) ou ao
registro de interesse (RF05), ate a manutencao dos dados no painel (RF06 a RF08).

**Figura 1 -** Fluxo de uso do sistema pelo estudante

![Fluxo de uso do sistema pelo estudante](docs/img/fluxo_usuario.png)

## 2. Arquitetura e Estrutura de Pastas

### 2.1 Padrao MVC

O sistema segue o padrao MVC (Model-View-Controller), escrito em PHP puro, sem frameworks nem
Composer. Toda requisicao entra por um unico arquivo, public/index.php (Front Controller), que
carrega as classes automaticamente, le o .env, aplica os cabecalhos de seguranca, inicia a sessao e
entrega a URL ao roteador (Router). O roteador associa cada rota e metodo HTTP a um metodo de
Controller, como ItemController@detalhes.

O **Controller** verifica login, posse do registro e token CSRF, e decide o fluxo. O **Model**
concentra as regras de negocio e e a unica camada que acessa o banco. A **View** apenas exibe os
dados recebidos, sempre escapados. A orientacao a objetos aparece na classe abstrata Item,
especializada em ItemDoacao e ItemTroca: as telas chamam o mesmo metodo, como getBadgeTipo(), e cada
subclasse responde de forma propria (polimorfismo).

### 2.2 Estrutura de pastas

Apenas a pasta public/ e acessivel pela web. As demais ficam protegidas pelo .htaccess da raiz, que
encaminha internamente todas as requisicoes para public/, onde os arquivos internos nao existem.

**Tabela 4** - Organizacao das pastas do projeto

| Pasta | Conteudo | Acesso web |
|
| config/ | app.php (ambiente, fuso horario, HTTPS) e database.php (credenciais), ambos lendo o .env | Nao |
| public/ | Front Controller index.php, .htaccess de rotas, CSS, JavaScript, imagens e uploads/ (fotos dos itens) | Sim |
| src/ | Core/ (Router, Database, Env, Http, Upload, Controller base), Model/, Controller/ e View/ | Nao |
| sql/ | schema.sql (estrutura), dados_demo.sql (dados de teste) e migracoes/ (historico) | Nao |
| scripts/ | auditar-views.php, que confere se toda saida das telas passa por escape (XSS) | Nao |
| Raiz | .htaccess, .gitignore, .env.example e .env (este ultimo somente no servidor) | Nao |

A Figura 2 ilustra o percurso completo de uma requisicao em producao, do navegador ate o banco MySQL
e de volta. As setas de duas pontas indicam ida e volta: a consulta desce ate o banco e o resultado
retorna pela mesma camada ate o Controller, que entrega os dados a View.

**Figura 2 -** Arquitetura e fluxo de uma requisicao em producao

![Arquitetura e fluxo de uma requisicao em producao](docs/img/arquitetura.png)

### 2.3 Fluxo de acesso ao banco via PDO

A conexao e gerenciada pela classe Database com o padrao Singleton: a conexao PDO e aberta na
primeira consulta da requisicao e reaproveitada nas seguintes. As credenciais vem de
config/database.php, que as le do .env por meio da classe Env. Sem .env, o sistema usa valores
locais do XAMPP, que nao dao acesso a nenhum servidor externo.

A conexao e aberta com ERRMODE_EXCEPTION (erros viram excecoes tratadas), FETCH_ASSOC (resultados
como arrays associativos) e EMULATE_PREPARES desativado, para que os Prepared Statements sejam
executados de fato pelo MySQL. Logo apos conectar, o fuso horario da sessao MySQL e igualado ao do
PHP (America/Sao_Paulo). Assim, uma consulta percorre sempre o caminho Controller -> Model ->
Database::getConexao() -> prepare()/execute() -> resultado devolvido ao Controller -> View.

## 3. Banco de Dados em Nuvem (MySQL)

O banco de producao esta hospedado no servidor MySQL do InfinityFree. Todas as tabelas usam o motor
InnoDB, que suporta chaves estrangeiras e transacoes, e o conjunto de caracteres utf8mb4. A
nomenclatura segue snake_case em todos os identificadores: tabelas no plural, chave primaria id e
chaves estrangeiras no formato `<tabela_no_singular>_id`.

### 3.1 Tabelas

**Tabela 5** - Tabelas do banco de dados

| Tabela | Finalidade | Colunas | Restricoes |
|
| usuarios | Contas dos alunos | id, nome, email, senha_hash, criado_em | PK id; UNIQUE (email); campos NOT NULL |
| categorias | Classificacao dos itens | id, nome | PK id; UNIQUE (nome) |
| itens | Anuncios de doacao ou troca | id, usuario_id, categoria_id, nome, descricao, tipo, imagem, status, concluido_em, criado_em, atualizado_em | PK id; 2 FKs; ENUM em tipo e status; 4 indices |
| interesses | Interesse de um aluno em um item | id, item_id, usuario_id, mensagem, criado_em | PK id; 2 FKs; UNIQUE (item_id, usuario_id) |

### 3.2 Dicionario de dados

A Tabela 6 descreve cada coluna do banco, com o tipo de dado e as restricoes definidas no
schema.sql. Todos os nomes seguem o padrao snake_case, e todas as tabelas usam o motor InnoDB com
codificacao utf8mb4.

**Tabela 6** - Dicionario de dados

#### usuarios - contas dos estudantes

| Coluna | Tipo | Restricoes | Descricao |
|
| `id` | INT UNSIGNED | PK, NOT NULL, AUTO_INCREMENT | Identificador do usuario |
| `nome` | VARCHAR(100) | NOT NULL | Nome completo (3 a 100 caracteres) |
| `email` | VARCHAR(150) | NOT NULL, UNIQUE | E-mail de login, gravado em minusculas |
| `senha_hash` | VARCHAR(255) | NOT NULL | Hash bcrypt da senha (nunca a senha em texto) |
| `criado_em` | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Data e hora do cadastro |

#### categorias - classificacao dos itens

| Coluna | Tipo | Restricoes | Descricao |
|
| `id` | INT UNSIGNED | PK, NOT NULL, AUTO_INCREMENT | Identificador da categoria |
| `nome` | VARCHAR(60) | NOT NULL, UNIQUE | Nome da categoria (ex.: Livros) |

#### itens - anuncios de doacao ou troca

| Coluna | Tipo | Restricoes | Descricao |
|
| `id` | INT UNSIGNED | PK, NOT NULL, AUTO_INCREMENT | Identificador do item |
| `usuario_id` | INT UNSIGNED | NOT NULL, FK -> usuarios.id (ON DELETE CASCADE) | Dono do anuncio |
| `categoria_id` | INT UNSIGNED | NOT NULL, FK -> categorias.id (ON DELETE RESTRICT) | Categoria do item |
| `nome` | VARCHAR(120) | NOT NULL, indice | Nome do item (3 a 120 caracteres) |
| `descricao` | TEXT | NULL | Descricao opcional (ate 2000 caracteres) |
| `tipo` | ENUM('doacao', 'troca') | NOT NULL, DEFAULT 'doacao', indice | Define a subclasse PHP: ItemDoacao ou ItemTroca |
| `imagem` | VARCHAR(255) | NULL | Nome do arquivo em public/uploads (NULL = imagem padrao) |
| `status` | ENUM('disponivel', 'reservado', 'concluido') | NOT NULL, DEFAULT 'disponivel', indice | So itens disponiveis aparecem na vitrine |
| `concluido_em` | DATETIME | NULL | Data em que o item foi doado ou trocado |
| `criado_em` | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP, indice | Data da publicacao |
| `atualizado_em` | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Data da ultima alteracao |

#### interesses - interesse de um estudante em um item

| Coluna | Tipo | Restricoes | Descricao |
|
| `id` | INT UNSIGNED | PK, NOT NULL, AUTO_INCREMENT | Identificador do interesse |
| `item_id` | INT UNSIGNED | NOT NULL, FK -> itens.id (ON DELETE CASCADE) | Item desejado |
| `usuario_id` | INT UNSIGNED | NOT NULL, FK -> usuarios.id (ON DELETE CASCADE) | Estudante interessado |
| `mensagem` | VARCHAR(500) | NULL | Recado opcional para o anunciante |
| `criado_em` | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Data do registro do interesse |

> Restricao composta: UNIQUE (item_id, usuario_id) - o mesmo estudante nao registra interesse duas
> vezes no mesmo item

### 3.3 Relacionamentos

Um usuario publica varios itens (usuarios 1:N itens). A chave estrangeira itens.usuario_id usa ON
DELETE CASCADE, de modo que excluir uma conta remove tambem os seus anuncios. Uma categoria
classifica varios itens (categorias 1:N itens); nesse caso a chave usa ON DELETE RESTRICT, que
impede apagar uma categoria ainda em uso.

A tabela interesses e associativa e representa a relacao N:N entre usuarios e itens: um aluno pode
se interessar por varios itens e um item pode receber varios interessados. As duas chaves
estrangeiras usam ON DELETE CASCADE, e a restricao UNIQUE (item_id, usuario_id) garante, no proprio
banco, que o mesmo aluno nao registre interesse duas vezes no mesmo item.

A Figura 3 resume essas relacoes no Diagrama Entidade-Relacionamento (DER) do banco, com as chaves
primarias (PK), as chaves estrangeiras (FK) e a cardinalidade de cada relacao.

**Figura 3 -** Diagrama Entidade-Relacionamento (DER) do banco de dados

![Diagrama Entidade-Relacionamento (DER)](docs/img/der.png)

### 3.4 Scripts SQL

O arquivo sql/schema.sql contem toda a estrutura do banco: tabelas, chaves primarias e estrangeiras,
restricoes NOT NULL e UNIQUE, indices e as cinco categorias padrao (Livros, Eletronicos, Material de
Estudo, Moveis e Outros). O script e reproduzivel: apaga e recria as tabelas na ordem correta,
produzindo sempre o mesmo resultado. Ele nao contem CREATE DATABASE nem USE, para ser importado pelo
phpMyAdmin no banco selecionado, inclusive em hospedagens que nao permitem criar bancos por SQL. Por
recriar as tabelas, nao deve ser executado num banco com dados que precisem ser preservados.

O arquivo sql/dados_demo.sql e opcional e popula o banco para testes e apresentacoes. Cria tres
contas de demonstracao (ana@unaerp.br, bruno@unaerp.br e carla@unaerp.br, todas com a senha
bazar123), seis itens com tipos e status variados e quatro manifestacoes de interesse com recados.

## 4. Documentacao de Rotas

A aplicacao segue o padrao MVC com renderizacao no servidor: cada rota devolve uma pagina HTML ou,
apos o envio de um formulario, um redirecionamento. Todas as rotas sao registradas em
public/index.php e despachadas pelo Router para o metodo do Controller correspondente. A Tabela 7
lista todas elas.

Como formularios HTML so enviam os metodos GET e POST, as operacoes que numa API REST usariam PUT
(atualizacao) e DELETE (exclusao) sao feitas por POST, em rotas proprias como /itens/editar e
/itens/deletar. Toda requisicao POST exige o parametro csrf_token, omitido da tabela por estar
presente em todas, e segue o padrao Post/Redirect/Get: a resposta e um redirecionamento HTTP 302, e
a pagina de destino exibe a mensagem de sucesso ou de erro.

**Tabela 7** - Rotas da aplicacao

| Metodo | Rota | Parametros | Login | Resposta esperada |
|
| GET | `/` | categoria (query, opcional) | Nao | Vitrine com os itens disponiveis, filtrada pela categoria |
| GET | `/itens/detalhes` | id (query) | Nao | Pagina do item; item inexistente: 302 para a vitrine; item concluido: so o dono ve |
| GET | `/cadastro` | - | Nao (so visitante) | Formulario de cadastro |
| POST | `/cadastro` | nome, email, senha, confirmar_senha | Nao (so visitante) | 302 para / ja autenticado; erro: 302 de volta ao formulario com a mensagem |
| GET | `/login` | - | Nao (so visitante) | Formulario de login |
| POST | `/login` | email, senha | Nao (so visitante) | 302 para /; erro: 302 para /login com mensagem generica |
| POST | `/logout` | - | Sim | 302 para /, sessao encerrada |
| GET | `/perfil` | - | Sim | Pagina "Minha conta" |
| POST | `/perfil` | nome, email, senha_atual (se o e-mail mudar) | Sim | 302 para /perfil com confirmacao ou erro |
| POST | `/perfil/senha` | senha_atual, nova_senha, confirmar_senha | Sim | 302 para /perfil; sessao renovada |
| POST | `/perfil/excluir` | senha_atual, confirmar_exclusao=1 | Sim | 302 para /; conta, itens, fotos e interesses apagados |
| GET | `/itens/criar` | - | Sim | Formulario de novo anuncio |
| POST | `/itens/criar` | nome, categoria_id, tipo, descricao, imagem (arquivo, opcional) | Sim | 302 para /itens/detalhes?id= do item criado |
| GET | `/itens/editar` | id (query) | Sim (dono) | Formulario preenchido; quem nao e dono: 302 com "Acesso negado" |
| POST | `/itens/editar` | id, nome, categoria_id, tipo, status, descricao, imagem, remover_imagem | Sim (dono) | 302 para /itens/detalhes?id= |
| POST | `/itens/deletar` | id | Sim (dono) | 302 para /dashboard; item, foto e interesses apagados |
| POST | `/itens/concluir` | id | Sim (dono) | 302 para /dashboard; item sai da vitrine |
| POST | `/itens/reabrir` | id | Sim (dono) | 302 para /dashboard; item volta a vitrine |
| POST | `/interesses/criar` | item_id, mensagem (opcional) | Sim (nao dono) | 302 para a pagina do item |
| POST | `/interesses/editar` | id, mensagem, voltar | Sim (autor) | 302 para o item ou para o painel |
| POST | `/interesses/excluir` | id, voltar | Sim (autor) | 302 para o item ou para o painel |
| GET | `/dashboard` | - | Sim | Painel com indicadores, anuncios, historico e interesses |
| GET | `/meus-itens` | - | Sim | 302 para /dashboard (endereco mantido por compatibilidade) |

Respostas comuns a todas as rotas: **404** para rota inexistente; **405** quando a rota existe, mas
com outro metodo (por exemplo, GET em uma rota so POST); **419** quando o token CSRF esta ausente ou
e invalido; **302 para /login** quando a rota exige autenticacao e nao ha sessao; e **302 para a
pagina do item, com "Acesso negado"**, quando o usuario tenta alterar um registro que nao e seu.

## 5. Seguranca e Deploy em Producao (InfinityFree)

### 5.1 Medidas de seguranca

A seguranca foi aplicada em camadas. Toda regra validada no navegador e repetida no servidor, e as
operacoes sensiveis sao verificadas tanto no Controller quanto na propria consulta SQL. A Tabela 8
relaciona as principais ameacas as medidas adotadas.

**Tabela 8** - Ameacas e medidas de protecao

| Ameaca | Medida aplicada | Onde |
|
| SQL Injection | Todas as consultas usam Prepared Statements do PDO, com emulacao desativada; o dado do usuario nunca e concatenado ao comando SQL. | src/Model/ |
| XSS | Toda saida nas telas passa pela funcao e(), baseada em htmlspecialchars(); uma Content-Security-Policy bloqueia scripts injetados. | src/View/, public/index.php |
| CSRF | Todo formulario POST carrega um token aleatorio da sessao, conferido com hash_equals(). | src/Core/Controller.php |
| Vazamento de senhas | Senhas guardadas apenas como hash bcrypt (password_hash()); troca de e-mail, troca de senha e exclusao de conta exigem a senha atual. | Model/Usuario.php |
| Exposicao de credenciais | Credenciais no .env, ignorado pelo .gitignore; o .htaccess da raiz responde 403 a arquivos ocultos como o .env. | .gitignore e .htaccess |
| Interceptacao de dados | FORCE_HTTPS=true redireciona HTTP para HTTPS; o cookie de sessao e marcado secure e HttpOnly. | .env, src/Core/Http.php |
| Acesso a dados de outro usuario | A posse e conferida no Controller e repetida no WHERE usuario_id = ? de cada UPDATE e DELETE. | Controllers e Models |
| Upload malicioso | Foto validada pelo conteudo real do arquivo (finfo, getimagesize), limitada a 2 MB e salva com nome aleatorio; a pasta de uploads nao executa scripts. | src/Core/Upload.php |

No InfinityFree, o HTTPS termina em um proxy antes de chegar ao Apache. Por isso, a classe Http
reconhece a conexao segura tambem pelos cabecalhos X-Forwarded-Proto e CF-Visitor, e nao so pela
variavel HTTPS do servidor. Isso evita o redirecionamento em loop que ocorreria se o sistema
considerasse HTTP uma conexao que, para o navegador, ja e HTTPS. Todos os links e recursos sao
gerados com caminhos relativos ao dominio, o que elimina avisos de conteudo misto.

### 5.2 Implantacao no InfinityFree

O InfinityFree e uma hospedagem compartilhada que fornece Apache, PHP e MySQL ja configurados
(ambiente LAMP). O projeto completo foi enviado para o diretorio /htdocs. Como nao e possivel
apontar o servidor web diretamente para public/, o .htaccess da raiz encaminha internamente cada
requisicao para essa pasta. Com isso, as URLs ficam limpas (por exemplo, /login) e as pastas
config/, src/ e sql/ ficam inacessiveis pela internet.

O banco de dados foi criado no painel da hospedagem e as tabelas foram importadas com o schema.sql
pelo phpMyAdmin. No servidor, foi criado o arquivo .env a partir do .env.example, com as credenciais
de producao, o modo de producao, que oculta mensagens tecnicas de erro, e o HTTPS obrigatorio,
ativado apos a emissao do certificado SSL. A senha do banco existe apenas nesse arquivo do servidor
e nao consta do repositorio nem deste documento. A Tabela 9 resume a configuracao.

**Tabela 9** - Configuracao do ambiente de producao

| Item | Valor |
|
| Hospedagem | InfinityFree (Apache, PHP 8.2 e MySQL) |
| Diretorio da aplicacao | /htdocs |
| Servidor MySQL | sql311.infinityfree.com |
| Banco de dados | if0_43081872_bazar_universitario |
| Ambiente | APP_ENV=production |
| HTTPS | FORCE_HTTPS=true |
| Endereco publico | https://bazar-universitario.infinityfree.me |

### 5.3 Guia de implantacao passo a passo

Os passos a seguir reproduzem a implantacao a partir do repositorio no GitHub. A senha real do banco
nao aparece neste documento nem no repositorio.

**Passo 1 - Obter o codigo**

Clonar o repositorio (git clone https://github.com/Well1ngtonl1ma/bazar-universitario.git) ou baixar
o arquivo ZIP pelo botao "Code" do GitHub.

**Passo 2 - Criar o banco de dados**

No painel do InfinityFree, abrir **MySQL Databases** e criar o banco. O nome recebe o prefixo da
conta (ex.: if0_43081872_bazar_universitario). Anotar o servidor, o nome do banco, o usuario e a
senha exibidos em **MySQL Details**.

**Passo 3 - Importar o script SQL**

Abrir o **phpMyAdmin** pelo painel, selecionar o banco criado na coluna da esquerda, ir a aba
**Importar** e enviar sql/schema.sql. Opcionalmente, importar tambem sql/dados_demo.sql para ter
contas e itens de teste. O schema.sql recria as tabelas e, por isso, nao deve ser importado num
banco com dados que precisem ser mantidos.

**Passo 4 - Configurar as variaveis de ambiente**

Na raiz do projeto, copiar .env.example para um novo arquivo .env e preenche-lo com os dados do
Passo 2, como no exemplo abaixo. Deixar FORCE_HTTPS=false ate concluir o Passo 6.

```env
APP_ENV=production
APP_TZ=America/Sao_Paulo
APP_BASE_URL=
FORCE_HTTPS=false
DB_HOST=sql311.infinityfree.com
DB_PORT=3306
DB_NAME=if0_43081872_bazar_universitario
DB_USER=usuario_mostrado_em_MySQL_Details
DB_PASS=senha_mostrada_em_MySQL_Details
```

**Passo 5 - Enviar os arquivos**

Pelo **Online File Manager** do painel ou por FTP (por exemplo, com o FileZilla), enviar todo o
conteudo do projeto para a pasta /htdocs, mantendo a estrutura de pastas e incluindo o .env e os
tres arquivos .htaccess (raiz, public/ e public/uploads/). A pasta public/uploads precisa de
permissao de escrita (755) para receber as fotos.

**Passo 6 - Ativar o HTTPS**

No painel, emitir o certificado SSL gratuito para o dominio e aguardar a ativacao. Em seguida,
alterar o .env para FORCE_HTTPS=true: a partir dai, todo acesso por http:// e redirecionado para
https://.

**Passo 7 - Verificar a publicacao**

Acessar https://bazar-universitario.infinityfree.me, criar uma conta ou entrar com uma conta de
demonstracao e publicar um item. Conferir tambem a protecao dos arquivos internos: /.env deve
responder 403, e /config/database.php deve responder 404.

**Execucao local (XAMPP).** O mesmo procedimento vale no computador: copiar o projeto para
`C:\xampp\htdocs\bazar-universitario`, criar no phpMyAdmin local o banco bazar_universitario e
importar o schema.sql, copiar o .env.example para .env (os valores padrao ja servem para o XAMPP) e
acessar http://localhost/bazar-universitario/.

## 6. Evidencias de Funcionamento

As figuras a seguir registram o sistema em funcionamento no dominio publicado: login (Figura 4),
listagem na vitrine (Figura 5), cadastro (Figura 6), edicao (Figura 7) e exclusao (Figura 8) de
item, alem das tabelas do banco (Figura 9) e dos arquivos no servidor (Figura 10).

**Figura 4 -** Tela de login em producao

![Tela de login em producao](docs/img/evidencias/04_login.png)

**Figura 5 -** Vitrine em producao

![Vitrine em producao](docs/img/evidencias/05_vitrine.png)

**Figura 6 -** Formulario de publicacao de item na area logada

![Formulario de publicacao de item na area logada](docs/img/evidencias/06_cadastro_item.png)

**Figura 7 -** Edicao de item pelo anunciante

![Edicao de item pelo anunciante](docs/img/evidencias/07_edicao_item.png)

**Figura 8 -** Exclusao de item: confirmacao e mensagem de sucesso

![Exclusao de item: confirmacao e mensagem de sucesso](docs/img/evidencias/08_exclusao_item.png)

**Figura 9 -** Tabelas do banco no phpMyAdmin em producao

![Tabelas do banco no phpMyAdmin em producao](docs/img/evidencias/09_phpmyadmin.png)

**Figura 10 -** Arquivos do projeto na pasta /htdocs do servidor

![Arquivos do projeto na pasta /htdocs do servidor](docs/img/evidencias/10_htdocs.png)

## 7. Conclusao

A Etapa 2 transformou o prototipo local do Bazar Universitario em uma aplicacao web em producao,
acessivel em https://bazar-universitario.infinityfree.me e com codigo-fonte versionado no GitHub. O
sistema atende aos requisitos funcionais RF01 a RF08: o estudante consulta e filtra a vitrine,
cadastra-se, publica itens com foto, manifesta interesse com recado e gerencia anuncios, interesses
e a propria conta, com CRUD completo nas tres entidades principais - usuarios, itens e interesses.

Os requisitos nao funcionais foram atendidos com medidas concretas: senhas com hash bcrypt, Prepared
Statements, escape de toda saida, tokens CSRF, HTTPS obrigatorio, credenciais isoladas no .env e
integridade referencial garantida pelo MySQL. A construcao em PHP puro, no padrao MVC, com Front
Controller e roteador proprio, permitiu a equipe compreender e controlar cada camada da aplicacao.
Os principais desafios foram adaptar o sistema a hospedagem compartilhada, que nao permite criar
bancos por SQL nem apontar o servidor diretamente para a pasta public/, e detectar corretamente o
HTTPS atras do proxy do provedor, sem redirecionamento em loop.

Como evolucao futura, a plataforma pode receber recuperacao de senha por e-mail, notificacao ao
anunciante quando houver um novo interesse e busca por texto na vitrine.

---

## Contas de demonstracao

Criadas pelo script `sql/dados_demo.sql` (senha de todas: `bazar123`). Remova-as apos a avaliacao.

| E-mail | Perfil |
|
| `ana@unaerp.br` | Anunciante de doacoes e trocas, com interessados |
| `bruno@unaerp.br` | Interessado em itens da Ana |
| `carla@unaerp.br` | Anunciante e interessada |
