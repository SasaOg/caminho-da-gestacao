<?php
// Programas de apoio à pessoa gestante: referência rápida para quem faz a busca ativa e o acolhimento
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/beneficios.php';
exigir_perfil(['agente', 'enfermagem']);

$titulo = 'Programas de apoio';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<div class="cabecalho-pagina">
  <div>
    <h1>Programas de apoio à pessoa gestante</h1>
    <p class="subtitulo">Referência para orientar no acolhimento e na busca ativa. A ficha de cada pessoa mostra quais destes itens se aplicam a ela e por quê.</p>
  </div>
  <span class="rotulo">Regras conferidas em dezembro de 2026</span>
</div>

<nav class="indice-programas" aria-label="Temas">
  <?php foreach (PROGRAMAS as $chave => [$tema]): ?><a href="#tema-<?= $chave ?>"><?= e($tema) ?></a><?php endforeach; ?>
</nav>

<?php foreach (PROGRAMAS as $chave => [$tema, $itens]): ?>
  <section class="painel" id="tema-<?= $chave ?>">
    <div class="painel-titulo"><h2><?= e($tema) ?></h2></div>
    <div class="programas">
      <?php foreach ($itens as $ancora => [$nome, $quem, $oque, $como, $base_legal]): ?>
        <article class="programa" id="<?= $ancora ?>">
          <h3><?= e($nome) ?></h3>
          <dl>
            <dt>Para quem</dt><dd><?= e($quem) ?></dd>
            <dt>O que garante</dt><dd><?= e($oque) ?></dd>
            <dt>Como orientar</dt><dd><?= e($como) ?></dd>
          </dl>
          <p class="base-legal"><?= e($base_legal) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
<?php endforeach; ?>

<p class="aviso">Valores e regras podem mudar. Antes de orientar sobre um caso específico, confirme no CRAS, no INSS (135) ou na Secretaria Municipal de Saúde.</p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
