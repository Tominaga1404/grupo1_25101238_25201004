<?php
$titulo = 'Usuários do sistema';
require __DIR__ . '/../partials/header.php';
$erro = fn(string $campo) => isset($erros[$campo]) ? '<div class="campo-erro">' . e($erros[$campo]) . '</div>' : '';
?>
<div class="card">
    <h2>Novo usuário do sistema</h2>
    <p><small>Usuário do <b>sistema</b> (linha na tabela <code>usuarios</code>) — não confundir com usuário do MySQL.</small></p>
    <form method="post" action="<?= e(url('/usuarios/salvar')) ?>" novalidate>
        <?= csrfCampo() ?>
        <div class="linha">
            <div>
                <label for="nome">Nome *</label>
                <input type="text" id="nome" name="nome" value="<?= e($dados['nome'] ?? '') ?>">
                <?= $erro('nome') ?>
            </div>
            <div>
                <label for="email">E-mail *</label>
                <input type="email" id="email" name="email" value="<?= e($dados['email'] ?? '') ?>">
                <?= $erro('email') ?>
            </div>
            <div>
                <label for="perfil">Perfil *</label>
                <select id="perfil" name="perfil">
                    <option value="atendente" <?= ($dados['perfil'] ?? '') === 'atendente' ? 'selected' : '' ?>>Atendente</option>
                    <option value="admin" <?= ($dados['perfil'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador</option>
                </select>
                <?= $erro('perfil') ?>
            </div>
        </div>
        <div class="linha">
            <div>
                <label for="senha">Senha * <small>(mín. 8 caracteres)</small></label>
                <input type="password" id="senha" name="senha">
                <?= $erro('senha') ?>
            </div>
            <div>
                <label for="senha_confirmacao">Confirmar senha *</label>
                <input type="password" id="senha_confirmacao" name="senha_confirmacao">
            </div>
        </div>
        <p style="margin-top:1rem"><button class="btn" type="submit">Cadastrar usuário</button></p>
    </form>
</div>
<div class="card">
    <h2>Usuários cadastrados</h2>
    <table>
        <thead><tr><th>ID</th><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Criado em</th></tr></thead>
        <tbody>
        <?php foreach ($usuarios as $u): ?>
            <tr>
                <td><?= e($u['id']) ?></td>
                <td><?= e($u['nome']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['perfil']) ?></td>
                <td><?= e(date('d/m/Y H:i', strtotime($u['criado_em']))) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
