<?php

declare(strict_types=1);

/**
 * FRONT CONTROLLER
 * Toda requisição passa por aqui. Fluxo:
 *   0) arquivos estáticos (só no servidor embutido do PHP)
 *   1) autoload (App\ -> src/) e leitura do .env
 *   2) ambiente (local x produção), HTTPS e cabeçalhos de segurança
 *   3) sessão segura + token CSRF
 *   4) BASE_URL e helpers das views
 *   5) rotas -> dispatch para o controller certo
 */

use App\Core\Env;
use App\Core\Http;
use App\Core\Router;

// -------------------------------------------------------------
// 0) Servidor embutido (php -S): serve css/js/imagens existentes em public/.
//    No Apache, quem faz isso é o .htaccess.
// -------------------------------------------------------------
if (PHP_SAPI === 'cli-server') {
    $caminho = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $arquivo = __DIR__ . $caminho;

    // Mesma regra do uploads/.htaccess: dessa pasta, só imagens
    if (str_contains($caminho, '/uploads/') && !preg_match('/\.(jpg|png|webp)$/', $caminho)) {
        http_response_code(404);
        exit;
    }
    if ($arquivo !== __FILE__ && is_file($arquivo)) {
        return false;
    }
}

// -------------------------------------------------------------
// 1) Autoload PSR-4 simplificado (sem Composer) + variáveis do .env
//    App\Core\Router  ->  src/Core/Router.php
// -------------------------------------------------------------
define('ROOT_PATH', dirname(__DIR__));

spl_autoload_register(function (string $classe): void {
    $prefixo = 'App\\';
    if (!str_starts_with($classe, $prefixo)) {
        return; // não é uma classe do nosso projeto
    }

    $relativo = substr($classe, strlen($prefixo));                 // "Core\Router"
    $arquivo  = ROOT_PATH . '/src/' . str_replace('\\', '/', $relativo) . '.php';

    if (is_file($arquivo)) {
        require $arquivo;
    }
});

// O .env fica na RAIZ do projeto (fora de public/) e nunca vai para o Git
Env::carregar(ROOT_PATH . '/.env');

/** @var array{env:string, timezone:string, base_url:string, force_https:bool} $app */
$app = require ROOT_PATH . '/config/app.php';

// -------------------------------------------------------------
// 2) Ambiente, HTTPS e cabeçalhos de segurança
// -------------------------------------------------------------
define('APP_ENV', $app['env']);

// Fuso fixo: XAMPP vem com Europe/Berlin e servidores costumam usar UTC
date_default_timezone_set($app['timezone']);

error_reporting(E_ALL);
ini_set('display_errors', APP_ENV === 'production' ? '0' : '1');
ini_set('log_errors', '1');

// HTTPS detectado também atrás do proxy da hospedagem (ver src/Core/Http.php)
define('IS_HTTPS', Http::ehHttps($_SERVER));

// FORCE_HTTPS=true no .env: http:// vira https://.
// Só em GET/HEAD (redirecionar um POST perderia o formulário). Como a detecção
// acima enxerga o HTTPS do proxy, não há redirecionamento em loop.
if ($app['force_https'] && !IS_HTTPS && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    $destino = Http::urlHttps($_SERVER);
    if ($destino !== null) {
        header('Location: ' . $destino, true, 301);
        exit;
    }
}

header('X-Content-Type-Options: nosniff');          // navegador não "adivinha" o tipo do arquivo
header('X-Frame-Options: SAMEORIGIN');              // impede o site de ser embutido em iframe alheio (clickjacking)
header('Referrer-Policy: strict-origin-when-cross-origin');
// CSP: só carrega scripts do próprio site e do CDN do Bootstrap. Um <script> injetado não roda.
// Em HTTPS, upgrade-insecure-requests evita "conteúdo misto" (algum recurso pedido em http://).
header("Content-Security-Policy: default-src 'self'; "
    . "script-src 'self' https://cdn.jsdelivr.net; "
    . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
    . "font-src 'self' https://cdn.jsdelivr.net; "
    . "img-src 'self' data: blob:; "
    . "form-action 'self'; frame-ancestors 'self'; base-uri 'self'; object-src 'none'"
    . (IS_HTTPS ? '; upgrade-insecure-requests' : ''));

// -------------------------------------------------------------
// 3) Sessão com cookies mais seguros
// -------------------------------------------------------------
ini_set('session.use_strict_mode', '1');   // recusa IDs de sessão inventados pelo cliente
session_set_cookie_params([
    'lifetime' => 0,          // expira ao fechar o navegador
    'path'     => '/',
    'httponly' => true,       // JavaScript não acessa o cookie (mitiga XSS)
    'samesite' => 'Lax',      // não envia o cookie em POSTs vindos de outros sites
    'secure'   => IS_HTTPS,   // em HTTPS, o cookie nunca trafega por http://
]);
session_start();

