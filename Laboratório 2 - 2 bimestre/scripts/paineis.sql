-- =====================================================================
-- Etapa 3, Parte D - Consultas dos painéis (todas partem da FATO)
--   mysql -t -u admin_locadora -psenha_admin_123 locadora_lab -e "source scripts/paineis.sql"
--
-- Decisões (ver LEIAME):
--  * "cancelada" não existe no nosso esquema (lacuna); o filtro
--    status <> 'cancelada' fica nas consultas para quando existir.
--  * Faturamento = receita REALIZADA = locações concluídas.
--    Locações abertas contam como locação, mas o valor delas é "a receber".
-- =====================================================================

-- Painel 1 - Modelos de carro mais alugados (ranking)
SELECT c.modelo,
       c.categoria,
       COUNT(*) AS locacoes
  FROM fato_locacao f
  JOIN dim_carro c ON c.sk_carro = f.sk_carro
 WHERE f.status <> 'cancelada'
 GROUP BY c.modelo, c.categoria
 ORDER BY locacoes DESC
 LIMIT 5;

-- Painel 2 - Locações por mês (evolução)
SELECT t.ano_mes,
       COUNT(*)                                                AS locacoes,
       SUM(CASE WHEN f.status = 'concluida' THEN f.valor END)  AS faturamento
  FROM fato_locacao f
  JOIN dim_tempo t ON t.sk_tempo = f.sk_tempo
 WHERE f.status <> 'cancelada'
 GROUP BY t.ano_mes
 ORDER BY t.ano_mes;

-- Painel 3 - Faturamento total e ticket médio (quanto?), por ano
SELECT t.ano,
       COUNT(*)              AS locacoes_concluidas,
       SUM(f.valor)          AS faturamento,
       ROUND(AVG(f.valor),2) AS ticket_medio
  FROM fato_locacao f
  JOIN dim_tempo t ON t.sk_tempo = f.sk_tempo
 WHERE f.status = 'concluida'
 GROUP BY t.ano
 ORDER BY t.ano;

-- Painel 3 (total geral, roll up de todos os anos)
SELECT COUNT(*)              AS locacoes_concluidas,
       SUM(f.valor)          AS faturamento_total,
       ROUND(AVG(f.valor),2) AS ticket_medio
  FROM fato_locacao f
 WHERE f.status = 'concluida';

-- Painel 4 - Cidade com mais locações (pela filial de retirada) e participação
SELECT fl.cidade,
       fl.estado,
       COUNT(*) AS locacoes,
       ROUND(100 * COUNT(*) / SUM(COUNT(*)) OVER (), 1) AS participacao_pct
  FROM fato_locacao f
  JOIN dim_filial fl ON fl.sk_filial = f.sk_filial
 WHERE f.status <> 'cancelada'
 GROUP BY fl.cidade, fl.estado
 ORDER BY locacoes DESC
 LIMIT 5;

-- Painel 5 (livre) - Faturamento por categoria de carro em cada ano (pivot)
SELECT c.categoria,
       SUM(CASE WHEN t.ano = 2023 THEN f.valor ELSE 0 END) AS fat_2023,
       SUM(CASE WHEN t.ano = 2024 THEN f.valor ELSE 0 END) AS fat_2024,
       SUM(CASE WHEN t.ano = 2025 THEN f.valor ELSE 0 END) AS fat_2025,
       SUM(f.valor)                                        AS fat_total
  FROM fato_locacao f
  JOIN dim_carro c ON c.sk_carro = f.sk_carro
  JOIN dim_tempo t ON t.sk_tempo = f.sk_tempo
 WHERE f.status = 'concluida'
 GROUP BY c.categoria
 ORDER BY fat_total DESC;

-- EXPLAIN de uma consulta de painel (Painel 2): a fato usa os índices
-- criados pelas FOREIGN KEY?
EXPLAIN SELECT t.ano_mes, COUNT(*) AS locacoes, SUM(f.valor) AS faturamento
  FROM fato_locacao f
  JOIN dim_tempo t ON t.sk_tempo = f.sk_tempo
 WHERE f.status <> 'cancelada'
 GROUP BY t.ano_mes
 ORDER BY t.ano_mes;

-- Painel 2 recortado (slice) em um único mês: aqui o índice da FK sk_tempo ajuda
EXPLAIN SELECT COUNT(*), SUM(f.valor)
  FROM fato_locacao f
  JOIN dim_tempo t ON t.sk_tempo = f.sk_tempo
 WHERE t.ano_mes = '2025-06';
