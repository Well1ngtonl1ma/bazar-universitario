<?php

/**
 * Credenciais do banco de dados.
 *
 * Os valores vêm do arquivo .env (ou de variáveis de ambiente reais).
 * Nenhuma credencial real fica neste arquivo nem no GitHub.
 *
 *   Local (XAMPP) ...... .env com DB_USER=root e DB_PASS vazio
 *   InfinityFree ....... .env com o host sqlXXX, o banco if0_..., usuário e senha do painel
 *
 * Fallback: sem .env, usa o padrão do XAMPP (127.0.0.1, root, sem senha),
 * que não dá acesso a nenhum servidor externo.
 */

use App\Core\Env;

return [
    'host'    => Env::get('DB_HOST', '127.0.0.1'),
    'port'    => (int) Env::get('DB_PORT', '3306'),
    'dbname'  => Env::get('DB_NAME', 'bazar_universitario'),
    'user'    => Env::get('DB_USER', 'root'),
    'pass'    => Env::get('DB_PASS', ''),
    'charset' => 'utf8mb4',
];
