<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Informações da requisição que dependem do servidor/hospedagem.
 *
 * Por que existe: no InfinityFree (e em qualquer hospedagem com proxy na frente),
 * o HTTPS termina no proxy. O Apache recebe a requisição em HTTP comum, então
 * $_SERVER['HTTPS'] pode vir vazio mesmo com o cadeado no navegador. Quem olha
 * só essa variável redireciona para https para sempre: redirecionamento em loop.
 *
 * Os métodos recebem o array $server por parâmetro (e não leem $_SERVER direto)
 * para poderem ser testados com cenários simulados.
 */
final class Http
{
    /**
     * A conexão do navegador é HTTPS? Mesmos sinais que o InfinityFree
     * recomenda checar no .htaccess (X-Forwarded-Proto, HTTPS, CF-Visitor).
     *
     * @param array<string, mixed> $server normalmente $_SERVER
     */
    public static function ehHttps(array $server): bool
    {
        $https = strtolower((string) ($server['HTTPS'] ?? ''));
        if ($https !== '' && $https !== 'off' && $https !== '0') {
            return true;
        }

        // Proxy: "https" ou lista "https, http" (o primeiro valor é o do navegador)
        $proto = strtolower(trim(explode(',', (string) ($server['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        if ($proto === 'https') {
            return true;
        }

        if (strtolower((string) ($server['HTTP_X_FORWARDED_SSL'] ?? '')) === 'on') {
            return true;
        }

        // Cloudflare: CF-Visitor: {"scheme":"https"}
        if (str_contains((string) ($server['HTTP_CF_VISITOR'] ?? ''), '"https"')) {
            return true;
        }

        return strtolower((string) ($server['REQUEST_SCHEME'] ?? '')) === 'https'
            || (string) ($server['SERVER_PORT'] ?? '') === '443';
    }

    /**
     * Prefixo das URLs da aplicação.
     *
     *   php -S (public/ como raiz) ................. ""
     *   XAMPP  /bazar-universitario/public/login ... "/bazar-universitario/public"
     *   XAMPP  /bazar-universitario/login .......... "/bazar-universitario"  (via .htaccess da raiz)
     *   InfinityFree  /login ....................... ""                     (via .htaccess da raiz)
     *   InfinityFree  /public/login ................ "/public"               (links antigos continuam valendo)
     *
     * @param array<string, mixed> $server
     * @param string $forcado valor de APP_BASE_URL no .env ("" = detectar)
     */
    public static function baseUrl(array $server, string $forcado = ''): string
    {
        if ($forcado !== '') {
            return rtrim('/' . trim($forcado, '/'), '/');
        }

        // Pasta do index.php vista pela web: "", "/public" ou "/bazar-universitario/public"
        // Barras normalizadas antes e depois do dirname (no Windows, dirname('/x.php') devolve "\")
        $script      = str_replace('\\', '/', (string) ($server['SCRIPT_NAME'] ?? '/index.php'));
        $pastaScript = rtrim(str_replace('\\', '/', dirname($script)), '/');
        if ($pastaScript === '' || $pastaScript === '.') {
            return '';
        }

        $caminho = (string) (parse_url((string) ($server['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');

        // URL digitada já contém a pasta do script (ex.: .../public/login)
        if ($caminho === $pastaScript || str_starts_with($caminho, $pastaScript . '/')) {
            return $pastaScript;
        }

        // A URL não tem "/public": a requisição chegou pelo rewrite interno da raiz
        if (str_ends_with($pastaScript, '/public')) {
            return substr($pastaScript, 0, -strlen('/public'));
        }

        return $pastaScript;
    }

    /**
     * Endereço https:// equivalente ao atual, para o redirecionamento FORCE_HTTPS.
     * Devolve null se o Host for inválido (não redireciona para lugar estranho).
     *
     * @param array<string, mixed> $server
     */
    public static function urlHttps(array $server): ?string
    {
        $host = strtolower((string) ($server['HTTP_HOST'] ?? ''));
        if (!preg_match('/^[a-z0-9.-]+(:\d+)?$/', $host)) {
            return null;
        }
        $host = (string) preg_replace('/:80$/', '', $host);
        $uri  = (string) ($server['REQUEST_URI'] ?? '/');

        return 'https://' . $host . ($uri !== '' && $uri[0] === '/' ? $uri : '/');
    }
}
