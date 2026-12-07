-- 007_dim_tempo.sql   (008_dim_tempo do roteiro: como não precisamos da
-- 007_idx_clientes_cpf, a numeração do modelo estrela começa na 007)
-- Dimensão tempo: uma linha por dia.

-- up
CREATE TABLE dim_tempo (
  sk_tempo   INT PRIMARY KEY,          -- AAAAMMDD
  data       DATE NOT NULL,
  ano        SMALLINT NOT NULL,
  mes        TINYINT NOT NULL,
  nome_mes   VARCHAR(15) NOT NULL,
  ano_mes    CHAR(7) NOT NULL,
  dia_semana VARCHAR(15) NOT NULL
);

-- down
DROP TABLE dim_tempo;
