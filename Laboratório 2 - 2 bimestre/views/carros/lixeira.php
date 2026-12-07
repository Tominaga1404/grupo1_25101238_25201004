<?php $titulo = 'Lixeira de carros'; require __DIR__ . '/../partials/header.php'; ?>
<div class="card">
    <div class="topo">
        <h2>Lixeira (soft delete)</h2>
        <a class="btn sec" href="<?= e(url('/carros')) ?>">← Voltar</a>
    </div>
    <p>Estes carros foram "excluídos" (<code>deleted_at</code> preenchido), mas continuam no banco e podem ser restaurados.</p>

    <table>
        <thead><tr><th>ID</th><th>Modelo</th><th>Placa</th><th>Ano</th><th>Excluído em</th><th>Ações</th></tr></thead>
        <tbody>
        <?php if (!$carros): ?>
            <tr><td colspan="6" class="vazio">A lixeira está vazia.</td></tr>
        <?php endif; ?>
        <?php foreach ($carros as $c): ?>
            <tr>
                <td><?= e($c['id_veiculo']) ?></td>
                <td><?= e($c['modelo']) ?></td>
                <td><?= e($c['placa']) ?></td>
                <td><?= e($c['ano']) ?></td>
                <td><?= e(date('d/m/Y H:i', strtotime($c['deleted_at']))) ?></td>
                <td class="acoes">
                    <form class="inline" method="post" action="<?= e(url('/carros/restaurar')) ?>">
                        <?= csrfCampo() ?>
                        <input type="hidden" name="id_veiculo" value="<?= e($c['id_veiculo']) ?>">
                        <button class="btn pequeno" type="submit">Restaurar</button>
                    </form>
                    <?php if (ehAdmin()): ?>
                    <form class="inline" method="post" action="<?= e(url('/carros/excluir-definitivo')) ?>"
                          onsubmit="return confirm('Teste da Etapa 5: tentar DELETE físico? (deve ser negado pelo MySQL)');">
                        <?= csrfCampo() ?>
                        <input type="hidden" name="id_veiculo" value="<?= e($c['id_veiculo']) ?>">
                        <button class="btn pequeno perigo" type="submit">Excluir definitivamente</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
