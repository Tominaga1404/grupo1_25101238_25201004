-- =====================================================================
-- Etapa 2 - Diagnóstico de consultas (rodar ANTES e DEPOIS dos índices)
--   mysql -t -u admin_locadora -psenha_admin_123 locadora_lab -e "source scripts/etapa2_explain.sql"
-- (-t = saída em tabela; só leitura, não altera nada)
-- Nomes adaptados: locacoes -> locacao, clientes -> cliente,
--                  cliente_id -> id_cliente
-- =====================================================================

-- Estatísticas atualizadas, para o "rows" estimado ser confiável
ANALYZE TABLE cliente, locacao;

SHOW INDEX FROM locacao;
SHOW INDEX FROM cliente;

-- Q1: faixa de datas
EXPLAIN SELECT * FROM locacao
 WHERE data_retirada >= '2025-06-01' AND data_retirada < '2025-07-01';

-- Q2: mesma pergunta, com função na coluna
EXPLAIN SELECT * FROM locacao
 WHERE DATE_FORMAT(data_retirada, '%Y-%m') = '2025-06';

-- Q3: nome terminando em...
EXPLAIN SELECT * FROM cliente WHERE nome LIKE '%123';

-- Q4: cliente + data (cliente 4242 existe após a carga)
EXPLAIN SELECT * FROM locacao
 WHERE id_cliente = 4242 AND data_retirada >= '2025-01-01';

-- Parte C - reescritas
-- Q3 reescrita: prefixo
EXPLAIN SELECT * FROM cliente WHERE nome LIKE 'Cliente teste 123%';

-- Q5: conversão implícita (cpf é CHAR(11))
EXPLAIN SELECT * FROM cliente WHERE cpf = 4242;
EXPLAIN SELECT * FROM cliente WHERE cpf = '00000004242';

-- Tempo real da Q1
EXPLAIN ANALYZE SELECT * FROM locacao
 WHERE data_retirada >= '2025-06-01' AND data_retirada < '2025-07-01';

-- Tempo real da Q2 (comparação com a Q1 depois dos índices)
EXPLAIN ANALYZE SELECT * FROM locacao
 WHERE DATE_FORMAT(data_retirada, '%Y-%m') = '2025-06';
