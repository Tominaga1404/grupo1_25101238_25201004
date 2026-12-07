-- =====================================================================
-- Etapa 5 - Teste de privilégios
-- Conectar como app_locadora:   mysql -u app_locadora -p bd_locadora
-- e rodar os comandos abaixo um a um, anotando o resultado.
-- =====================================================================

-- PERMITIDOS para app_locadora
SELECT id_veiculo, modelo, placa FROM veiculo LIMIT 3;                    -- OK
UPDATE veiculo SET deleted_at = NOW() WHERE id_veiculo = -1;              -- OK (0 linhas)
INSERT INTO teste_restore (descricao) VALUES ('inserido pelo app');       -- OK

-- NEGADOS para app_locadora (ERROR 1142 ... command denied to user 'app_locadora')
DELETE FROM veiculo WHERE id_veiculo = 1;
DROP TABLE teste_restore;
TRUNCATE TABLE veiculo;
ALTER TABLE veiculo ADD COLUMN x INT;
CREATE TABLE tabela_invasora (id INT);
-- GRANT também é negado (ERROR 1044 / 1142)
GRANT SELECT ON bd_locadora.* TO 'outro'@'localhost';
