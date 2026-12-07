<?php /** @var string $titulo */ ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($titulo ?? '') . ' | ' . APP_NOME) ?></title>
    <style>
        *{box-sizing:border-box}
        body{font-family:system-ui,Segoe UI,Arial,sans-serif;margin:0;background:#f4f6f9;color:#1f2933}
        header{background:#1e3a5f;color:#fff;padding:.8rem 1.5rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem}
        header a{color:#fff;text-decoration:none;margin-right:1rem}
        header a:hover{text-decoration:underline}
        main{max-width:1100px;margin:1.5rem auto;padding:0 1rem}
        .card{background:#fff;border-radius:8px;padding:1.2rem 1.5rem;box-shadow:0 1px 3px rgba(0,0,0,.08);margin-bottom:1.2rem}
        table{width:100%;border-collapse:collapse}
        th,td{padding:.55rem .6rem;border-bottom:1px solid #e4e7eb;text-align:left;vertical-align:middle}
        th{background:#f0f3f7}
        .msg{padding:.7rem 1rem;border-radius:6px;margin-bottom:1rem}
        .msg.sucesso{background:#e3f6e8;color:#1b5e20;border:1px solid #a5d6a7}
        .msg.erro{background:#fdecea;color:#8a1c1c;border:1px solid #f5b5b0}
        label{display:block;font-weight:600;margin:.6rem 0 .2rem}
        input,select{padding:.45rem .5rem;border:1px solid #c5ccd3;border-radius:5px;width:100%;max-width:360px;font:inherit}
        .campo-erro{color:#b42318;font-size:.9rem;margin-top:.2rem}
        .btn{display:inline-block;background:#1e3a5f;color:#fff;border:0;border-radius:5px;padding:.45rem .9rem;cursor:pointer;text-decoration:none;font:inherit}
        .btn.sec{background:#6b7785}.btn.perigo{background:#b42318}.btn.pequeno{padding:.25rem .6rem;font-size:.9rem}
        .inline{display:inline}
        .linha{display:flex;gap:1rem;flex-wrap:wrap}.linha>div{flex:1;min-width:200px}
        .acoes{display:flex;gap:.4rem;flex-wrap:wrap;align-items:center}
        .topo{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem}
        .vazio{color:#6b7785;text-align:center;padding:1rem}
    </style>
</head>
<body>
<?php if (usuarioLogado()): ?>
<header>
    <nav>
        <strong style="margin-right:1.5rem"><?= e(APP_NOME) ?></strong>
        <a href="<?= e(url('/carros')) ?>">Carros</a>
        <a href="<?= e(url('/clientes')) ?>">Clientes</a>
        <a href="<?= e(url('/locacoes')) ?>">Locações</a>
        <?php if (ehAdmin()): ?><a href="<?= e(url('/usuarios')) ?>">Usuários</a><?php endif; ?>
    </nav>
    <div>
        <?= e($_SESSION['usuario_nome'] ?? '') ?> (<?= e($_SESSION['perfil'] ?? '') ?>) |
        <a href="<?= e(url('/logout')) ?>">Sair</a>
    </div>
</header>
<?php endif; ?>
<main>
<?php foreach (consumirFlash() as $f): ?>
    <div class="msg <?= e($f['tipo']) ?>"><?= e($f['mensagem']) ?></div>
<?php endforeach; ?>
<?php if (!empty($erros['geral'])): ?>
    <div class="msg erro"><?= e($erros['geral']) ?></div>
<?php endif; ?>
