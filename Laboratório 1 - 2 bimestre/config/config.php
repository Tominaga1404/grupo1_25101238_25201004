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
define('DB_NAME', 'bd_locadora');
define('DB_USER', 'app_locadora');
define('DB_PASS', 'senha_app_123');

// --- Aplicação ----------------------------------------------------------
define('APP_NOME', 'Locadora v2');

// Arquivo de log de erros (fora da pasta public/)
define('LOG_FILE', __DIR__ . '/../logs/erros.log');

// Tempo máximo de inatividade da sessão (segundos)
define('SESSAO_TIMEOUT', 1800);

// Em produção deixe false: nenhum erro técnico aparece na tela.
define('APP_DEBUG', false);
