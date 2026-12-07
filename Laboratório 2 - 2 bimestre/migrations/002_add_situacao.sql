-- 002_add_situacao.sql   (equivale à 002_add_cor_externa do roteiro)
-- EXPANDIR: a coluna de texto veiculo.status passará a se chamar
-- veiculo.situacao. Primeiro criamos a coluna nova ao lado da antiga.
-- Ela nasce NULL de propósito: o código antigo, que ainda não conhece a
-- coluna, continua conseguindo inserir carros sem informá-la.

-- up
ALTER TABLE veiculo ADD COLUMN situacao VARCHAR(30) NULL;

-- down
ALTER TABLE veiculo DROP COLUMN situacao;
