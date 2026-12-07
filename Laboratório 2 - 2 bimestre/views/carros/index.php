<?php $titulo = 'Carros'; require __DIR__ . '/../partials/header.php'; ?>
<div class="card">
    <div class="topo">
        <h2>Frota de carros</h2>
        <div class="acoes">
            <a class="btn" href="<?= e(url('/carros/novo')) ?>">+ Novo carro</a>
            <a class="btn sec" href="<?= e(url('/carros/lixeira')) ?>">Lixeira</a>
        </div>
    </div>

    <form method="get" action="<?= e(url('/carros')) ?>" class="acoes" style="margin:1rem 0">
        <input type="text" name="busca" placeholder="Buscar por modelo ou placa..." value="<?= e($busca) ?>">
        <button class="btn" type="submit">Buscar</button>
        <?php if ($busca !== ''): ?><a href="<?= e(url('/carros')) ?>">Limpar</a><?php endif; ?>
    </form>

    <table>
        <thead>
            <tr><th>ID</th><th>Modelo</th><th>Placa</th><th>Ano</th><th>Categoria</th><th>Diária</th><th>Situação</th><th>Ações</th></tr>
        </thead>
        <tbody>
        <?php if (!$carros): ?>
            <tr><td colspan="8" class="vazio">Nenhum carro encontrado.</td></tr>
        <?php endif; ?>
        <?php foreach ($carros as $c): ?>
            <tr>
                <td><?= e($c['id_veiculo']) ?></td>
                <td><?= e($c['modelo']) ?></td>
                <td><?= e($c['placa']) ?></td>
                <td><?= e($c['ano']) ?></td>
                <td><?= e($c['nome_categoria'] ?? '—') ?></td>
                <td><?= $c['valor_diaria'] !== null ? 'R$ ' . e(number_format((float) $c['valor_diaria'], 2, ',', '.')) : '—' ?></td>
                <td><?= e($c['situacao']) ?></td>
                <td class="acoes">
                    <a class="btn pequeno sec" href="<?= e(url('/carros/editar?id=' . $c['id_veiculo'])) ?>">Editar</a>
                    <form class="inline" method="post" action="<?= e(url('/carros/excluir')) ?>"
                          onsubmit="return confirm('Mover este carro para a lixeira?');">
                        <?= csrfCampo() ?>
                        <input type="hidden" name="id_veiculo" value="<?= e($c['id_veiculo']) ?>">
                        <button class="btn pequeno perigo" type="submit">Excluir</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
