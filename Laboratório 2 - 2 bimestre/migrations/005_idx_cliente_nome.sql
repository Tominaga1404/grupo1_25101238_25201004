-- 005_idx_cliente_nome.sql   (005_idx_clientes_nome do roteiro)
-- Índice para busca de cliente por nome (só ajuda em busca por PREFIXO).

-- up
CREATE INDEX idx_cli_nome ON cliente (nome);

-- down
DROP INDEX idx_cli_nome ON cliente;
