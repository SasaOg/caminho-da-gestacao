<?php
// Página inicial
require __DIR__ . '/includes/auth.php';
$u = usuario_logado();
$titulo = 'Início';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="hero-texto">
    <h1>Caminho da Gestação</h1>
    <p class="hero-lead">Acompanhamento do pré-natal para pessoas que gestam: lembra cada consulta, facilita o reagendamento e aproxima a equipe de saúde de quem mais precisa.</p>
    <a class="hero-caderneta" href="demo/app.php">
      <svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M10.5 18.5h3"/><path d="M12 13.5c0-2.2 1.2-3.6 3-3.8-.1 1.9-1.3 3.4-3 3.8zm0 0c0-1.8-1-3-2.5-3.1.1 1.6 1.1 2.8 2.5 3.1z"/></svg>
      <span>Pensado como um módulo do Meu SUS Digital, ao lado da Caderneta da Gestante.<br><span class="hero-caderneta-link">Ver como fica no celular</span></span>
    </a>
    <div class="acoes">
      <?php if ($u): ?>
        <a class="botao" href="<?= e(pagina_inicial($u['perfil'])) ?>">Continuar</a>
      <?php else: ?>
        <a class="botao" href="login.php">Entrar</a>
      <?php endif; ?>
      <a class="botao secundario" href="demo/">Ver a demonstração do WhatsApp</a>
    </div>
  </div>
  <div class="hero-arte"><?= ilustracao_caminho() ?></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
