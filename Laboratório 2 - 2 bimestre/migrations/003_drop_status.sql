-- 003_drop_status.sql   (equivale à 003_drop_cor do roteiro)
-- CONTRAIR: só depois que o código lê e grava apenas veiculo.situacao.
-- ATENÇÃO: o down recria a coluna, mas VAZIA. Os dados apagados no up só
-- voltam restaurando um backup (Parte 01, Etapa 3).

-- up
ALTER TABLE veiculo DROP COLUMN status;

-- down
ALTER TABLE veiculo ADD COLUMN status VARCHAR(30) NULL;
