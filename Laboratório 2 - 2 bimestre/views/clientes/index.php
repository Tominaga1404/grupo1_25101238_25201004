<?php
$titulo = 'Clientes';
require __DIR__ . '/../partials/header.php';
$erro = fn(string $campo) => isset($erros[$campo]) ? '<div class="campo-erro">' . e($erros[$campo]) . '</div>' : '';
$fmtCpf = fn($cpf) => preg_match('/^\d{11}$/', (string) $cpf)
    ? substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9) : (string) $cpf;
?>
<div class="card">
    <h2>Novo cliente</h2>
    <form method="post" action="<?= e(url('/clientes/salvar')) ?>" novalidate>
        <?= csrfCampo() ?>
        <div class="linha">
            <div>
                <label for="nome">Nome *</label>
                <input type="text" id="nome" name="nome" maxlength="100" value="<?= e($dados['nome'] ?? '') ?>" required>
                <?= $erro('nome') ?>
            </div>
            <div>
                <label for="email">E-mail *</label>
                <input type="email" id="email" name="email" value="<?= e($dados['email'] ?? '') ?>" required>
                <?= $erro('email') ?>
            </div>
        </div>
        <div class="linha">
            <div>
                <label for="cpf">CPF *</label>
                <input type="text" id="cpf" name="cpf" maxlength="14" placeholder="000.000.000-00" value="<?= e($dados['cpf'] ?? '') ?>" required>
                <?= $erro('cpf') ?>
            </div>
            <div>
                <label for="cnh">CNH *</label>
                <input type="text" id="cnh" name="cnh" maxlength="11" value="<?= e($dados['cnh'] ?? '') ?>" required>
                <?= $erro('cnh') ?>
            </div>
            <div>
                <label for="telefone">Telefone *</label>
                <input type="text" id="telefone" name="telefone" maxlength="20" value="<?= e($dados['telefone'] ?? '') ?>">
                <?= $erro('telefone') ?>
            </div>
        </div>
        <p style="margin-top:1rem"><button class="btn" type="submit">Cadastrar cliente</button></p>
    </form>
</div>

<div class="card">
    <div class="topo">
        <h2>Clientes cadastrados</h2>
        <form method="get" action="<?= e(url('/clientes')) ?>" class="acoes">
            <input type="text" name="busca" placeholder="Buscar por nome ou CPF..." value="<?= e($busca) ?>">
            <button class="btn" type="submit">Buscar</button>
        </form>
    </div>
    <table>
        <thead><tr><th>ID</th><th>Nome</th><th>CPF</th><th>CNH</th><th>Telefone</th><th>E-mail</th><th></th></tr></thead>
        <tbody>
        <?php if (!$clientes): ?>
            <tr><td colspan="7" class="vazio">Nenhum cliente encontrado.</td></tr>
        <?php endif; ?>
        <?php foreach ($clientes as $c): ?>
            <tr>
                <td><?= e($c['id_cliente']) ?></td>
                <td><?= e($c['nome']) ?></td>
                <td><?= e($fmtCpf($c['cpf'])) ?></td>
                <td><?= e($c['cnh']) ?></td>
                <td><?= e($c['telefone']) ?></td>
                <td><?= e($c['email']) ?></td>
                <td><a class="btn pequeno sec" href="<?= e(url('/clientes/editar?id=' . $c['id_cliente'])) ?>">Editar</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
