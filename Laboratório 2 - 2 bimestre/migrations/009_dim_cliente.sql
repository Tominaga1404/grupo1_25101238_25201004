-- 009_dim_cliente.sql
-- Dimensão cliente. Sem "cidade": o nosso cliente não tem esse campo
-- (lacuna do modelo). A cidade da locação vem da dim_filial (010).

-- up
CREATE TABLE dim_cliente (
  sk_cliente INT AUTO_INCREMENT PRIMARY KEY,
  id_origem  INT NOT NULL UNIQUE,
  nome       VARCHAR(150) NOT NULL
);

-- down
DROP TABLE dim_cliente;
