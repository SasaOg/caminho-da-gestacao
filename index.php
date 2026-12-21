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
    <p class="hero-caderneta">Pensado para se integrar à Caderneta da Gestante, no Meu SUS Digital.</p>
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
