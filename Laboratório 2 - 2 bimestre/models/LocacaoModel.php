<?php
require_once __DIR__ . '/../config/database.php';

class LocacaoModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = getConnection();
    }

    public function listar(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT l.id_locacao, l.data_retirada, l.data_prevista_devolucao, l.data_real_devolucao,
                    l.valor_total, c.nome AS cliente, v.modelo, v.placa,
                    fr.nome_filial AS filial_retirada, fd.nome_filial AS filial_devolucao
               FROM locacao l
               JOIN cliente c  ON c.id_cliente  = l.id_cliente
               JOIN veiculo v  ON v.id_veiculo  = l.id_veiculo
               JOIN filial  fr ON fr.id_filial  = l.id_filial_retirada
          LEFT JOIN filial  fd ON fd.id_filial  = l.id_filial_devolucao
           ORDER BY l.data_retirada DESC, l.id_locacao DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM locacao WHERE id_locacao = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function clientes(): array
    {
        $stmt = $this->pdo->prepare('SELECT id_cliente, nome FROM cliente ORDER BY nome');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function filiais(): array
    {
        $stmt = $this->pdo->prepare('SELECT id_filial, nome_filial, cidade, estado FROM filial ORDER BY nome_filial');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function veiculosDisponiveis(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT v.id_veiculo, v.modelo, v.placa, c.valor_diaria
               FROM veiculo v JOIN categoria c ON c.id_categoria = v.id_categoria
              WHERE v.deleted_at IS NULL AND v.situacao = 'Disponível'
              ORDER BY v.modelo"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Diária do veículo, apenas se ele estiver disponível e não excluído. */
    public function diariaVeiculoDisponivel(int $idVeiculo): ?float
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.valor_diaria
               FROM veiculo v JOIN categoria c ON c.id_categoria = v.id_categoria
              WHERE v.id_veiculo = :id AND v.deleted_at IS NULL AND v.situacao = 'Disponível'"
        );
        $stmt->execute([':id' => $idVeiculo]);
        $valor = $stmt->fetchColumn();
        return $valor === false ? null : (float) $valor;
    }

    public function existe(string $tabela, int $id): bool
    {
        $mapa = ['cliente' => 'id_cliente', 'filial' => 'id_filial'];
        if (!isset($mapa[$tabela])) {
            throw new InvalidArgumentException('Tabela inválida');
        }
        $stmt = $this->pdo->prepare("SELECT 1 FROM {$tabela} WHERE {$mapa[$tabela]} = :id");
        $stmt->execute([':id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    /** Cria a locação e marca o veículo como Alugado na mesma transação. */
    public function criar(array $d): int
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO locacao (data_retirada, data_prevista_devolucao, valor_total,
                                      id_cliente, id_veiculo, id_filial_retirada, id_filial_devolucao)
                 VALUES (:retirada, :prevista, :valor, :cliente, :veiculo, :filial, :filial_dev)'
            );
            $stmt->execute([
                ':retirada' => $d['data_retirada'],
                ':prevista' => $d['data_prevista_devolucao'],
                ':valor'    => $d['valor_total'],
                ':cliente'  => $d['id_cliente'],
                ':veiculo'  => $d['id_veiculo'],
                ':filial'   => $d['id_filial_retirada'],
                // id_filial_devolucao é NOT NULL no banco: até a devolução real,
                // assume-se devolução na mesma filial (atualizada ao devolver)
                ':filial_dev' => $d['id_filial_retirada'],
            ]);
            $id = (int) $this->pdo->lastInsertId();

            $upd = $this->pdo->prepare("UPDATE veiculo SET situacao = 'Alugado' WHERE id_veiculo = :id");
            $upd->execute([':id' => $d['id_veiculo']]);

            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** Registra a devolução e libera o veículo. */
    public function devolver(int $idLocacao, string $dataReal, int $idFilialDevolucao, float $valorTotal): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE locacao
                    SET data_real_devolucao = :data, id_filial_devolucao = :filial, valor_total = :valor
                  WHERE id_locacao = :id AND data_real_devolucao IS NULL'
            );
            $stmt->execute([':data' => $dataReal, ':filial' => $idFilialDevolucao, ':valor' => $valorTotal, ':id' => $idLocacao]);

            $upd = $this->pdo->prepare(
                "UPDATE veiculo SET situacao = 'Disponível'
                  WHERE id_veiculo = (SELECT id_veiculo FROM locacao WHERE id_locacao = :id)"
            );
            $upd->execute([':id' => $idLocacao]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function diariaDaLocacao(int $idLocacao): ?float
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.valor_diaria
               FROM locacao l
               JOIN veiculo v ON v.id_veiculo = l.id_veiculo
               JOIN categoria c ON c.id_categoria = v.id_categoria
              WHERE l.id_locacao = :id'
        );
        $stmt->execute([':id' => $idLocacao]);
        $v = $stmt->fetchColumn();
        return $v === false ? null : (float) $v;
    }
}
