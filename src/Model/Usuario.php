<?php

declare(strict_types=1);

namespace App\Model;

use App\Core\Database;
use InvalidArgumentException;
use PDO;
use PDOException;

/**
 * Model de usuários: única camada que conversa com a tabela `usuarios`.
 * CRUD completo: criar (cadastro), buscar (login/perfil), atualizar (perfil/senha)
 * e excluir (conta). Todas as consultas usam Prepared Statements.
 */
class Usuario
{
    public const NOME_MIN  = 3;
    public const NOME_MAX  = 100;
    public const EMAIL_MAX = 150;
    public const SENHA_MIN = 8;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConexao();
    }

    // =========================================================
    // VALIDAÇÃO (as mesmas regras no cadastro e no perfil)
    // =========================================================

    /** @return list<string> Erros de nome/e-mail (vazio = válido) */
    public static function validarDados(string $nome, string $email): array
    {
        $erros = [];
        if (mb_strlen($nome) < self::NOME_MIN || mb_strlen($nome) > self::NOME_MAX) {
            $erros[] = 'O nome deve ter entre ' . self::NOME_MIN . ' e ' . self::NOME_MAX . ' caracteres.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > self::EMAIL_MAX) {
            $erros[] = 'Informe um e-mail válido.';
        }
        return $erros;
    }

    /** @return list<string> Erros da nova senha (vazio = válida) */
    public static function validarNovaSenha(string $senha, string $confirmacao): array
    {
        $erros = [];
        if (strlen($senha) < self::SENHA_MIN) {
            $erros[] = 'A senha deve ter pelo menos ' . self::SENHA_MIN . ' caracteres.';
        }
        if ($senha !== $confirmacao) {
            $erros[] = 'As senhas não conferem.';
        }
        return $erros;
    }

    // =========================================================
    // CREATE
    // =========================================================

    /**
     * Cadastra um novo usuário.
     *
     * @return int ID do usuário criado
     * @throws InvalidArgumentException se o e-mail já estiver em uso
     */
    public function criar(string $nome, string $email, string $senha): int
    {
        $email = mb_strtolower(trim($email));

        // 1) Verificação amigável de duplicidade
        if ($this->buscarPorEmail($email) !== null) {
            throw new InvalidArgumentException('Este e-mail já está cadastrado.');
        }

        // 2) Gera o hash (inclui salt aleatório automaticamente)
        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

        $sql = 'INSERT INTO usuarios (nome, email, senha_hash) VALUES (:nome, :email, :senha_hash)';

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':nome'       => trim($nome),
                ':email'      => $email,
                ':senha_hash' => $senhaHash,
            ]);
        } catch (PDOException $e) {
            // 23000 = violação de restrição (UNIQUE). Cobre o caso raro de dois
            // cadastros simultâneos com o mesmo e-mail passarem pelo passo 1.
            if ($e->getCode() === '23000') {
                throw new InvalidArgumentException('Este e-mail já está cadastrado.');
            }
            throw $e;
        }

        return (int) $this->db->lastInsertId();
    }

    // =========================================================
    // READ
    // =========================================================

    /**
     * Busca o usuário completo (inclui senha_hash) — usado no login.
     *
     * @return array{id:int,nome:string,email:string,senha_hash:string,criado_em:string}|null
     */
    public function buscarPorEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nome, email, senha_hash, criado_em FROM usuarios WHERE email = :email LIMIT 1'
        );
        $stmt->execute([':email' => mb_strtolower(trim($email))]);

        $usuario = $stmt->fetch();
        return $usuario ?: null;
    }

    /**
     * Busca dados básicos (SEM o hash da senha) — usado no perfil.
     *
     * @return array{id:int,nome:string,email:string,criado_em:string}|null
     */
    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nome, email, criado_em FROM usuarios WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);

        $usuario = $stmt->fetch();
        return $usuario ?: null;
    }

    /** Confere a senha atual (exigida para trocar e-mail, senha ou excluir a conta). */
    public function verificarSenha(int $id, string $senha): bool
    {
        $stmt = $this->db->prepare('SELECT senha_hash FROM usuarios WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $hash = $stmt->fetchColumn();

        return is_string($hash) && password_verify($senha, $hash);
    }

    // =========================================================
    // UPDATE
    // =========================================================

    /**
     * Atualiza nome e e-mail.
     *
     * @throws InvalidArgumentException se o e-mail já pertencer a OUTRA conta
     */
    public function atualizar(int $id, string $nome, string $email): void
    {
        $email = mb_strtolower(trim($email));

        $existente = $this->buscarPorEmail($email);
        if ($existente !== null && (int) $existente['id'] !== $id) {
            throw new InvalidArgumentException('Este e-mail já está em uso por outra conta.');
        }

        try {
            $stmt = $this->db->prepare('UPDATE usuarios SET nome = :nome, email = :email WHERE id = :id');
            $stmt->execute([':nome' => trim($nome), ':email' => $email, ':id' => $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new InvalidArgumentException('Este e-mail já está em uso por outra conta.');
            }
            throw $e;
        }
    }

    /** Troca a senha (gera um novo hash). */
    public function atualizarSenha(int $id, string $novaSenha): void
    {
        $stmt = $this->db->prepare('UPDATE usuarios SET senha_hash = :senha_hash WHERE id = :id');
        $stmt->execute([':senha_hash' => password_hash($novaSenha, PASSWORD_DEFAULT), ':id' => $id]);
    }

    // =========================================================
    // DELETE
    // =========================================================

    /**
     * Exclui a conta. As chaves estrangeiras com ON DELETE CASCADE apagam
     * junto os itens do usuário, os interesses nesses itens e os interesses
     * que ele registrou em itens de outras pessoas.
     * (As fotos no disco são apagadas pelo controller antes desta chamada.)
     */
    public function excluir(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM usuarios WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
