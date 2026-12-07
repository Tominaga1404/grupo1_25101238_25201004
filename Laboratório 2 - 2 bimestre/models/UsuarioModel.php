<?php
require_once __DIR__ . '/../config/database.php';

/** Usuários do SISTEMA (tabela usuarios), não confundir com usuários do MySQL. */
class UsuarioModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = getConnection();
    }

    public function buscarPorEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, nome, email, senha_hash, perfil FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        return $stmt->fetch() ?: null;
    }

    public function emailExiste(string $email): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM usuarios WHERE email = :email');
        $stmt->execute([':email' => $email]);
        return (bool) $stmt->fetchColumn();
    }

    /** A senha chega em texto e é gravada SOMENTE como hash. */
    public function criar(string $nome, string $email, string $senha, string $perfil): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES (:nome, :email, :hash, :perfil)'
        );
        $stmt->execute([
            ':nome'   => $nome,
            ':email'  => $email,
            ':hash'   => password_hash($senha, PASSWORD_DEFAULT),
            ':perfil' => $perfil,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function atualizarHash(int $id, string $hash): void
    {
        $stmt = $this->pdo->prepare('UPDATE usuarios SET senha_hash = :hash WHERE id = :id');
        $stmt->execute([':hash' => $hash, ':id' => $id]);
    }

    public function listar(): array
    {
        return $this->pdo->query('SELECT id, nome, email, perfil, criado_em FROM usuarios ORDER BY nome')->fetchAll();
    }
}
