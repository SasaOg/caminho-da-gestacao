<?php
// Demonstração pública do WhatsApp (sem login, só contas de teste): escolha uma pessoa gestante
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/consultas.php';

$lista = $pdo->query(
    "SELECT g.id, us.nome, us.nome_social, g.dum, g.situacao, g.data_parto, g.data_nascimento, g.telefone, g.unidade_id,
            un.nome AS unidade, un.municipio, un.uf, un.tipo
     FROM gestantes g JOIN usuarios us ON us.id = g.usuario_id JOIN unidades un ON un.id = g.unidade_id
     ORDER BY un.id, us.nome"
)->fetchAll();

// Sugestões para a apresentação: um caso de cada tipo
$sugeridas = [1 => 1, 3 => 1, 4 => 1, 15 => 1, 6 => 1, 31 => 1, 18 => 1];   // casos que mostram fluxos diferentes na apresentação

function cartao_demo(PDO $pdo, array $g, ?string $destaque = null): string {
    $proxima = proxima_consulta($pdo, (int) $g['id']);
    $falta = $proxima ? null : falta_sem_remarcar($pdo, (int) $g['id']);
    $nome = $g['nome_social'] ?: $g['nome'];
    $cls = $proxima ? ($proxima['status'] === 'confirmada' ? 'ok' : 'atencao') : 'prioridade';
    ob_start(); ?>
  <a class="cartao caso <?= $cls ?>" href="whatsapp.php?g=<?= (int) $g['id'] ?>">
    <div class="caso-topo">
      <strong><?= e($nome) ?></strong>
      <span class="rotulo"><?php if ($g['situacao'] === 'puerperio' && $g['data_parto']): $d = (int) (new DateTime($g['data_parto']))->diff(new DateTime('today'))->days; ?>Puerpério · <?= $d ?> <?= $d === 1 ? 'dia' : 'dias' ?><?php elseif ($g['situacao'] === 'encerrada'): ?>Acompanhamento encerrado<?php else: ?><?= semanas_gestacao($g['dum']) ?> semanas<?php endif; ?></span>
    </div>
    <div class="rotulo"><?= e($g['unidade']) ?> · <?= e($g['municipio']) ?>/<?= e($g['uf']) ?></div>
    <div class="motivos">
      <?php if ($proxima): ?>
        <span class="chip"><?= ($proxima['tipo'] ?? 'prenatal') === 'puerperio' ? 'Consulta do puerpério' : 'Consulta' ?> <?= data_br($proxima['data_hora'], true) ?> · <?= $proxima['status'] === 'confirmada' ? 'confirmada' : 'sem confirmação' ?></span>
      <?php elseif ($falta): ?>
        <span class="chip">Faltou em <?= data_br($falta['data_hora']) ?> · sem consulta marcada</span>
      <?php else: ?>
        <span class="chip">Sem consulta marcada</span>
      <?php endif; ?>
      <?php if (!$g['telefone']): ?><span class="chip">Sem celular: acompanhada pelo AIS</span><?php endif; ?>
    </div>
  </a>
<?php return ob_get_clean();
}

$titulo = 'Demonstração do WhatsApp';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<h1>Demonstração do WhatsApp</h1>
<p class="subtitulo">Escolha uma pessoa gestante, receba o lembrete e responda como ela responderia.
  O que você fizer aqui atualiza o sistema, como aconteceria de verdade.</p>

<h2>Sugestões para começar</h2>
<div class="lista-busca">
  <?php foreach ($lista as $g): if (isset($sugeridas[$g['id']])): ?>
    <?= cartao_demo($pdo, $g) ?>
  <?php endif; endforeach; ?>
</div>

<h2>Todas as pessoas gestantes, por unidade</h2>
<?php $porUnidade = []; foreach ($lista as $g) { $porUnidade[$g['unidade_id']][] = $g; } ?>
<?php foreach ($porUnidade as $gs): ?>
  <details class="unidade-demo">
    <summary><?= e($gs[0]['unidade']) ?> · <?= e($gs[0]['municipio']) ?>/<?= e($gs[0]['uf']) ?> <span class="rotulo">(<?= count($gs) ?>)</span></summary>
    <div class="lista-busca">
      <?php foreach ($gs as $g): ?><?= cartao_demo($pdo, $g) ?><?php endforeach; ?>
    </div>
  </details>
<?php endforeach; ?>

<p class="info" style="margin-top:20px">
  As mensagens aparecem num simulador que usa apenas recursos da API oficial do WhatsApp
  (texto, botões de resposta e telas de agendamento dentro do aplicativo). Em produção, o mesmo assistente seria ligado ao número oficial da unidade de saúde.
</p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
