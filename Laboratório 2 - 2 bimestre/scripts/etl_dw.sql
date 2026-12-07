-- =====================================================================
-- Etapa 3, Parte C - ETL do modelo estrela (OLTP -> dimensões -> fato)
--   mysql -u admin_locadora -psenha_admin_123 locadora_lab -e "source scripts/etl_dw.sql"
--
-- Ordem obrigatória: DIMENSÕES ANTES DO FATO (o fato referencia as
-- chaves substitutas das dimensões por FOREIGN KEY).
-- Pode ser executado várias vezes: as dimensões fazem "upsert" e o fato é
-- recarregado inteiro dentro de uma transação.
-- =====================================================================
USE locadora_lab;
SET SESSION cte_max_recursion_depth = 5000;

-- ---------------------------------------------------------------------
-- Dimensão tempo: um registro por dia (2020-01-01 a 2027-12-31)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO dim_tempo (sk_tempo, data, ano, mes, nome_mes, ano_mes, dia_semana)
WITH RECURSIVE dias AS (
  SELECT DATE('2020-01-01') AS d
  UNION ALL SELECT d + INTERVAL 1 DAY FROM dias WHERE d < '2027-12-31'
)
SELECT DATE_FORMAT(d, '%Y%m%d'), d, YEAR(d), MONTH(d),
       ELT(MONTH(d), 'Janeiro','Fevereiro','Marco','Abril','Maio','Junho',
                     'Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'),
       DATE_FORMAT(d, '%Y-%m'),
       ELT(WEEKDAY(d) + 1, 'Segunda','Terca','Quarta','Quinta','Sexta','Sabado','Domingo')
FROM dias;

-- ---------------------------------------------------------------------
-- Dimensão carro: inclui os excluídos (soft delete), marcados como inativos
-- ---------------------------------------------------------------------
INSERT INTO dim_carro (id_origem, placa, modelo, categoria, ativo)
SELECT * FROM (
    SELECT v.id_veiculo, v.placa, v.modelo, c.nome_categoria, v.deleted_at IS NULL
      FROM veiculo v
      JOIN categoria c ON c.id_categoria = v.id_categoria
) AS src (id_origem, placa, modelo, categoria, ativo)
ON DUPLICATE KEY UPDATE placa = src.placa, modelo = src.modelo,
                        categoria = src.categoria, ativo = src.ativo;

-- ---------------------------------------------------------------------
-- Dimensão cliente (sem cidade: lacuna do nosso modelo)
-- ---------------------------------------------------------------------
INSERT INTO dim_cliente (id_origem, nome)
SELECT * FROM (
    SELECT id_cliente, nome FROM cliente
) AS src (id_origem, nome)
ON DUPLICATE KEY UPDATE nome = src.nome;

-- ---------------------------------------------------------------------
-- Dimensão filial (de onde vem a cidade das locações)
-- ---------------------------------------------------------------------
INSERT INTO dim_filial (id_origem, nome_filial, cidade, estado)
SELECT * FROM (
    SELECT id_filial, nome_filial, cidade, estado FROM filial
) AS src (id_origem, nome_filial, cidade, estado)
ON DUPLICATE KEY UPDATE nome_filial = src.nome_filial, cidade = src.cidade, estado = src.estado;

-- ---------------------------------------------------------------------
-- Fato: recarga completa, numa transação. Se o INSERT falhar (ex.: data
-- fora da dim_tempo), o mysql para no erro, a transação não é confirmada
-- e o fato antigo continua intacto, em vez de ficar vazio.
--   status: o nosso esquema não tem status -> derivado da devolução real
--   dias  : concluída = retirada até devolução real; aberta = dias contratados
--           (retirada até devolução prevista); mínimo de 1 dia
-- ---------------------------------------------------------------------
START TRANSACTION;

DELETE FROM fato_locacao;

INSERT INTO fato_locacao (id_locacao, sk_tempo, sk_carro, sk_cliente, sk_filial, status, dias, valor)
SELECT l.id_locacao,
       DATE_FORMAT(l.data_retirada, '%Y%m%d'),
       dc.sk_carro,
       dcl.sk_cliente,
       df.sk_filial,
       IF(l.data_real_devolucao IS NULL, 'aberta', 'concluida'),
       GREATEST(DATEDIFF(COALESCE(l.data_real_devolucao, l.data_prevista_devolucao),
                         l.data_retirada), 1),
       COALESCE(l.valor_total, 0)
  FROM locacao l
  JOIN dim_carro   dc  ON dc.id_origem  = l.id_veiculo
  JOIN dim_cliente dcl ON dcl.id_origem = l.id_cliente
  JOIN dim_filial  df  ON df.id_origem  = l.id_filial_retirada;

COMMIT;

-- ---------------------------------------------------------------------
-- Conferência: o total do fato deve bater com locacao
-- ---------------------------------------------------------------------
SELECT (SELECT COUNT(*) FROM locacao)      AS locacoes_oltp,
       (SELECT COUNT(*) FROM fato_locacao) AS linhas_fato,
       (SELECT COUNT(*) FROM dim_tempo)    AS dias_dim_tempo,
       (SELECT COUNT(*) FROM dim_carro)    AS carros,
       (SELECT COUNT(*) FROM dim_cliente)  AS clientes,
       (SELECT COUNT(*) FROM dim_filial)   AS filiais;
