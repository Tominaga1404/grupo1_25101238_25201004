-- 006_idx_locacao_cliente_data.sql   (006_idx_locacoes_cliente_data do roteiro)
-- Índice composto: igualdade em id_cliente + faixa em data_retirada (Q4).
-- Coluna da igualdade primeiro, coluna da faixa depois.
-- Não precisamos da 007_idx_clientes_cpf: cliente.cpf já tem índice UNIQUE
-- desde a Parte 01. Por isso o modelo estrela começa na 007.

-- up
CREATE INDEX idx_loc_cliente_data ON locacao (id_cliente, data_retirada);

-- down
DROP INDEX idx_loc_cliente_data ON locacao;
