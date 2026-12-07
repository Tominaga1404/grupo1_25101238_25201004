-- =====================================================================
-- Etapa 0.5 - Carga de volume para testes de desempenho (NÃO é migration)
-- Banco: locadora_lab   |   Usuário: admin_locadora   |   Rodar UMA vez.
--
--   mysql -u admin_locadora -psenha_admin_123 locadora_lab -e "source scripts/gerar_carga.sql"
--
-- O que este script faz:
--   * 3 filiais novas      -> 5 cidades no total (o cliente não tem cidade:
--                             a cidade vem da FILIAL de retirada da locação)
--   * 10.000 clientes       -> nome "Cliente teste <n>", CPF = n com zeros à
--                             esquerda (11 dígitos, único: ex. 00000004242)
--   * 200.000 locações      -> só com clientes, veículos e filiais existentes
--                             (sem violar chaves estrangeiras)
--        - retirada entre 2023-01-01 e 2025-12-30 (inclui junho/2025)
--        - devolução prevista 1 a 7 dias depois
--        - valor_total entre 100 e 499
--        - ~25% abertas (data_real_devolucao NULL) e ~75% concluídas
--
-- Adaptações ao nosso esquema (lacunas do modelo, registradas no LEIAME):
--   * cliente.cidade não existe   -> usamos filial.cidade
--   * locacao.status não existe   -> aberta/concluída é DERIVADO de
--                                    data_real_devolucao; "cancelada" não tem
--                                    como ser representada (lacuna)
--
-- Segurança do script: não há DROP de tabela nem DELETE. Só INSERTs e duas
-- tabelas TEMPORÁRIAS (somem sozinhas ao fim da conexão).
-- Se rodar de novo por engano, o INSERT de clientes falha no CPF repetido
-- (chave UNIQUE) e o script PARA antes de duplicar as locações.
-- =====================================================================
USE locadora_lab;
SET SESSION cte_max_recursion_depth = 250000;

-- ---------------------------------------------------------------------
-- 1) Filiais: completa até 5 cidades (só insere as que não existem)
-- ---------------------------------------------------------------------
INSERT INTO filial (nome_filial, cidade, estado)
SELECT x.nome, x.cidade, x.uf
  FROM (SELECT 'Copacabana' AS nome, 'Rio de Janeiro' AS cidade, 'RJ' AS uf
        UNION ALL SELECT 'Savassi',  'Belo Horizonte', 'MG'
        UNION ALL SELECT 'Batel',    'Curitiba',       'PR') x
 WHERE NOT EXISTS (SELECT 1 FROM filial f WHERE f.cidade = x.cidade);

-- ---------------------------------------------------------------------
-- 2) 10.000 clientes de teste (inserção em lote com CTE recursiva)
-- ---------------------------------------------------------------------
INSERT INTO cliente (nome, cpf, cnh, telefone, email)
WITH RECURSIVE seq (n) AS (
    SELECT 1 UNION ALL SELECT n + 1 FROM seq WHERE n < 10000
)
SELECT CONCAT('Cliente teste ', n),
       LPAD(n, 11, '0'),                          -- CPF único: 00000000001 ...
       CONCAT('9', LPAD(n, 10, '0')),             -- CNH única: 90000000001 ...
       CONCAT('11', 900000000 + n),               -- telefone fictício
       CONCAT('cliente', n, '@teste.com')
  FROM seq;

-- ---------------------------------------------------------------------
-- 3) Listas numeradas (1..N) dos ids existentes, para sortear sem
--    "buracos" e nunca apontar para um id que não existe
-- ---------------------------------------------------------------------
CREATE TEMPORARY TABLE tmp_cli (rn INT PRIMARY KEY, id INT NOT NULL)
SELECT ROW_NUMBER() OVER (ORDER BY id_cliente) AS rn, id_cliente AS id FROM cliente;

