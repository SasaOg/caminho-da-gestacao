<?php
// Página inicial: porta de entrada (o problema e os dados ficam no pitch).
require __DIR__ . '/includes/auth.php';
$u = usuario_logado();
$titulo = 'Início';
require __DIR__ . '/includes/header.php';
?>
<section class="inicio">
  <h1>Caminho da Gestação</h1>
  <p>Acompanhamento do pré-natal que lembra, reagenda e leva a equipe de saúde até quem precisa.</p>
  <div class="acoes" style="justify-content:center">
    <?php if ($u): ?>
      <a class="botao" href="<?= e(pagina_inicial($u['perfil'])) ?>">Continuar</a>
    <?php else: ?>
      <a class="botao" href="login.php">Entrar</a>
    <?php endif; ?>
    <a class="botao secundario" href="demo/">Ver a demonstração do WhatsApp</a>
  </div>
  <div class="inicio-cartoes">
    <div class="cartao"><h3>Pessoa gestante</h3><p>Lembretes por WhatsApp e e-mail, confirmação com um toque e reagendamento sem fila, com o apoio certo para cada dificuldade.</p></div>
    <div class="cartao"><h3>Equipe de saúde</h3><p>Lista de busca ativa ordenada pelo índice de atenção, com os dados mínimos para cada função.</p></div>
    <div class="cartao"><h3>Gestão</h3><p>Indicadores agregados por região, estado e município, sem expor dados pessoais.</p></div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
