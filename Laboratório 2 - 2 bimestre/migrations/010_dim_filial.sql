-- 010_dim_filial.sql   (dimensão a mais, adaptada ao nosso esquema)
-- Filial de retirada: é onde está a cidade/estado no nosso modelo (painel 4).

-- up
CREATE TABLE dim_filial (
  sk_filial   INT AUTO_INCREMENT PRIMARY KEY,
  id_origem   INT NOT NULL UNIQUE,
  nome_filial VARCHAR(100) NOT NULL,
  cidade      VARCHAR(100) NOT NULL,
  estado      CHAR(2) NOT NULL
);

-- down
DROP TABLE dim_filial;
