<?php
/**
 * Backfill em lotes (Etapa 1, Passo 2) - equivale ao backfill_cor.php do roteiro.
 * Copia veiculo.status -> veiculo.situacao, 1000 linhas por vez.
 *
 * Uso: php scripts/backfill_situacao.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Somente linha de comando.');
}

require_once __DIR__ . '/../config/config.php';
$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    MIG_USER,
    MIG_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$total = 0;
do {
    // sem filtro em deleted_at: carros "excluídos" (soft delete) também
    // precisam migrar, senão voltariam sem situação ao serem restaurados
    $afetadas = $pdo->exec(
        'UPDATE veiculo SET situacao = status
          WHERE situacao IS NULL AND status IS NOT NULL
          LIMIT 1000'
    );
    $total += $afetadas;
    echo 'Lote: ' . $afetadas . ' linhas' . PHP_EOL;
    usleep(200000); // pausa de 0,2 s entre lotes para não travar o banco
} while ($afetadas > 0);

$faltam = $pdo->query(
    'SELECT COUNT(*) FROM veiculo WHERE situacao IS NULL AND status IS NOT NULL'
)->fetchColumn();
$excluidos = $pdo->query(
    'SELECT COUNT(*) FROM veiculo WHERE deleted_at IS NOT NULL AND situacao IS NOT NULL'
)->fetchColumn();

echo "Total migrado: {$total} | Pendentes: {$faltam} | Excluídos (soft delete) migrados: {$excluidos}" . PHP_EOL;