CREATE TEMPORARY TABLE tmp_vei (rn INT PRIMARY KEY, id INT NOT NULL)
SELECT ROW_NUMBER() OVER (ORDER BY id_veiculo) AS rn, id_veiculo AS id FROM veiculo;

CREATE TEMPORARY TABLE tmp_fil (rn INT PRIMARY KEY, id INT NOT NULL)
SELECT ROW_NUMBER() OVER (ORDER BY id_filial) AS rn, id_filial AS id FROM filial;

-- A tabela temporária só pode ser lida uma vez por consulta no MySQL;
-- a filial de devolução usa uma cópia.
CREATE TEMPORARY TABLE tmp_fil2 (rn INT PRIMARY KEY, id INT NOT NULL)
SELECT rn, id FROM tmp_fil;

SET @qc := (SELECT COUNT(*) FROM tmp_cli);
SET @qv := (SELECT COUNT(*) FROM tmp_vei);
SET @qf := (SELECT COUNT(*) FROM tmp_fil);

-- ---------------------------------------------------------------------
-- 4) Sorteio de 200.000 locações (materializado numa tabela temporária
--    para que cada RAND() seja calculado uma única vez por linha)
-- ---------------------------------------------------------------------
CREATE TEMPORARY TABLE tmp_sorteio (
    n INT PRIMARY KEY, rc INT, rv INT, rf INT, rf2 INT,
    retirada DATETIME, dias INT, valor DECIMAL(10,2), aberta TINYINT
)
WITH RECURSIVE seq (n) AS (
    SELECT 1 UNION ALL SELECT n + 1 FROM seq WHERE n < 200000
)
SELECT n,
       1 + FLOOR(RAND() * @qc)                                   AS rc,
       1 + FLOOR(RAND() * @qv)                                   AS rv,
       1 + FLOOR(RAND() * @qf)                                   AS rf,
       1 + FLOOR(RAND() * @qf)                                   AS rf2,
       -- 2023-01-01 + 0..1094 dias (até 2025-12-30), entre 08h e 18h
       TIMESTAMP('2023-01-01 08:00:00')
         + INTERVAL FLOOR(RAND() * 1095) DAY
         + INTERVAL FLOOR(RAND() * 600) MINUTE                   AS retirada,
       1 + FLOOR(RAND() * 7)                                     AS dias,
       100 + FLOOR(RAND() * 400)                                 AS valor,
       RAND() < 0.25                                             AS aberta
  FROM seq;

INSERT INTO locacao (data_retirada, data_prevista_devolucao, data_real_devolucao,
                     valor_total, id_cliente, id_veiculo,
                     id_filial_retirada, id_filial_devolucao)
SELECT s.retirada,
       s.retirada + INTERVAL s.dias DAY,
       IF(s.aberta, NULL, s.retirada + INTERVAL s.dias DAY),
       s.valor,
       c.id, v.id, f.id, f2.id
  FROM tmp_sorteio s
  JOIN tmp_cli  c  ON c.rn  = s.rc
  JOIN tmp_vei  v  ON v.rn  = s.rv
  JOIN tmp_fil  f  ON f.rn  = s.rf
  JOIN tmp_fil2 f2 ON f2.rn = s.rf2;

-- ---------------------------------------------------------------------
-- 5) Conferência
-- ---------------------------------------------------------------------
SELECT (SELECT COUNT(*) FROM cliente)  AS clientes,
       (SELECT COUNT(*) FROM locacao)  AS locacoes,
       (SELECT COUNT(DISTINCT cidade) FROM filial) AS cidades,
       (SELECT MIN(data_retirada) FROM locacao) AS primeira,
       (SELECT MAX(data_retirada) FROM locacao) AS ultima;

SELECT IF(data_real_devolucao IS NULL, 'aberta', 'concluida') AS status_derivado,
       COUNT(*) AS qtd,
       ROUND(100 * COUNT(*) / (SELECT COUNT(*) FROM locacao), 1) AS pct
  FROM locacao
 GROUP BY status_derivado;
