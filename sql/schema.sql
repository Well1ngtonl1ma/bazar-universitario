-- =============================================================
-- Bazar Universitário - estrutura completa do banco de dados
-- MySQL 5.7+ / 8.x  |  MariaDB 10.4+ (XAMPP)  |  InfinityFree
--
-- COMO USAR (igual no XAMPP e no InfinityFree):
--   1. Crie o banco vazio
--        XAMPP ......... phpMyAdmin > Novo > "bazar_universitario" > utf8mb4_unicode_ci
--        InfinityFree .. painel > MySQL Databases (o nome ganha o prefixo if0_...)
--   2. No phpMyAdmin, SELECIONE o banco na coluna da esquerda
--   3. Aba Importar > este arquivo > Importar
--   4. (opcional) importe também sql/dados_demo.sql
--
-- O script NÃO tem CREATE DATABASE nem USE: assim ele roda no banco
-- selecionado, inclusive em hospedagens que não permitem criar bancos.
--
-- ATENÇÃO: o script é REPRODUZÍVEL. Ele apaga e recria as tabelas, então
-- executá-lo num banco com dados APAGA esses dados.
--
-- Convenção de nomes: snake_case em tudo (tabelas no plural, chave
-- primária "id", chaves estrangeiras "<tabela_no_singular>_id").
-- =============================================================

SET NAMES utf8mb4;
SET time_zone = '-03:00';

-- Desliga as checagens de FK só durante a recriação (permite apagar em qualquer ordem)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS interesses;
DROP TABLE IF EXISTS itens;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- -------------------------------------------------------------
-- usuarios: contas dos alunos
-- Guarda só o HASH da senha (bcrypt via password_hash), nunca a senha.
-- -------------------------------------------------------------
CREATE TABLE usuarios (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    senha_hash  VARCHAR(255) NOT NULL,
    criado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_usuarios       PRIMARY KEY (id),
    CONSTRAINT uq_usuarios_email UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- categorias: classificação dos itens (dados fixos, inseridos abaixo)
-- -------------------------------------------------------------
CREATE TABLE categorias (
    id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome  VARCHAR(60)  NOT NULL,

    CONSTRAINT pk_categorias      PRIMARY KEY (id),
    CONSTRAINT uq_categorias_nome UNIQUE (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- itens: anúncios (usuarios 1:N itens, categorias 1:N itens)
-- tipo   -> define a subclasse PHP: 'doacao' = ItemDoacao, 'troca' = ItemTroca
-- status -> só 'disponivel' aparece na vitrine
-- imagem -> só o NOME do arquivo em public/uploads/ (NULL = imagem padrão)
-- -------------------------------------------------------------
CREATE TABLE itens (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id     INT UNSIGNED NOT NULL,
    categoria_id   INT UNSIGNED NOT NULL,
    nome           VARCHAR(120) NOT NULL,
    descricao      TEXT         NULL,
    tipo           ENUM('doacao', 'troca')                     NOT NULL DEFAULT 'doacao',
    imagem         VARCHAR(255) NULL,
    status         ENUM('disponivel', 'reservado', 'concluido') NOT NULL DEFAULT 'disponivel',
    concluido_em   DATETIME     NULL,
    criado_em      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT pk_itens PRIMARY KEY (id),

    -- Excluir a conta apaga os anúncios do usuário
    CONSTRAINT fk_itens_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE ON UPDATE CASCADE,
    -- Não deixa excluir uma categoria que ainda tem itens
    CONSTRAINT fk_itens_categoria FOREIGN KEY (categoria_id)
        REFERENCES categorias (id) ON DELETE RESTRICT ON UPDATE CASCADE,

    -- Índices para as consultas mais usadas (vitrine, filtro, painel)
    INDEX idx_itens_status (status),
    INDEX idx_itens_tipo (tipo),
    INDEX idx_itens_criado_em (criado_em),
    INDEX idx_itens_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- interesses: aluno interessado em um item (usuarios N:N itens)
-- mensagem -> recado opcional para o anunciante (editável pelo interessado)
-- -------------------------------------------------------------
CREATE TABLE interesses (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    item_id     INT UNSIGNED NOT NULL,
    usuario_id  INT UNSIGNED NOT NULL,
    mensagem    VARCHAR(500) NULL,
    criado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_interesses PRIMARY KEY (id),

    -- Excluir o item ou a conta apaga os interesses ligados a eles
    CONSTRAINT fk_interesses_item FOREIGN KEY (item_id)
        REFERENCES itens (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_interesses_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE ON UPDATE CASCADE,

    -- O mesmo aluno só registra interesse uma vez por item
    CONSTRAINT uq_interesses_item_usuario UNIQUE (item_id, usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -------------------------------------------------------------
-- Dados obrigatórios: categorias padrão
-- -------------------------------------------------------------
INSERT INTO categorias (nome) VALUES
    ('Livros'),
    ('Eletrônicos'),
    ('Material de Estudo'),
    ('Móveis'),
    ('Outros');
