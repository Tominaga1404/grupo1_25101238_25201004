<?php
$titulo = 'Nova locação';
require __DIR__ . '/../partials/header.php';
$erro = fn(string $campo) => isset($erros[$campo]) ? '<div class="campo-erro">' . e($erros[$campo]) . '</div>' : '';
$sel  = fn(string $campo, $valor) => (string) ($dados[$campo] ?? '') === (string) $valor ? 'selected' : '';
?>
<div class="card">
    <h2>Nova locação</h2>
    <form method="post" action="<?= e(url('/locacoes/salvar')) ?>" novalidate>
        <?= csrfCampo() ?>
        <div class="linha">
            <div>
                <label for="id_cliente">Cliente *</label>
                <select id="id_cliente" name="id_cliente">
                    <option value="">Selecione...</option>
                    <?php foreach ($clientes as $c): ?>
                        <option value="<?= e($c['id_cliente']) ?>" <?= $sel('id_cliente', $c['id_cliente']) ?>><?= e($c['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $erro('id_cliente') ?>
            </div>
            <div>
                <label for="id_veiculo">Veículo disponível *</label>
                <select id="id_veiculo" name="id_veiculo">
                    <option value="">Selecione...</option>
                    <?php foreach ($veiculos as $v): ?>
                        <option value="<?= e($v['id_veiculo']) ?>" <?= $sel('id_veiculo', $v['id_veiculo']) ?>>
                            <?= e($v['modelo'] . ' – ' . $v['placa']) ?> (R$ <?= e(number_format((float) $v['valor_diaria'], 2, ',', '.')) ?>/dia)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $erro('id_veiculo') ?>
            </div>
            <div>
                <label for="id_filial_retirada">Filial de retirada *</label>
                <select id="id_filial_retirada" name="id_filial_retirada">
                    <option value="">Selecione...</option>
                    <?php foreach ($filiais as $f): ?>
                        <option value="<?= e($f['id_filial']) ?>" <?= $sel('id_filial_retirada', $f['id_filial']) ?>>
                            <?= e($f['nome_filial'] . ' – ' . $f['cidade'] . '/' . $f['estado']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $erro('id_filial_retirada') ?>
            </div>
        </div>
        <div class="linha">
            <div>
                <label for="data_retirada">Data de retirada *</label>
                <input type="date" id="data_retirada" name="data_retirada" value="<?= e($dados['data_retirada'] ?? '') ?>">
                <?= $erro('data_retirada') ?>
            </div>
            <div>
                <label for="data_prevista_devolucao">Devolução prevista *</label>
                <input type="date" id="data_prevista_devolucao" name="data_prevista_devolucao" value="<?= e($dados['data_prevista_devolucao'] ?? '') ?>">
                <?= $erro('data_prevista_devolucao') ?>
            </div>
        </div>
        <p><small>O valor total é calculado pelo servidor: nº de diárias × valor da diária da categoria.</small></p>
        <p class="acoes">
            <button class="btn" type="submit">Registrar locação</button>
            <a class="btn sec" href="<?= e(url('/locacoes')) ?>">Cancelar</a>
        </p>
    </form>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
