<?php
// Cabeçalho comum. Antes de incluir, defina $titulo e, opcionalmente, $base ('../' nas subpastas).
$base = $base ?? '';
$u_topo = usuario_logado();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo ?? 'Caminho da Gestação') ?> · Caminho da Gestação</title>
  <link rel="stylesheet" href="<?= $base ?>assets/style.css">
</head>
<body>
<header class="topo">
  <a class="marca" href="<?= $base ?>index.php">🌱 Caminho da Gestação</a>
  <?php if ($u_topo): ?>
    <nav>
      <span class="ola">Olá, <?= e(nome_exibicao($u_topo)) ?></span>
      <a class="botao-sair" href="<?= $base ?>logout.php">Sair</a>
    </nav>
  <?php endif; ?>
</header>
<main class="conteudo">
