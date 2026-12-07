<?php
/**
 * Runner de migrations (Aula 30) - Locadora v2, Parte 02
 *
 * Uso (na raiz do projeto):
 *   php scripts/migrate.php up       aplica todas as migrations pendentes, em ordem
 *   php scripts/migrate.php up 002   aplica as pendentes só ATÉ a 002 (inclusive)
 *   php scripts/migrate.php down     desfaz SOMENTE a última migration aplicada
 *   php scripts/migrate.php status   lista aplicadas e pendentes
 *
 * Formato de cada arquivo em migrations/ (NNN_descricao.sql):
 *   -- up
 *   <UMA instrução SQL>
 *
 *   -- down
 *   <UMA instrução SQL que desfaz o up>
 *
 * Limitação proposital: uma instrução por seção. DDL no MySQL faz COMMIT
 * implícito, então não há como desfazer "meia migration": com uma instrução
 * por arquivo, ou a migration inteira aplicou ou nada aplicou.
 */

// 1) só roda pela linha de comando, nunca pelo navegador
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Somente linha de comando.');
}

// 2) lê a configuração central e usa o usuário ADMINISTRATIVO (MIG_USER)
require_once __DIR__ . '/../config/config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        MIG_USER,
        MIG_PASS,
        [
            PDO::ATTR_ERRMODE                => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
        ]
    );
} catch (PDOException $e) {
    fwrite(STDERR, 'Falha ao conectar como ' . MIG_USER . ': ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

// 3) as migrations ficam em ../migrations/
$dir = realpath(__DIR__ . '/../migrations');

// Tabela de controle: quais migrations já foram aplicadas neste banco
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        versao      VARCHAR(100) NOT NULL PRIMARY KEY,
        aplicada_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
     )'
);

/** Lê um arquivo e separa as seções "-- up" e "-- down". */
function lerMigration(string $arquivo): array
{
    $secoes = ['up' => [], 'down' => []];
    $atual  = null;

    foreach (file($arquivo, FILE_IGNORE_NEW_LINES) as $linha) {
        if (preg_match('/^\s*--\s*(up|down)\s*$/i', $linha, $m)) {
            $atual = strtolower($m[1]);
            continue;
        }
        // comentários e linhas antes da primeira seção são ignorados
        if ($atual === null || preg_match('/^\s*--/', $linha)) {
            continue;
        }
        $secoes[$atual][] = $linha;
    }

    $sql = [];
    foreach ($secoes as $nome => $linhas) {
        $texto = trim(implode("\n", $linhas));
        $texto = rtrim($texto, "; \n\r\t");
        if ($texto === '') {
            throw new RuntimeException(basename($arquivo) . ": seção '-- {$nome}' vazia.");
        }
        if (str_contains($texto, ';')) {
            throw new RuntimeException(basename($arquivo) . ": seção '-- {$nome}' tem mais de uma instrução.");
        }
        $sql[$nome] = $texto;
    }
    return $sql;
}

/** Executa uma instrução; se ela devolver linhas (ex.: SELECT 1), descarta o resultado. */
function executar(PDO $pdo, string $sql): void
{
    $st = $pdo->query($sql);
    if ($st !== false && $st->columnCount() > 0) {
        $st->fetchAll();
    }
    $st?->closeCursor();
}

function arquivos(string $dir): array
{
    $lista = glob($dir . '/[0-9][0-9][0-9]_*.sql');
    sort($lista, SORT_STRING);
    return $lista;
}

function aplicadas(PDO $pdo): array
{
    return $pdo->query('SELECT versao FROM schema_migrations ORDER BY versao')
               ->fetchAll(PDO::FETCH_COLUMN);
}

$comando = $argv[1] ?? 'status';

try {
    switch ($comando) {
        case 'up':
            // alvo opcional: "up 002" para no 002 (permite seguir o roteiro passo a passo)
            $alvo = $argv[2] ?? null;
            if ($alvo !== null && !preg_match('/^\d{3}$/', $alvo)) {
                throw new RuntimeException('Alvo inválido: use o número com 3 dígitos, ex.: up 002');
            }
            $feitas = aplicadas($pdo);
            $total  = 0;
            foreach (arquivos($dir) as $arq) {
                $versao = basename($arq, '.sql');
                if ($alvo !== null && substr($versao, 0, 3) > $alvo) {
                    break;
                }
                if (in_array($versao, $feitas, true)) {
                    continue;
                }
                $sql = lerMigration($arq);
                echo "Aplicando {$versao} ... ";
                executar($pdo, $sql['up']);
                $st = $pdo->prepare('INSERT INTO schema_migrations (versao) VALUES (:v)');
                $st->execute([':v' => $versao]);
                echo "OK" . PHP_EOL;
                $total++;
            }
            echo $total ? "{$total} migration(s) aplicada(s)." . PHP_EOL : 'Nada a aplicar: banco já está atualizado.' . PHP_EOL;
            break;

        case 'down':
            $ultima = $pdo->query('SELECT versao FROM schema_migrations ORDER BY versao DESC LIMIT 1')->fetchColumn();
            if ($ultima === false) {
                echo 'Nenhuma migration aplicada.' . PHP_EOL;
                break;
            }
            $arq = $dir . '/' . $ultima . '.sql';
            if (!is_file($arq)) {
                throw new RuntimeException("Arquivo da migration {$ultima} não encontrado em migrations/.");
            }
            $sql = lerMigration($arq);
            echo "Desfazendo {$ultima} ... ";
            executar($pdo, $sql['down']);
            $st = $pdo->prepare('DELETE FROM schema_migrations WHERE versao = :v');
            $st->execute([':v' => $ultima]);
            echo 'OK' . PHP_EOL;
            break;

        case 'status':
            $feitas = aplicadas($pdo);
            foreach (arquivos($dir) as $arq) {
                $versao = basename($arq, '.sql');
                printf("  [%s] %s%s", in_array($versao, $feitas, true) ? 'x' : ' ', $versao, PHP_EOL);
            }
            break;

        default:
            fwrite(STDERR, "Comando desconhecido. Use: up [NNN] | down | status" . PHP_EOL);
            exit(1);
    }
} catch (Throwable $e) {
    echo 'ERRO' . PHP_EOL;
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
