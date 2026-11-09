<?php $titulo = 'Login'; require __DIR__ . '/partials/header.php'; ?>
<div class="card" style="max-width:420px;margin:3rem auto">
    <h2>Acesso ao sistema</h2>

    <?php if (!empty($erro)): ?>
        <div class="msg erro"><?= e($erro) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/login')) ?>" novalidate>
        <?= csrfCampo() ?>
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="<?= e($email ?? '') ?>" required autofocus>

        <label for="senha">Senha</label>
        <input type="password" id="senha" name="senha" required>

        <p><button class="btn" type="submit">Entrar</button></p>
    </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
