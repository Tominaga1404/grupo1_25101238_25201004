<?php
$titulo = 'Editar cliente';
require __DIR__ . '/../partials/header.php';
$erro = fn(string $campo) => isset($erros[$campo]) ? '<div class="campo-erro">' . e($erros[$campo]) . '</div>' : '';
?>
<div class="card">
    <h2>Editar cliente #<?= e($cliente['id_cliente']) ?></h2>
    <form method="post" action="<?= e(url('/clientes/atualizar')) ?>" novalidate>
        <?= csrfCampo() ?>
        <input type="hidden" name="id_cliente" value="<?= e($cliente['id_cliente']) ?>">
        <div class="linha">
            <div>
                <label for="nome">Nome *</label>
                <input type="text" id="nome" name="nome" maxlength="100" value="<?= e($cliente['nome']) ?>" required>
                <?= $erro('nome') ?>
            </div>
            <div>
                <label for="email">E-mail *</label>
                <input type="email" id="email" name="email" value="<?= e($cliente['email']) ?>" required>
                <?= $erro('email') ?>
            </div>
        </div>
        <div class="linha">
            <div>
                <label for="cpf">CPF *</label>
                <input type="text" id="cpf" name="cpf" maxlength="14" value="<?= e($cliente['cpf']) ?>" required>
                <?= $erro('cpf') ?>
            </div>
            <div>
                <label for="cnh">CNH *</label>
                <input type="text" id="cnh" name="cnh" maxlength="11" value="<?= e($cliente['cnh']) ?>" required>
                <?= $erro('cnh') ?>
            </div>
            <div>
                <label for="telefone">Telefone *</label>
                <input type="text" id="telefone" name="telefone" maxlength="20" value="<?= e($cliente['telefone']) ?>">
                <?= $erro('telefone') ?>
            </div>
        </div>
        <p class="acoes" style="margin-top:1rem">
            <button class="btn" type="submit">Salvar alterações</button>
            <a class="btn sec" href="<?= e(url('/clientes')) ?>">Cancelar</a>
        </p>
    </form>
</div>
<?php require __DIR__ . '/../partials/footer.php'; ?>
