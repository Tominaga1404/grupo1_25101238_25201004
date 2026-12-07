-- =====================================================================
-- Etapa 3 (Parte B) - Tabela usada para testar backup e restauração
-- Rodar com root ou admin_locadora (app_locadora não tem CREATE/DROP).
-- =====================================================================
USE bd_locadora;

CREATE TABLE IF NOT EXISTS teste_restore (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    descricao VARCHAR(100) NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO teste_restore (descricao) VALUES
    ('registro 1 - antes do backup'),
    ('registro 2 - antes do backup');

SELECT * FROM teste_restore;
