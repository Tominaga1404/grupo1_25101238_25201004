-- =====================================================================
-- Etapa 0 (1 e 2) - Criar a cópia locadora_lab e dar os privilégios
-- Executar como ROOT (ex.: no HeidiSQL, que já está logado como root).
-- Depois disso, backup, restauração, carga e migrations usam só o
-- admin_locadora: o root não é mais necessário.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS locadora_lab CHARACTER SET utf8mb4;

-- Aplicação web: só lê e grava dados (sem DELETE, DROP, ALTER...)
GRANT SELECT, INSERT, UPDATE ON locadora_lab.* TO 'app_locadora'@'localhost';

-- Restauração, migrations, backfill, carga e ETL: usuário administrativo
GRANT ALL PRIVILEGES ON locadora_lab.* TO 'admin_locadora'@'localhost';

FLUSH PRIVILEGES;

SHOW GRANTS FOR 'app_locadora'@'localhost';
SHOW GRANTS FOR 'admin_locadora'@'localhost';
