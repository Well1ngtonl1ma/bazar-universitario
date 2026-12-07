<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Leitor de arquivo .env sem bibliotecas externas.
 *
 * Formato aceito (um por linha):
 *     CHAVE=valor
 *     CHAVE="valor com espaços"
 *     # comentário
 *
 * Ordem de prioridade de uma configuração:
 *   1. variável de ambiente real (SetEnv do Apache, painel da hospedagem)
 *   2. arquivo .env na raiz do projeto
 *   3. valor padrão definido no código (config/*.php)
 *
 * O .env NUNCA vai para o GitHub (.gitignore). O repositório leva só o
 * .env.example, com as chaves e valores de exemplo.
 */
final class Env
{
    /** @var array<string, string> Valores lidos do arquivo .env */
    private static array $valores = [];

    private static bool $carregado = false;

    /** Lê o arquivo .env (se existir). Chamado uma única vez pelo index.php. */
    public static function carregar(string $arquivo): void
    {
        self::$carregado = true;

        if (!is_file($arquivo) || !is_readable($arquivo)) {
            return; // sem .env: valem as variáveis reais e os padrões do código
        }

        $linhas = file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        foreach ($linhas as $linha) {
            $linha = trim($linha);

            // Ignora comentários e linhas sem "="
            if ($linha === '' || str_starts_with($linha, '#') || !str_contains($linha, '=')) {
                continue;
            }

            [$chave, $valor] = array_map('trim', explode('=', $linha, 2));

            // Aceita "export CHAVE=valor" (formato de shell)
            if (str_starts_with($chave, 'export ')) {
                $chave = trim(substr($chave, 7));
            }
            if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $chave)) {
                continue; // só chaves em MAIÚSCULAS_COM_UNDERLINE
            }

            self::$valores[$chave] = self::limparValor($valor);
        }
    }

    /**
     * Devolve a configuração pedida, respeitando a prioridade descrita acima.
     */
    public static function get(string $chave, ?string $padrao = null): ?string
    {
        // 1) variável de ambiente real
        $real = $_SERVER[$chave] ?? getenv($chave);
        if (is_string($real) && $real !== '') {
            return $real;
        }

        // 2) arquivo .env
        if (array_key_exists($chave, self::$valores) && self::$valores[$chave] !== '') {
            return self::$valores[$chave];
        }

        // 3) padrão do código
        return $padrao;
    }

    /** Lê uma configuração booleana: true/false, 1/0, on/off, yes/no. */
    public static function bool(string $chave, bool $padrao = false): bool
    {
        $valor = self::get($chave);
        if ($valor === null) {
            return $padrao;
        }
        return filter_var($valor, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $padrao;
    }

    public static function foiCarregado(): bool
    {
        return self::$carregado;
    }

    /** Remove aspas e comentários no fim da linha: valor "a b" # obs -> a b */
    private static function limparValor(string $valor): string
    {
        if ($valor === '') {
            return '';
        }

        $aspa = $valor[0];
        if (($aspa === '"' || $aspa === "'") && ($fim = strpos($valor, $aspa, 1)) !== false) {
            $conteudo = substr($valor, 1, $fim - 1);
            // Entre aspas duplas, \n vira quebra de linha (padrão dos arquivos .env)
            return $aspa === '"' ? str_replace(['\\n', '\\"'], ["\n", '"'], $conteudo) : $conteudo;
        }

        // Sem aspas: " #" inicia um comentário
        $posComentario = strpos($valor, ' #');
        if ($posComentario !== false) {
            $valor = substr($valor, 0, $posComentario);
        }
        return trim($valor);
    }
}
