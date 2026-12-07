<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Model de Carros -> tabela `veiculo`.
 * Toda consulta usa prepared statement e toda listagem ignora registros
 * com soft delete (deleted_at IS NULL).
 */
class CarroModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = getConnection();
    }

    public function listar(string $busca = ''): array
    {
        $sql = 'SELECT v.id_veiculo, v.modelo, v.placa, v.ano, v.situacao, v.id_categoria,
                       c.nome_categoria, c.valor_diaria
                  FROM veiculo v
             LEFT JOIN categoria c ON c.id_categoria = v.id_categoria
                 WHERE v.deleted_at IS NULL';
        $params = [];

        if ($busca !== '') {
            $sql .= ' AND (v.modelo LIKE :busca OR v.placa LIKE :busca2)';
            $params[':busca']  = '%' . $busca . '%';
            $params[':busca2'] = '%' . $busca . '%';
        }

        $sql .= ' ORDER BY v.modelo';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function listarExcluidos(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_veiculo, modelo, placa, ano, deleted_at
               FROM veiculo
              WHERE deleted_at IS NOT NULL
              ORDER BY deleted_at DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_veiculo, modelo, placa, ano, situacao, id_categoria
               FROM veiculo
              WHERE id_veiculo = :id AND deleted_at IS NULL'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function placaEmUso(string $placa, ?int $ignorarId = null): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM veiculo WHERE placa = :placa AND id_veiculo <> :id'
        );
        $stmt->execute([':placa' => $placa, ':id' => $ignorarId ?? 0]);
        return (bool) $stmt->fetchColumn();
    }

    public function categorias(): array
    {
        $stmt = $this->pdo->prepare('SELECT id_categoria, nome_categoria, valor_diaria FROM categoria ORDER BY nome_categoria');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function categoriaExiste(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM categoria WHERE id_categoria = :id');
        $stmt->execute([':id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    public function inserir(array $d): int
    {
        $stmt = $this->pdo->prepare(
            // Etapa 1: a coluna antiga "status" foi substituída por "situacao"
            // (migrations 002 e 003). Passo 3 gravava nas duas; Passo 3b, só na nova.
            'INSERT INTO veiculo (modelo, placa, ano, situacao, id_categoria)
             VALUES (:modelo, :placa, :ano, :situacao, :id_categoria)'
        );
        $stmt->execute([
            ':modelo'       => $d['modelo'],
            ':placa'        => $d['placa'],
            ':ano'          => $d['ano'],
            ':situacao'     => $d['situacao'],
            ':id_categoria' => $d['id_categoria'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function atualizar(int $id, array $d): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE veiculo
                SET modelo = :modelo, placa = :placa, ano = :ano,
                    situacao = :situacao, id_categoria = :id_categoria
              WHERE id_veiculo = :id AND deleted_at IS NULL'
        );
        $stmt->execute([
            ':modelo'       => $d['modelo'],
            ':placa'        => $d['placa'],
            ':ano'          => $d['ano'],
            ':situacao'     => $d['situacao'],
            ':id_categoria' => $d['id_categoria'],
            ':id'           => $id,
        ]);
    }

    /** "Excluir" = soft delete (UPDATE), permitido para app_locadora. */
    public function excluir(int $id): bool
    {
        $stmt = $this->pdo->prepare('UPDATE veiculo SET deleted_at = NOW() WHERE id_veiculo = :id AND deleted_at IS NULL');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function restaurar(int $id): bool
    {
        $stmt = $this->pdo->prepare('UPDATE veiculo SET deleted_at = NULL WHERE id_veiculo = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * DELETE físico. Existe só para a demonstração da Etapa 5:
     * com o usuário app_locadora o MySQL NEGA (erro 1142).
     */
    public function excluirDefinitivo(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM veiculo WHERE id_veiculo = :id');
        $stmt->execute([':id' => $id]);
    }
}