// Token CSRF único por sessão, usado em todos os formulários POST
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// -------------------------------------------------------------
// 4) BASE_URL: prefixo das URLs, calculado sozinho (ver Http::baseUrl).
//    Os links são sempre relativos ao domínio ("/login"), sem "http://",
//    então funcionam igual em http e https: nada de assets quebrados.
// -------------------------------------------------------------
define('BASE_URL', Http::baseUrl($_SERVER, $app['base_url']));

/**
 * Escapa texto para HTML (proteção contra XSS).
 * REGRA DO PROJETO: todo dado dinâmico impresso nas views passa por e().
 */
function e(?string $valor): string
{
    return htmlspecialchars($valor ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Monta uma URL interna JÁ ESCAPADA para uso em atributos HTML.
 * url('/login') -> "/bazar-universitario/login"
 */
function url(string $caminho = '/'): string
{
    return e(BASE_URL . '/' . ltrim($caminho, '/'));
}

/** Campo oculto com o token CSRF para colocar dentro de cada <form method="post">. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

// -------------------------------------------------------------
// 5) Rotas: URL -> "Controller@metodo"
// -------------------------------------------------------------
$router = new Router(BASE_URL);

// Público
$router->get('/', 'HomeController@index');                            // vitrine (?categoria=X)
$router->get('/itens/detalhes', 'ItemController@detalhes');           // ?id=X

// Autenticação
$router->get('/login', 'AuthController@login');
$router->post('/login', 'AuthController@autenticar');
$router->get('/cadastro', 'AuthController@cadastro');                 // CREATE usuário (formulário)
$router->post('/cadastro', 'AuthController@registrar');               // CREATE usuário
$router->post('/logout', 'AuthController@logout');                    // POST + CSRF

// Conta do usuário (logado)
$router->get('/perfil', 'UsuarioController@perfil');                  // READ usuário
$router->post('/perfil', 'UsuarioController@atualizar');              // UPDATE nome/e-mail
$router->post('/perfil/senha', 'UsuarioController@alterarSenha');     // UPDATE senha
$router->post('/perfil/excluir', 'UsuarioController@excluir');        // DELETE conta

// Itens (logado). O ID vai na query string nos GET e em campo oculto nos POST.
$router->get('/itens/criar', 'ItemController@criar');                 // formulário
$router->post('/itens/criar', 'ItemController@salvar');               // CREATE + upload
$router->get('/itens/editar', 'ItemController@editar');               // formulário (dono)
$router->post('/itens/editar', 'ItemController@atualizar');           // UPDATE + upload (dono)
$router->post('/itens/deletar', 'ItemController@deletar');            // DELETE (dono)
$router->post('/itens/concluir', 'ItemController@concluir');          // status -> concluido (dono)
$router->post('/itens/reabrir', 'ItemController@reabrir');            // concluido -> disponivel (dono)

// Interesses (logado, não dono do item)
$router->post('/interesses/criar', 'InteresseController@criar');      // CREATE
$router->post('/interesses/editar', 'InteresseController@atualizar'); // UPDATE mensagem
$router->post('/interesses/excluir', 'InteresseController@excluir');  // DELETE (cancelar)

// Painel do usuário (READ de itens e interesses)
$router->get('/dashboard', 'ItemController@dashboard');
$router->get('/meus-itens', 'ItemController@meusItens');              // compatibilidade: redireciona p/ /dashboard

// -------------------------------------------------------------
// 6) Rede de segurança: qualquer exceção não tratada (ex.: banco caiu)
//    vira uma página amigável, e o detalhe técnico vai só para o log.
// -------------------------------------------------------------
set_exception_handler(function (Throwable $e): void {
    error_log('[Bazar] ' . $e::class . ': ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);

    // Em ambiente local, mostra o erro para facilitar a depuração
    $detalhe = APP_ENV !== 'production'
        ? '<pre class="text-start small bg-white border rounded p-3 mt-3">' . e($e->getMessage()) . '</pre>'
        : '';

    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Erro | Bazar Universitário</title>'
       . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>'
       . '<body class="d-flex align-items-center justify-content-center vh-100" style="background:#f3f5f9">'
       . '<div class="text-center container" style="max-width:640px"><h1 class="display-4 fw-bold" style="color:#0b3168">Ops!</h1>'
       . '<p class="lead">Algo deu errado. Verifique se o MySQL está ligado e tente novamente.</p>'
       . $detalhe
       . '<a href="' . url('/') . '" class="btn mt-2" style="background:#f4b41a;color:#0b3168;font-weight:600">Voltar à vitrine</a>'
       . '</div></body></html>';
});

$router->dispatch($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD']);
