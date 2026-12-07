-- 004_idx_locacao_data.sql   (004_idx_locacoes_data do roteiro)
-- Índice para filtros por faixa de data de retirada (Q1).

-- up
CREATE INDEX idx_loc_data ON locacao (data_retirada);

-- down
DROP INDEX idx_loc_data ON locacao;
