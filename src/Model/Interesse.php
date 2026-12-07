<?php

declare(strict_types=1);

namespace App\Model;

use App\Core\Database;
use PDO;
use PDOException;

/**
 * Model de interesses (tabela `interesses`): o vínculo "aluno X quer o item Y".
 *
 * CRUD completo:
 *   CREATE  criar()               -> "Tenho interesse" (com recado opcional)
 *   READ    listarPorItem()       -> lista do anunciante
 *           listarPorUsuario()    -> "Meus interesses" no painel
 *           listarRecebidos()     -> feed do painel do anunciante
 *   UPDATE  atualizarMensagem()   -> o interessado edita o recado
 *   DELETE  excluir()             -> o interessado cancela o interesse
 *
 * UPDATE e DELETE filtram por usuario_id no WHERE: só o autor mexe no
 * próprio interesse, mesmo que alguém forje o formulário.
 */
class Interesse
{
    public const MENSAGEM_MAX = 500;

    private static function db(): PDO
    {
        return Database::getConexao();
    }

    /** @return list<string> Erros da mensagem (vazio = válida) */
    public static function validarMensagem(string $mensagem): array
    {
        return mb_strlen($mensagem) > self::MENSAGEM_MAX
            ? ['A mensagem pode ter no máximo ' . self::MENSAGEM_MAX . ' caracteres.']
            : [];
    }

    // =========================================================
    // CREATE
    // =========================================================

    /**
     * Registra o interesse. A UNIQUE (item_id, usuario_id) do banco impede
     * duplicidade: num segundo clique, o erro 23000 é capturado e devolve false.
     *
     * @return bool true = registrado agora | false = já existia
     */
    public static function criar(int $itemId, int $usuarioId, ?string $mensagem = null): bool
    {
        try {
            $stmt = self::db()->prepare(
                'INSERT INTO interesses (item_id, usuario_id, mensagem) VALUES (:item_id, :usuario_id, :mensagem)'
            );
            $stmt->execute([
                ':item_id'    => $itemId,
                ':usuario_id' => $usuarioId,
                ':mensagem'   => self::mensagemOuNull($mensagem),
            ]);
            return true;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return false;
            }
            throw $e;
        }
    }

    // =========================================================
    // READ
    // =========================================================

    /**
     * Interesse de um usuário num item (para a tela de detalhes).
     *
     * @return array{id:int, item_id:int, usuario_id:int, mensagem:?string, criado_em:string}|null
     */
    public static function buscarDoUsuario(int $itemId, int $usuarioId): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT id, item_id, usuario_id, mensagem, criado_em
               FROM interesses
              WHERE item_id = :item_id AND usuario_id = :usuario_id
              LIMIT 1'
        );
        $stmt->execute([':item_id' => $itemId, ':usuario_id' => $usuarioId]);
        $linha = $stmt->fetch();
        return $linha ?: null;
    }

    /**
     * @return array{id:int, item_id:int, usuario_id:int, mensagem:?string, criado_em:string}|null
     */
    public static function buscarPorId(int $id): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT id, item_id, usuario_id, mensagem, criado_em FROM interesses WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $linha = $stmt->fetch();
        return $linha ?: null;
    }

    /**
     * Interessados num item, para o anunciante combinar a entrega.
     *
     * @return list<array{nome:string, email:string, mensagem:?string, criado_em:string}>
     */
    public static function listarPorItem(int $itemId): array
    {
        $stmt = self::db()->prepare(
            'SELECT u.nome, u.email, it.mensagem, it.criado_em
               FROM interesses it
              INNER JOIN usuarios u ON u.id = it.usuario_id
              WHERE it.item_id = :item_id
              ORDER BY it.criado_em ASC, it.id ASC'
        );
        $stmt->execute([':item_id' => $itemId]);
        return $stmt->fetchAll();
    }

    /**
     * Interesses que o usuário registrou ("Meus interesses" no painel).
     *
     * @return list<array{id:int, item_id:int, item_nome:string, item_tipo:string, item_status:string,
     *                    item_imagem:?string, dono_nome:string, mensagem:?string, criado_em:string}>
     */
    public static function listarPorUsuario(int $usuarioId): array
    {
        $stmt = self::db()->prepare(
            'SELECT it.id, it.item_id, it.mensagem, it.criado_em,
                    i.nome   AS item_nome,
                    i.tipo   AS item_tipo,
                    i.status AS item_status,
                    i.imagem AS item_imagem,
                    u.nome   AS dono_nome
               FROM interesses it
              INNER JOIN itens    i ON i.id = it.item_id
              INNER JOIN usuarios u ON u.id = i.usuario_id
              WHERE it.usuario_id = :usuario_id
              ORDER BY it.criado_em DESC, it.id DESC'
        );
        $stmt->execute([':usuario_id' => $usuarioId]);
        return $stmt->fetchAll();
    }

    /**
     * Últimos interesses recebidos nos itens do usuário (feed do painel).
     *
     * @return list<array{item_id:int, item_nome:string, nome:string, email:string, mensagem:?string, criado_em:string}>
     */
    public static function listarRecebidos(int $usuarioId, int $limite = 5): array
    {
        $stmt = self::db()->prepare(
            'SELECT i.id AS item_id, i.nome AS item_nome, u.nome, u.email, it.mensagem, it.criado_em
               FROM interesses it
              INNER JOIN itens    i ON i.id = it.item_id
              INNER JOIN usuarios u ON u.id = it.usuario_id
              WHERE i.usuario_id = :usuario_id
              ORDER BY it.criado_em DESC, it.id DESC
              LIMIT :limite'
        );
        $stmt->bindValue(':usuario_id', $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);   // LIMIT exige inteiro
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // =========================================================
    // UPDATE
    // =========================================================

    /** Edita o recado. false se o interesse não existir ou não for do usuário. */
    public static function atualizarMensagem(int $id, int $usuarioId, ?string $mensagem): bool
    {
        if (!self::pertenceA($id, $usuarioId)) {
            return false;
        }
        $stmt = self::db()->prepare(
            'UPDATE interesses SET mensagem = :mensagem WHERE id = :id AND usuario_id = :usuario_id'
        );
        $stmt->execute([
            ':mensagem'   => self::mensagemOuNull($mensagem),
            ':id'         => $id,
            ':usuario_id' => $usuarioId,
        ]);
        return true;
    }

    // =========================================================
    // DELETE
    // =========================================================

    /** Cancela o interesse. false se não existir ou não for do usuário. */
    public static function excluir(int $id, int $usuarioId): bool
    {
        $stmt = self::db()->prepare('DELETE FROM interesses WHERE id = :id AND usuario_id = :usuario_id');
        $stmt->execute([':id' => $id, ':usuario_id' => $usuarioId]);
        return $stmt->rowCount() > 0;
    }

    // ---------------------------------------------------------
    // Auxiliares
    // ---------------------------------------------------------

    private static function pertenceA(int $id, int $usuarioId): bool
    {
        $stmt = self::db()->prepare('SELECT 1 FROM interesses WHERE id = :id AND usuario_id = :usuario_id');
        $stmt->execute([':id' => $id, ':usuario_id' => $usuarioId]);
        return $stmt->fetchColumn() !== false;
    }

    /** Recado vazio é gravado como NULL. */
    private static function mensagemOuNull(?string $mensagem): ?string
    {
        $mensagem = trim($mensagem ?? '');
        return $mensagem === '' ? null : $mensagem;
    }
}
