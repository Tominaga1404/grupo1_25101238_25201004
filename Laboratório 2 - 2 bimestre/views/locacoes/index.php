<?php
$titulo = 'Locações';
require __DIR__ . '/../partials/header.php';
$data = fn($d) => $d ? date('d/m/Y', strtotime($d)) : '—';
?>
<div class="card">
    <div class="topo">
        <h2>Locações</h2>
        <a class="btn" href="<?= e(url('/locacoes/nova')) ?>">+ Nova locação</a>
    </div>
    <table>
        <thead>
            <tr><th>#</th><th>Cliente</th><th>Veículo</th><th>Retirada</th><th>Prev. devolução</th><th>Devolvido em</th><th>Valor</th><th>Devolução</th></tr>
        </thead>
        <tbody>
        <?php if (!$locacoes): ?>
            <tr><td colspan="8" class="vazio">Nenhuma locação registrada.</td></tr>
        <?php endif; ?>
        <?php foreach ($locacoes as $l): ?>
            <tr>
                <td><?= e($l['id_locacao']) ?></td>
                <td><?= e($l['cliente']) ?></td>
                <td><?= e($l['modelo'] . ' – ' . $l['placa']) ?></td>
                <td><?= e($data($l['data_retirada'])) ?><br><small><?= e($l['filial_retirada']) ?></small></td>
                <td><?= e($data($l['data_prevista_devolucao'])) ?></td>
                <td><?= e($data($l['data_real_devolucao'])) ?><?php if ($l['filial_devolucao']): ?><br><small><?= e($l['filial_devolucao']) ?></small><?php endif; ?></td>
                <td>R$ <?= e(number_format((float) $l['valor_total'], 2, ',', '.')) ?></td>
                <td>
                    <?php if ($l['data_real_devolucao'] === null): ?>
                    <form method="post" action="<?= e(url('/locacoes/devolver')) ?>" class="acoes">
                        <?= csrfCampo() ?>
                        <input type="hidden" name="id_locacao" value="<?= e($l['id_locacao']) ?>">
                        <input type="date" name="data_real_devolucao" value="<?= e(date('Y-m-d')) ?>" style="width:150px">
                        <select name="id_filial_devolucao" style="width:130px">
                            <?php foreach ($filiais as $f): ?>
                                <option value="<?= e($f['id_filial']) ?>"><?= e($f['nome_filial']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn pequeno" type="submit">Devolver</button>
                    </form>
                    <?php else: ?>Concluída<?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
