<?php
require_once __DIR__ . '/../config/database.php';

class ClienteModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = getConnection();
    }

    public function listar(string $busca = ''): array
    {
        $sql = 'SELECT id_cliente, nome, cpf, cnh, telefone, email FROM cliente';
        $params = [];

        if ($busca !== '') {
            $sql .= ' WHERE nome LIKE :busca OR cpf LIKE :busca2';
            $params[':busca']  = '%' . $busca . '%';
            $params[':busca2'] = '%' . $busca . '%';
        }

        $sql .= ' ORDER BY nome';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id_cliente, nome, cpf, cnh, telefone, email FROM cliente WHERE id_cliente = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Verifica duplicidade de CPF ou CNH (ignorando o próprio registro na edição). */
    public function documentoEmUso(string $coluna, string $valor, ?int $ignorarId = null): bool
    {
        // Nome de coluna NÃO pode ser parâmetro do prepare: usamos lista branca.
        if (!in_array($coluna, ['cpf', 'cnh'], true)) {
            throw new InvalidArgumentException('Coluna inválida');
        }
        $stmt = $this->pdo->prepare("SELECT 1 FROM cliente WHERE {$coluna} = :valor AND id_cliente <> :id");
        $stmt->execute([':valor' => $valor, ':id' => $ignorarId ?? 0]);
        return (bool) $stmt->fetchColumn();
    }

    public function inserir(array $d): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO cliente (nome, cpf, cnh, telefone, email)
             VALUES (:nome, :cpf, :cnh, :telefone, :email)'
        );
        $stmt->execute([
            ':nome'     => $d['nome'],
            ':cpf'      => $d['cpf'],
            ':cnh'      => $d['cnh'],
            ':telefone' => $d['telefone'] !== '' ? $d['telefone'] : null,
            ':email'    => $d['email'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function atualizar(int $id, array $d): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE cliente
                SET nome = :nome, cpf = :cpf, cnh = :cnh, telefone = :telefone, email = :email
              WHERE id_cliente = :id'
        );
        $stmt->execute([
            ':nome'     => $d['nome'],
            ':cpf'      => $d['cpf'],
            ':cnh'      => $d['cnh'],
            ':telefone' => $d['telefone'] !== '' ? $d['telefone'] : null,
            ':email'    => $d['email'],
            ':id'       => $id,
        ]);
    }
}
