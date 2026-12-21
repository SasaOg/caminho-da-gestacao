<?php
// Página inicial: o problema, a proposta e como testar em poucos minutos
require __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/sinasc.php';
$u = usuario_logado();
$titulo = 'Início';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="hero-texto">
    <h1>Caminho da Gestação</h1>
    <p class="hero-lead">O SUS já agenda as consultas. O Caminho da Gestação descobre por que a pessoa falta ao pré-natal e ajuda a equipe a trazê-la de volta.</p>
    <p class="hero-dado"><strong>1 em cada 5 bebês</strong> no Brasil nasce sem as 7 consultas de pré-natal recomendadas. Em Roraima, são <strong>mais de 4 em cada 10</strong>.
      <span class="rotulo">Fonte: SINASC 2025, Ministério da Saúde.</span></p>
    <div class="acoes">
      <?php if ($u): ?>
        <a class="botao" href="<?= e(pagina_inicial($u['perfil'])) ?>">Continuar</a>
      <?php else: ?>
        <a class="botao" href="login.php">Entrar</a>
      <?php endif; ?>
      <a class="botao secundario" href="demo/app.php">Ver a versão app</a>
      <a class="botao secundario" href="demo/">Demonstração do WhatsApp</a>
    </div>
  </div>
  <div class="hero-arte"><?= ilustracao_caminho() ?></div>
</section>

<section class="home-bloco">
  <h2>Por que o pré-natal importa</h2>
  <div class="dados-home">
    <div class="dado-home">
      <strong>3 em cada 4</strong>
      <p>mortes de bebês no primeiro mês de vida no Brasil poderiam ter sido evitadas (2020 a 2023). A maior parte tem causas que uma boa atenção durante a gestação ajuda a evitar.</p>
      <span class="rotulo">Fonte: Faria e Limongi, Epidemiologia e Serviços de Saúde, 2026 (dados do SIM e do SINASC).</span>
    </div>
    <div class="dado-home">
      <strong>9 em cada 10</strong>
      <p>mortes maternas são evitáveis. Em 2024, foram 1.347 mortes ligadas à gestação, ao parto e ao pós-parto no Brasil.</p>
      <span class="rotulo">Fontes: Organização Pan-Americana da Saúde (OPAS); Sistema de Informações sobre Mortalidade (SIM), Ministério da Saúde.</span>
    </div>
    <div class="dado-home">
      <strong>132,4</strong>
      <p>mortes maternas por 100 mil nascidos vivos em Roraima em 2024, a maior do país e mais que o dobro da média nacional (56,4). Roraima também tem a menor proporção de pré-natal completo, e é por onde o piloto começa.</p>
      <span class="rotulo">Fonte: Sistema de Informações sobre Mortalidade (SIM), Ministério da Saúde.</span>
    </div>
  </div>
</section>

<section class="home-bloco">
  <h2>Como funciona</h2>
  <ol class="passos">
    <li><strong>Lembra e confirma.</strong> Lembretes automáticos 7 dias antes, 3 dias antes e no dia, por WhatsApp e e-mail. A pessoa confirma com um toque ou reagenda sozinha.</li>
    <li><strong>Entende a falta.</strong> Ao reagendar, a pessoa conta o motivo (horário, transporte, trabalho, filhos) e recebe na hora a orientação sobre o apoio que existe para o caso dela.</li>
    <li><strong>A equipe vai atrás.</strong> A unidade vê quem contatar primeiro, e a gestão vê as barreiras de cada unidade para agir na causa, não só no lembrete. Depois do parto, o cuidado continua no puerpério.</li>
  </ol>
  <p class="rotulo">Pensado como um módulo do Meu SUS Digital, ao lado da Caderneta da Gestante: a pessoa não precisa instalar mais um aplicativo.</p>
</section>

<section class="home-bloco home-duas">
  <div>
    <h2>Experimente o teste em poucos minutos</h2>
    <ol class="roteiro">
      <li>Abra a <a href="demo/app.php">versão app</a>, escolha uma pessoa e reagende uma consulta informando um motivo.</li>
      <li>Entre como <strong>enfermagem</strong> e veja a pessoa no painel de busca ativa, com o índice explicado.</li>
      <li>Na <a href="demo/">demonstração do WhatsApp</a>, receba um lembrete e responda pelos botões.</li>
      <li>Entre como <strong>gestão</strong> e veja o mapa do Brasil, as barreiras por unidade e as ações sugeridas.</li>
    </ol>
    <table class="contas">
      <caption>Contas de teste · senha <code>demo1234</code></caption>
      <tr><td>Pessoa gestante</td><td><code>joana@demo.com</code></td></tr>
      <tr><td>Enfermagem</td><td><code>enfermagem@demo.com</code></td></tr>
      <tr><td>Agente de saúde</td><td><code>agente@demo.com</code></td></tr>
      <tr><td>Gestão</td><td><code>gestao@demo.com</code></td></tr>
    </table>
    <p class="rotulo">Os dados são de demonstração e voltam ao estado inicial todo dia. <a href="https://github.com/SasaOg/caminho-da-gestacao" target="_blank" rel="noopener">Código no GitHub</a>.</p>
  </div>
  <div>
    <h2>O que é real e o que é conceito</h2>
    <h3 class="subtitulo-painel">Funciona de verdade</h3>
    <ul class="lista-check">
      <li>Lembretes automáticos por e-mail</li>
      <li>Confirmação, reagendamento com motivo e busca ativa</li>
      <li>Três perfis com regras de acesso (LGPD)</li>
      <li>Indicadores calculados a partir do banco de dados</li>
      <li>Puerpério: visita domiciliar e consulta até 42 dias depois do parto</li>
    </ul>
    <h3 class="subtitulo-painel">Simulado ou conceito</h3>
    <ul class="lista-conceito">
      <li>WhatsApp (simulador com os recursos da API oficial)</li>
      <li>Login gov.br e integração com o Meu SUS Digital e o e-SUS APS</li>
      <li>As 120 pessoas gestantes, com perfil calibrado pelo SINASC</li>
    </ul>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
