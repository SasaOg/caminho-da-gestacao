<?php
require_once __DIR__ . '/marca.php';
// Cabeçalho comum. Antes de incluir, defina $titulo e, opcionalmente, $base ('../' nas subpastas).
$base = $base ?? '';
$u_topo = usuario_logado();
$perfil_topo = $u_topo['perfil'] ?? '';
$papeis_topo = ['gestante' => 'Pessoa gestante', 'agente' => 'Agente de saúde', 'enfermagem' => 'Enfermagem', 'gestao' => 'Gestão'];

// Menu de cada perfil: [caminho, rótulo]
$menus_topo = [
    'agente'     => [['equipe/index.php', 'Painel da equipe'], ['equipe/rota.php', 'Rota do dia'], ['equipe/programas.php', 'Programas de apoio']],
    'enfermagem' => [['equipe/index.php', 'Painel da equipe'], ['equipe/rota.php', 'Rota do dia'], ['equipe/programas.php', 'Programas de apoio']],
    'gestao'     => [['gestao/index.php', 'Indicadores'], ['gestao/lembretes.php', 'Lembretes automáticos']],
    'gestante'   => [['gestante/index.php', 'Minha gestação'], ['gestante/consulta.php', 'Reagendar'], ['gestante/avisos.php', 'Lembretes']],
];
$script_topo = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$menu_ativo = function (string $caminho) use ($script_topo): bool {
    if (substr($script_topo, -strlen($caminho)) === $caminho) return true;
    // a ficha da gestante faz parte do painel da equipe
    return $caminho === 'equipe/index.php' && substr($script_topo, -18) === 'equipe/gestante.php';
};
$classe_corpo = $perfil_topo === 'gestante' ? 'perfil-gestante' : ($perfil_topo ? 'perfil-equipe' : 'publico');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#3b2560">
  <title><?= e($titulo ?? 'Caminho da Gestação') ?> · Caminho da Gestação</title>
  <link rel="icon" href="data:image/svg+xml,<?= rawurlencode(logo_svg(40)) ?>">
  <link rel="preload" href="<?= $base ?>assets/fonts/lexend-400.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= $base ?>assets/style.css?v=15">
  <script>
    // Remove a versão antiga do modo offline (sw.js sem versão), que guardava o visual antigo
    if ('serviceWorker' in navigator) navigator.serviceWorker.getRegistrations().then(function (rs) {
      rs.forEach(function (r) { var s = (r.active || r.waiting || r.installing || {}).scriptURL || ''; if (/sw\.js$/.test(s)) r.unregister().then(function () { if (window.caches) caches.delete('caminho-rota-v2').then(function () { location.reload(); }); }); });
    });
  </script>
</head>
<body class="<?= $classe_corpo ?>">
<header class="topo">
  <div class="topo-faixa">
    <a class="marca" href="<?= $base ?>index.php">
      <?= logo_svg(38) ?>
      <span class="marca-nome">Caminho da Gestação<small>Acompanhamento do pré-natal</small></span>
    </a>
    <?php if ($u_topo): ?>
      <div class="topo-usuario">
        <span class="quem"><strong><?= e($perfil_topo === 'gestante' ? nome_exibicao($u_topo) : $u_topo['nome']) ?></strong><span class="papel"><?= e($papeis_topo[$perfil_topo] ?? '') ?></span></span>
        <a class="botao-sair" href="<?= $base ?>logout.php">Sair</a>
      </div>
    <?php endif; ?>
  </div>
  <?php if (!empty($menus_topo[$perfil_topo])): ?>
    <nav class="menu" aria-label="Menu principal"><div class="menu-inner">
      <?php foreach ($menus_topo[$perfil_topo] as [$caminho, $rotulo]): ?>
        <a href="<?= $base . $caminho ?>" class="<?= $menu_ativo($caminho) ? 'ativo' : '' ?>"><?= e($rotulo) ?></a>
      <?php endforeach; ?>
    </div></nav>
  <?php endif; ?>
</header>
<main class="conteudo">
