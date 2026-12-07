-- 008_dim_carro.sql
-- Dimensão carro (origem: tabela veiculo). Carros com soft delete continuam
-- na dimensão, marcados com ativo = 0, porque têm locações no histórico.
-- "categoria" é um atributo a mais (desnormalizado de categoria) usado no painel 5.

-- up
CREATE TABLE dim_carro (
  sk_carro   INT AUTO_INCREMENT PRIMARY KEY,
  id_origem  INT NOT NULL UNIQUE,
  placa      VARCHAR(7) NOT NULL,
  modelo     VARCHAR(100) NOT NULL,
  categoria  VARCHAR(50) NOT NULL,
  ativo      TINYINT(1) NOT NULL
);

-- down
DROP TABLE dim_carro;
