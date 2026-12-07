<?php
/**
 * Configurações da aplicação.
 * ÚNICO arquivo do projeto com credenciais do banco.
 *
 * A aplicação conecta com o usuário LIMITADO app_locadora
 * (SELECT, INSERT, UPDATE). Nunca use root aqui.
 */

// --- Banco de dados ---------------------------------------------------
define('DB_HOST', 'localhost');
// Parte 02: toda a parte prática roda na CÓPIA locadora_lab (nunca no bd_locadora original)
define('DB_NAME', 'locadora_lab');
define('DB_USER', 'app_locadora');
define('DB_PASS', 'senha_app_123');

// --- Somente scripts de linha de comando (migrations, backfill, ETL) ---
// Usuário ADMINISTRATIVO: pode alterar o esquema. A aplicação web nunca usa estas constantes.
define('MIG_USER', 'admin_locadora');
define('MIG_PASS', 'senha_admin_123');

// --- Aplicação ----------------------------------------------------------
define('APP_NOME', 'Locadora v2');

// Arquivo de log de erros (fora da pasta public/)
define('LOG_FILE', __DIR__ . '/../logs/erros.log');

// Tempo máximo de inatividade da sessão (segundos)
define('SESSAO_TIMEOUT', 1800);

// Em produção deixe false: nenhum erro técnico aparece na tela.
define('APP_DEBUG', false);
