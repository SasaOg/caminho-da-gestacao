<?php
// Demonstração pública do WhatsApp (sem login, só dados fictícios): escolha uma pessoa gestante
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/consultas.php';

$lista = $pdo->query(
    "SELECT g.id, us.nome, us.nome_social, g.dum, g.data_nascimento, g.telefone, un.nome AS unidade, un.municipio, un.uf, un.tipo
     FROM gestantes g JOIN usuarios us ON us.id = g.usuario_id JOIN unidades un ON un.id = g.unidade_id
     ORDER BY FIELD(us.nome, 'Joana Pereira') DESC, us.nome"
)->fetchAll();

$titulo = 'Demonstração do WhatsApp';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<h1>📱 WhatsApp do Caminho da Gestação</h1>
<p class="subtitulo">Simulação com dados fictícios. Escolha uma pessoa gestante, receba o lembrete e responda como ela responderia.
  Tudo o que você fizer aqui muda os dados do protótipo, como aconteceria de verdade.</p>

<div class="lista-busca">
<?php foreach ($lista as $g):
    $proxima = proxima_consulta($pdo, (int) $g['id']);
    $falta = $proxima ? null : falta_sem_remarcar($pdo, (int) $g['id']);
    $nome = $g['nome_social'] ?: $g['nome'];
?>
  <a class="cartao caso <?= $proxima ? 'ok' : ($falta ? 'prioridade' : 'atencao') ?>" href="whatsapp.php?g=<?= (int) $g['id'] ?>">
    <div class="caso-topo">
      <strong><?= e($nome) ?></strong>
      <span class="rotulo"><?= semanas_gestacao($g['dum']) ?> semanas</span>
    </div>
    <div class="rotulo"><?= e($g['unidade']) ?> · <?= e($g['municipio']) ?>/<?= e($g['uf']) ?></div>
    <div class="motivos">
      <?php if ($proxima): ?>
        <span class="chip">Consulta <?= data_br($proxima['data_hora'], true) ?> · <?= $proxima['status'] === 'confirmada' ? 'confirmada' : 'sem confirmação' ?></span>
      <?php elseif ($falta): ?>
        <span class="chip">Faltou em <?= data_br($falta['data_hora']) ?> · sem consulta marcada</span>
      <?php else: ?>
        <span class="chip">Sem consulta marcada</span>
      <?php endif; ?>
      <?php if (!$g['telefone']): ?><span class="chip">Sem celular: acompanhada pelo AIS</span><?php endif; ?>
    </div>
  </a>
<?php endforeach; ?>
</div>

<p class="aviso" style="margin-top:16px">
  No protótipo, as mensagens aparecem num simulador que usa só recursos da API oficial do WhatsApp
  (texto, botões de resposta e telas de agendamento dentro do app). Em produção, o mesmo bot seria ligado ao número oficial da unidade de saúde.
</p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
