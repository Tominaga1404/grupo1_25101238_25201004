<?php
/**
 * Funções utilitárias usadas por controllers e views.
 */

/** Escapa qualquer valor para saída em HTML (proteção contra XSS). */
function e(mixed $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Caminho base da aplicação (ex.: /bd_locadora/public ou vazio no php -S). */
function baseUrl(): string
{
    $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    return rtrim($base, '/');
}

/** Monta uma URL interna. */
function url(string $rota = '/'): string
{
    return baseUrl() . '/' . ltrim($rota, '/');
}

function redirecionar(string $rota): never
{
    header('Location: ' . url($rota));
    exit;
}

/** Mensagens de sucesso/erro exibidas uma única vez após um redirecionamento. */
function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

function consumirFlash(): array
{
    $mensagens = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensagens;
}

/** Renderiza uma view passando variáveis. */
function view(string $nome, array $dados = []): void
{
    extract($dados, EXTR_SKIP);
    require __DIR__ . '/../views/' . $nome . '.php';
}

// --- CSRF ---------------------------------------------------------------
function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfCampo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

function csrfValido(): bool
{
    $enviado = $_POST['csrf'] ?? '';
    return is_string($enviado) && hash_equals(csrfToken(), $enviado);
}

// --- Leitura de entrada -------------------------------------------------
function post(string $campo): string
{
    $v = $_POST[$campo] ?? '';
    return is_string($v) ? trim($v) : '';
}

function usuarioLogado(): bool
{
    return !empty($_SESSION['usuario_id']);
}

function ehAdmin(): bool
{
    return ($_SESSION['perfil'] ?? '') === 'admin';
}
