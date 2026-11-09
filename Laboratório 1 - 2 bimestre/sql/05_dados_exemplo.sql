-- =====================================================================
-- Dados de exemplo para testar o sistema (categorias, filiais e carros).
-- Executar com root. Pode rodar mais de uma vez: não duplica registros.
-- =====================================================================
USE bd_locadora;

-- Categorias
INSERT INTO categoria (nome_categoria, valor_diaria)
SELECT * FROM (SELECT 'Econômico' AS n, 120.00 AS v) x
 WHERE NOT EXISTS (SELECT 1 FROM categoria WHERE nome_categoria = 'Econômico');
INSERT INTO categoria (nome_categoria, valor_diaria)
SELECT * FROM (SELECT 'Intermediário' AS n, 180.00 AS v) x
 WHERE NOT EXISTS (SELECT 1 FROM categoria WHERE nome_categoria = 'Intermediário');
INSERT INTO categoria (nome_categoria, valor_diaria)
SELECT * FROM (SELECT 'SUV' AS n, 250.00 AS v) x
 WHERE NOT EXISTS (SELECT 1 FROM categoria WHERE nome_categoria = 'SUV');

-- Filiais
INSERT INTO filial (nome_filial, cidade, estado)
SELECT * FROM (SELECT 'Centro' AS n, 'São Paulo' AS c, 'SP' AS e) x
 WHERE NOT EXISTS (SELECT 1 FROM filial WHERE nome_filial = 'Centro');
INSERT INTO filial (nome_filial, cidade, estado)
SELECT * FROM (SELECT 'Aeroporto' AS n, 'Campinas' AS c, 'SP' AS e) x
 WHERE NOT EXISTS (SELECT 1 FROM filial WHERE nome_filial = 'Aeroporto');

-- Carros (a categoria é buscada pelo nome)
INSERT INTO veiculo (modelo, placa, ano, status, id_categoria)
SELECT 'Fiat Mobi', 'ABC1D23', 2022, 'Disponível', id_categoria FROM categoria
 WHERE nome_categoria = 'Econômico' AND NOT EXISTS (SELECT 1 FROM veiculo WHERE placa = 'ABC1D23') LIMIT 1;
INSERT INTO veiculo (modelo, placa, ano, status, id_categoria)
SELECT 'Renault Kwid', 'BRA2E19', 2023, 'Disponível', id_categoria FROM categoria
 WHERE nome_categoria = 'Econômico' AND NOT EXISTS (SELECT 1 FROM veiculo WHERE placa = 'BRA2E19') LIMIT 1;
INSERT INTO veiculo (modelo, placa, ano, status, id_categoria)
SELECT 'Chevrolet Onix', 'QWE4R56', 2024, 'Disponível', id_categoria FROM categoria
 WHERE nome_categoria = 'Intermediário' AND NOT EXISTS (SELECT 1 FROM veiculo WHERE placa = 'QWE4R56') LIMIT 1;
INSERT INTO veiculo (modelo, placa, ano, status, id_categoria)
SELECT 'Jeep Compass', 'XYZ1234', 2023, 'Disponível', id_categoria FROM categoria
 WHERE nome_categoria = 'SUV' AND NOT EXISTS (SELECT 1 FROM veiculo WHERE placa = 'XYZ1234') LIMIT 1;

-- Conferência
SELECT v.id_veiculo, v.modelo, v.placa, v.ano, v.status, c.nome_categoria
  FROM veiculo v LEFT JOIN categoria c ON c.id_categoria = v.id_categoria;
SELECT * FROM filial;
