<?php $titulo = 'Página não encontrada'; require __DIR__ . '/partials/header.php'; ?>
<div class="card">
    <h2>Página não encontrada</h2>
    <p>A rota <code><?= e($caminho) ?></code> não existe.</p>
    <a class="btn" href="<?= e(url('/carros')) ?>">Ir para o início</a>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
