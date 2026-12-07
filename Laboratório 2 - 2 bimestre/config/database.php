<?php
require_once __DIR__ . '/config.php';

/**
 * Conexão PDO centralizada.
 * Reaproveita a mesma conexão durante a requisição.
 */
function getConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    return $pdo;
}

/**
 * Registra um erro técnico em logs/erros.log com data e hora.
 * O usuário nunca vê esse conteúdo, apenas uma mensagem genérica.
 */
function registrarErro(Throwable $e, string $contexto = ''): void
{
    $linha = sprintf(
        "[%s] %s%s: %s em %s:%d%s",
        date('c'),
        $contexto !== '' ? $contexto . ' | ' : '',
        get_class($e),
        $e->getMessage(),
        basename($e->getFile()),
        $e->getLine(),
        PHP_EOL
    );
    error_log($linha, 3, LOG_FILE);
}

/** Código de erro do MySQL (ex.: 1062 duplicado, 1142 comando negado). */
function codigoErroMysql(PDOException $e): int
{
    return (int) ($e->errorInfo[1] ?? 0);
}
