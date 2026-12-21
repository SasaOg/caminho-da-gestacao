<?php
// Página inicial: só a porta de entrada (o problema e os dados ficam no pitch).
require __DIR__ . '/includes/auth.php';
$u = usuario_logado();
$titulo = 'Início';
require __DIR__ . '/includes/header.php';
?>
<section class="inicio">
  <h1>Caminho da Gestação</h1>
  <p>Acompanhamento do pré-natal que lembra, reagenda e leva a equipe de saúde até quem precisa.</p>
  <?php if ($u): ?>
    <a class="botao" href="<?= e(pagina_inicial($u['perfil'])) ?>">Continuar</a>
  <?php else: ?>
    <a class="botao" href="login.php">Entrar</a>
  <?php endif; ?>
  <p style="margin-top:18px"><a href="demo/">📱 Ver a demonstração do WhatsApp</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
