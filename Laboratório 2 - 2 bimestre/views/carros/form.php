<?php
$titulo = $edicao ? 'Editar carro' : 'Novo carro';
require __DIR__ . '/../partials/header.php';
$erro = fn(string $campo) => isset($erros[$campo]) ? '<div class="campo-erro">' . e($erros[$campo]) . '</div>' : '';
?>
<div class="card">
    <h2><?= e($titulo) ?></h2>

    <form method="post" action="<?= e(url($edicao ? '/carros/atualizar' : '/carros/salvar')) ?>" novalidate>
        <?= csrfCampo() ?>
        <?php if ($edicao): ?>
            <input type="hidden" name="id_veiculo" value="<?= e($carro['id_veiculo']) ?>">
        <?php endif; ?>

        <div class="linha">
            <div>
                <label for="modelo">Modelo *</label>
                <input type="text" id="modelo" name="modelo" maxlength="100" required value="<?= e($carro['modelo'] ?? '') ?>">
                <?= $erro('modelo') ?>
            </div>
            <div>
                <label for="placa">Placa * <small>(ABC1234 ou ABC1D23)</small></label>
                <input type="text" id="placa" name="placa" maxlength="8" required value="<?= e($carro['placa'] ?? '') ?>">
                <?= $erro('placa') ?>
            </div>
        </div>

        <div class="linha">
            <div>
                <label for="ano">Ano *</label>
                <input type="number" id="ano" name="ano" required value="<?= e($carro['ano'] ?? '') ?>">
                <?= $erro('ano') ?>
            </div>
            <div>
                <label for="situacao">Situação *</label>
                <select id="situacao" name="situacao">
                    <?php foreach ($situacaoList as $s): ?>
                        <option value="<?= e($s) ?>" <?= ($carro['situacao'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= $erro('situacao') ?>
            </div>
            <div>
                <label for="id_categoria">Categoria *</label>
                <select id="id_categoria" name="id_categoria">
                    <option value="">Selecione...</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= e($cat['id_categoria']) ?>"
                            <?= (string) ($carro['id_categoria'] ?? '') === (string) $cat['id_categoria'] ? 'selected' : '' ?>>
                            <?= e($cat['nome_categoria']) ?> (R$ <?= e(number_format((float) $cat['valor_diaria'], 2, ',', '.')) ?>/dia)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $erro('id_categoria') ?>
            </div>
        </div>

        <p class="acoes" style="margin-top:1.2rem">
            <button class="btn" type="submit"><?= $edicao ? 'Salvar alterações' : 'Cadastrar' ?></button>
            <a class="btn sec" href="<?= e(url('/carros')) ?>">Cancelar</a>
        </p>
    </form>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
