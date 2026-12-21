<?php
// Painel da equipe: indicadores + lista de busca ativa (ordenada pelo índice) + todas as pessoas gestantes
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/indice.php';
$u = exigir_perfil(['agente', 'enfermagem']);

$st = $pdo->prepare('SELECT * FROM unidades WHERE id = ?');
$st->execute([$u['unidade_id']]);
$unidade = $st->fetch();
$indigena = $unidade['tipo'] === 'DSEI';

$lista = gestantes_visiveis($pdo, $u);
foreach ($lista as &$g) { $g['indice'] = calcular_indice($pdo, $g); }
unset($g);

// Ordem: maior índice primeiro; empate → quem está há mais semanas
usort($lista, fn($a, $b) => [$b['indice']['pontos'], $a['dum']] <=> [$a['indice']['pontos'], $b['dum']]);
$busca = array_values(array_filter($lista, fn($g) => $g['indice']['busca_ativa']));

// Indicadores (no escopo de quem está vendo)
$total = count($lista);
$ids = array_column($lista, 'id');
$captacao = count(array_filter($lista, fn($g) =>
    $g['data_primeira_consulta'] && (new DateTime($g['dum']))->diff(new DateTime($g['data_primeira_consulta']))->days <= 84));
$no_caminho = count(array_filter($lista, fn($g) => !$g['indice']['sem_consulta'] || $g['feitas'] >= 7));
$motivos = [];
$faltas = 0;
if ($ids) {
    $in = implode(',', array_map('intval', $ids));
    $faltas = (int) $pdo->query("SELECT COUNT(*) FROM consultas WHERE status = 'falta' AND gestante_id IN ($in)")->fetchColumn();
    $motivos = $pdo->query(
        "SELECT m, COUNT(*) n FROM (
           SELECT motivo_reagendamento m FROM consultas WHERE motivo_reagendamento IS NOT NULL AND gestante_id IN ($in)
           UNION ALL
           SELECT motivo_relatado FROM contatos_busca_ativa WHERE motivo_relatado IS NOT NULL AND gestante_id IN ($in)
         ) x GROUP BY m ORDER BY n DESC"
    )->fetchAll(PDO::FETCH_KEY_PAIR);
}
$pct = fn($n) => $total ? round(100 * $n / $total) : 0;

registrar_acesso($pdo, (int) $u['id'], null, 'viu painel da equipe');

$papel = $u['perfil'] === 'agente'
    ? ($indigena ? 'Agente Indígena de Saúde (AIS)' : 'Agente comunitário(a) de saúde') . ' · microárea ' . $u['microarea']
    : 'Enfermagem · toda a unidade';

$titulo = 'Painel da equipe';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<h1>Painel da equipe</h1>
<p class="subtitulo">
  <span class="etiqueta neutra"><?= $indigena ? 'DSEI · Saúde indígena' : 'UBS' ?></span>
  <?= e($unidade['nome']) ?> — <?= e($unidade['municipio']) ?>/<?= e($unidade['uf']) ?> · <?= e($papel) ?>
</p>

<div class="grade">
  <div class="cartao"><div class="numero"><?= $total ?></div><div class="rotulo">pessoas gestantes acompanhadas</div></div>
  <div class="cartao"><div class="numero"><?= $pct($no_caminho) ?>%</div><div class="rotulo">no caminho para a 7ª consulta (com consulta marcada)</div></div>
  <div class="cartao"><div class="numero"><?= $pct($captacao) ?>%</div><div class="rotulo">começaram o pré-natal até 12 semanas</div></div>
  <div class="cartao"><div class="numero"><?= $faltas ?></div><div class="rotulo">faltas registradas</div></div>
</div>

<?php if ($motivos): ?>
<p class="rotulo">Motivos informados para faltas e reagendamentos:
  <?php foreach ($motivos as $m => $n): ?>
    <span class="etiqueta neutra"><?= e(TEXTO_MOTIVO_CURTO[$m] ?? $m) ?>: <?= (int) $n ?></span>
  <?php endforeach; ?>
</p>
<?php endif; ?>

<h2>Busca ativa — quem precisa de contato primeiro</h2>
<p class="rotulo">Pessoas sem consulta marcada ou que não confirmaram a próxima. O índice serve só para decidir quem procurar primeiro.</p>
<?php if (!$busca): ?>
  <p class="sucesso">Ninguém precisa de contato agora. 🎉</p>
<?php endif; ?>
<div class="lista-busca">
<?php foreach ($busca as $g): $i = $g['indice']; ?>
  <a class="cartao caso <?= $i['faixa'] ?>" href="gestante.php?id=<?= (int) $g['id'] ?>">
    <div class="caso-topo">
      <strong><?= e(nome_gestante($g)) ?></strong>
      <span class="etiqueta <?= $i['faixa'] ?>"><?= rotulo_faixa($i['faixa']) ?> · <?= $i['pontos'] ?></span>
    </div>
    <div class="rotulo"><?= idade($g['data_nascimento']) ?> anos · <?= semanas_gestacao($g['dum']) ?> semanas · <?= e($g['bairro']) ?> (<?= e($g['microarea']) ?>)</div>
    <div class="motivos">
      <?= $i['sem_consulta'] ? '<span class="chip">Sem consulta marcada</span>' : '' ?>
      <?php foreach ($i['motivos'] as $m): ?><span class="chip"><?= e($m) ?></span><?php endforeach; ?>
    </div>
  </a>
<?php endforeach; ?>
</div>

<h2>Todas as pessoas gestantes</h2>
<div class="tabela-rolagem">
<table>
  <thead><tr><th>Nome</th><th>Idade</th><th>Semanas</th><th>Consultas feitas</th><th>Próxima consulta</th><th>Índice</th></tr></thead>
  <tbody>
  <?php foreach ($lista as $g): $i = $g['indice']; ?>
    <tr>
      <td><a href="gestante.php?id=<?= (int) $g['id'] ?>"><?= e(nome_gestante($g)) ?></a></td>
      <td><?= idade($g['data_nascimento']) ?></td>
      <td><?= semanas_gestacao($g['dum']) ?></td>
      <td><?= (int) $g['feitas'] ?></td>
      <td><?= data_br($i['proxima'], true) ?></td>
      <td><span class="etiqueta <?= $i['faixa'] ?>"><?= rotulo_faixa($i['faixa']) ?> · <?= $i['pontos'] ?></span></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$lista): ?><tr><td colspan="6">Nenhuma pessoa gestante na sua área.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
