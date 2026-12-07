<?php
/**
 * FRONT CONTROLLER - única porta de entrada da aplicação.
 * Tudo fora de public/ (config, models, controllers, views, logs)
 * nunca é acessado diretamente pelo navegador.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

// ---------------------------------------------------------------------------
// Erros: nada técnico na tela; tudo vai para logs/erros.log
// ---------------------------------------------------------------------------
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', LOG_FILE);
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e): void {
    registrarErro($e, 'nao_tratada');
    http_response_code(500);
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Erro</title>'
       . '<p>Não foi possível concluir a operação. Tente novamente.</p>';
});

// ---------------------------------------------------------------------------
// Sessão segura
// ---------------------------------------------------------------------------
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,                                   // JS não lê o cookie
    'secure'   => !empty($_SERVER['HTTPS']),              // só HTTPS quando houver
    'samesite' => 'Lax',
]);
session_start();

// Cabeçalhos básicos de segurança
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

// ---------------------------------------------------------------------------
// Proteção de rotas
// ---------------------------------------------------------------------------
function exigirLogin(): void
{
    if (empty($_SESSION['usuario_id'])) {
        flash('erro', 'Faça login para continuar.');
        header('Location: ' . url('/login'));
        exit;
    }

    // Expira a sessão após inatividade
    if (isset($_SESSION['ultimo_acesso']) && time() - $_SESSION['ultimo_acesso'] > SESSAO_TIMEOUT) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('erro', 'Sua sessão expirou. Entre novamente.');
        header('Location: ' . url('/login'));
        exit;
    }
    $_SESSION['ultimo_acesso'] = time();

    // Páginas autenticadas não ficam no cache (botão "voltar" após logout)
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
}

function exigirAdmin(): void
{
    exigirLogin();
    if (($_SESSION['perfil'] ?? '') !== 'admin') {
        http_response_code(403);
        flash('erro', 'Acesso permitido apenas para administradores.');
        header('Location: ' . url('/carros'));
        exit;
    }
}

// ---------------------------------------------------------------------------
// Roteamento:  'METODO /rota' => [Controller, método, nível de acesso]
// ---------------------------------------------------------------------------
$rotas = [
    'GET /'                          => ['CarroController',   'index',             'login'],
    'GET /login'                     => ['AuthController',    'formLogin',         'publica'],
    'POST /login'                    => ['AuthController',    'login',             'publica'],
    'GET /logout'                    => ['AuthController',    'logout',            'publica'],

    'GET /usuarios'                  => ['AuthController',    'usuarios',          'admin'],
    'POST /usuarios/salvar'          => ['AuthController',    'cadastrarUsuario',  'admin'],

    'GET /carros'                    => ['CarroController',   'index',             'login'],
    'GET /carros/novo'               => ['CarroController',   'novo',              'login'],
    'POST /carros/salvar'            => ['CarroController',   'salvar',            'login'],
    'GET /carros/editar'             => ['CarroController',   'editar',            'login'],
    'POST /carros/atualizar'         => ['CarroController',   'atualizar',         'login'],
    'POST /carros/excluir'           => ['CarroController',   'excluir',           'login'],
    'GET /carros/lixeira'            => ['CarroController',   'lixeira',           'login'],
    'POST /carros/restaurar'         => ['CarroController',   'restaurar',         'login'],
    'POST /carros/excluir-definitivo'=> ['CarroController',   'excluirDefinitivo', 'admin'],

    'GET /clientes'                  => ['ClienteController', 'index',             'login'],
    'POST /clientes/salvar'          => ['ClienteController', 'salvar',            'login'],
    'GET /clientes/editar'           => ['ClienteController', 'editar',            'login'],
    'POST /clientes/atualizar'       => ['ClienteController', 'atualizar',         'login'],

    'GET /locacoes'                  => ['LocacaoController', 'index',             'login'],
    'GET /locacoes/nova'             => ['LocacaoController', 'nova',              'login'],
    'POST /locacoes/salvar'          => ['LocacaoController', 'salvar',            'login'],
    'POST /locacoes/devolver'        => ['LocacaoController', 'devolver',          'login'],
];

// Descobre a rota pedida, descontando a pasta base (ex.: /bd_locadora/public)
$caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base    = baseUrl();
if ($base !== '' && str_starts_with($caminho, $base)) {
    $caminho = substr($caminho, strlen($base));
}
if (str_starts_with($caminho, '/index.php')) {
    $caminho = substr($caminho, strlen('/index.php'));
}
$caminho = '/' . trim($caminho, '/');
$metodo  = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$chave   = $metodo . ' ' . $caminho;

if (!isset($rotas[$chave])) {
    http_response_code(404);
    view('404', ['caminho' => $caminho]);
    exit;
}

[$classe, $acao, $acesso] = $rotas[$chave];

if ($acesso === 'login') {
    exigirLogin();
} elseif ($acesso === 'admin') {
    exigirAdmin();
}

// Todo POST precisa do token CSRF da sessão
if ($metodo === 'POST' && !csrfValido()) {
    http_response_code(400);
    flash('erro', 'Formulário expirado. Tente novamente.');
    header('Location: ' . url(usuarioLogado() ? '/carros' : '/login'));
    exit;
}

require_once __DIR__ . '/../controllers/' . $classe . '.php';

// Erro de conexão (ex.: senha do app_locadora errada) também cai aqui
try {
    (new $classe())->$acao();
} catch (PDOException $e) {
    registrarErro($e, "{$classe}::{$acao}");
    http_response_code(500);
    view('erro', []);
}
