<?php
// Visão da pessoa gestante (versão inicial — a linha do tempo completa vem na Etapa 3)
require __DIR__ . '/../includes/auth.php';
$u = exigir_perfil(['gestante']);

$st = $pdo->prepare(
    'SELECT g.*, un.nome AS unidade_nome, un.municipio, un.uf
     FROM gestantes g JOIN unidades un ON un.id = g.unidade_id
     WHERE g.usuario_id = ?'
);
$st->execute([$u['id']]);
$g = $st->fetch();
if (!$g) { exit('Cadastro de gestação não encontrado.'); }

$semanas = semanas_gestacao($g['dum']);

$st = $pdo->prepare("SELECT COUNT(*) FROM consultas WHERE gestante_id = ? AND status = 'realizada'");
$st->execute([$g['id']]);
$feitas = (int) $st->fetchColumn();

$st = $pdo->prepare(
    "SELECT * FROM consultas WHERE gestante_id = ? AND status IN ('agendada','confirmada')
     AND data_hora >= NOW() ORDER BY data_hora LIMIT 1"
);
$st->execute([$g['id']]);
$proxima = $st->fetch();

$titulo = 'Minha gestação';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<h1>Olá, <?= e(nome_exibicao($u)) ?>!</h1>
<p class="subtitulo">Sua unidade: <?= e($g['unidade_nome']) ?> — <?= e($g['municipio']) ?>/<?= e($g['uf']) ?></p>

<div class="grade">
  <div class="cartao"><div class="numero"><?= $semanas ?></div><div class="rotulo">semanas de gestação</div></div>
  <div class="cartao"><div class="numero"><?= $feitas ?> de 7</div><div class="rotulo">consultas mínimas feitas</div></div>
</div>

<div class="cartao">
  <h2 style="margin-top:0">Próxima consulta</h2>
  <?php if ($proxima): ?>
    <p><strong><?= data_br($proxima['data_hora'], true) ?></strong> — <?= e($g['unidade_nome']) ?></p>
    <span class="etiqueta <?= $proxima['status'] === 'confirmada' ? 'ok' : 'atencao' ?>">
      <?= $proxima['status'] === 'confirmada' ? 'Confirmada' : 'Aguardando sua confirmação' ?>
    </span>
  <?php else: ?>
    <p class="aviso">Você não tem consulta marcada. A sua equipe de saúde vai entrar em contato, ou você pode procurar a sua unidade.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
