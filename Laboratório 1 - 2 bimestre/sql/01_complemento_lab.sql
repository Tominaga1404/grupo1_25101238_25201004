-- =====================================================================
-- Laboratório Locadora v2 - Script complementar
-- Executar UMA vez com o usuário root (ou admin_locadora) no banco bd_locadora.
-- =====================================================================
USE bd_locadora;

-- 0) No banco original a tabela de veículos foi criada com o nome `usuario`
--    (colunas id_veiculo, modelo, placa...). Renomeia para `veiculo`, só se precisar.
--    Os dados e as chaves estrangeiras (locacao, manutencao) são mantidos.
SET @tem_veiculo := (SELECT COUNT(*) FROM information_schema.TABLES
                      WHERE TABLE_SCHEMA = 'bd_locadora' AND TABLE_NAME = 'veiculo');
SET @usuario_e_veiculo := (SELECT COUNT(*) FROM information_schema.COLUMNS
                            WHERE TABLE_SCHEMA = 'bd_locadora' AND TABLE_NAME = 'usuario' AND COLUMN_NAME = 'id_veiculo');
SET @sql := IF(@tem_veiculo = 0 AND @usuario_e_veiculo = 1,
               'RENAME TABLE usuario TO veiculo',
               'SELECT ''tabela veiculo ok'' AS aviso');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ---------------------------------------------------------------------
-- Etapa 3 - Soft delete na tabela de veículos
-- (só adiciona se a coluna ainda não existir; assim o script não para)
-- ---------------------------------------------------------------------
-- Comando equivalente:  ALTER TABLE veiculo ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = 'bd_locadora' AND TABLE_NAME = 'veiculo' AND COLUMN_NAME = 'deleted_at');
SET @sql := IF(@existe = 0,
               'ALTER TABLE veiculo ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL',
               'SELECT ''deleted_at ja existe'' AS aviso');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ---------------------------------------------------------------------
-- Etapa 6 - Usuários do SISTEMA (quem faz login na aplicação)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    senha_hash  VARCHAR(255) NOT NULL,
    perfil      ENUM('admin','atendente') NOT NULL DEFAULT 'atendente',
    criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Usuário inicial: admin@locadora.com / senha: Admin@123
-- O hash abaixo foi gerado com password_hash('Admin@123', PASSWORD_DEFAULT).
-- Troque a senha após o primeiro acesso.
INSERT INTO usuarios (nome, email, senha_hash, perfil)
VALUES ('Administrador', 'admin@locadora.com',
        '$2y$10$71j3Vzep8n.pbOdUwkpf8eclmls8QnohZVNW.5KyE22JTmoTsa7ze', 'admin')
ON DUPLICATE KEY UPDATE senha_hash = '$2y$10$71j3Vzep8n.pbOdUwkpf8eclmls8QnohZVNW.5KyE22JTmoTsa7ze', perfil = 'admin';

-- ---------------------------------------------------------------------
-- Etapa 5 - Usuários do SGBD (quem conecta no MySQL)
-- ---------------------------------------------------------------------
-- Usuário da aplicação: pode ler, inserir e atualizar. NÃO pode DELETE/DROP.
CREATE USER IF NOT EXISTS 'app_locadora'@'localhost' IDENTIFIED BY 'senha_app_123';
ALTER USER 'app_locadora'@'localhost' IDENTIFIED BY 'senha_app_123';  -- garante a senha do config.php
GRANT SELECT, INSERT, UPDATE ON bd_locadora.* TO 'app_locadora'@'localhost';

-- Usuário administrativo: manutenção, backup, DDL.
CREATE USER IF NOT EXISTS 'admin_locadora'@'localhost' IDENTIFIED BY 'senha_admin_123';
ALTER USER 'admin_locadora'@'localhost' IDENTIFIED BY 'senha_admin_123';
GRANT ALL PRIVILEGES ON bd_locadora.* TO 'admin_locadora'@'localhost';

FLUSH PRIVILEGES;

-- Conferência
SHOW GRANTS FOR 'app_locadora'@'localhost';
SHOW GRANTS FOR 'admin_locadora'@'localhost';
