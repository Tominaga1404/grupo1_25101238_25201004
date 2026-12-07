-- =====================================================================
-- Preparar um MySQL 8.4 (ex.: Laragon novo) para receber o locadora_lab
-- Executar como ROOT (HeidiSQL do Laragon: root, senha em branco por padrão).
--
-- Resolve o "ERROR 1524: Plugin 'mysql_native_password' is not loaded":
-- no MySQL 8.4 o método de senha antigo vem desativado, então as contas do
-- projeto passam a usar caching_sha2_password (o padrão do MySQL 8).
-- Pode rodar mais de uma vez.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS locadora_lab CHARACTER SET utf8mb4;

-- Cria as contas, se não existirem...
CREATE USER IF NOT EXISTS 'app_locadora'@'localhost'   IDENTIFIED BY 'senha_app_123';
CREATE USER IF NOT EXISTS 'admin_locadora'@'localhost' IDENTIFIED BY 'senha_admin_123';

-- ...e, se já existirem com o método antigo, troca o método e a senha
ALTER USER 'app_locadora'@'localhost'   IDENTIFIED WITH caching_sha2_password BY 'senha_app_123';
ALTER USER 'admin_locadora'@'localhost' IDENTIFIED WITH caching_sha2_password BY 'senha_admin_123';

-- Mesmos privilégios do laboratório
GRANT SELECT, INSERT, UPDATE ON locadora_lab.* TO 'app_locadora'@'localhost';
GRANT ALL PRIVILEGES ON locadora_lab.* TO 'admin_locadora'@'localhost';

FLUSH PRIVILEGES;

-- Conferência: as duas contas devem aparecer com caching_sha2_password
SELECT user, host, plugin FROM mysql.user WHERE user LIKE '%locadora';
