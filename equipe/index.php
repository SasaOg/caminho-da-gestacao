<?php
// Visão da equipe de saúde (versão inicial — índice de atenção e busca ativa vêm na Etapa 5)
// Agente: só as gestantes da sua microárea. Enfermagem: todas da unidade.
require __DIR__ . '/../includes/auth.php';
$u = exigir_perfil(['agente', 'enfermagem']);

$sql = "SELECT g.id, us.nome, us.nome_social, g.data_nascimento, g.dum, g.microarea,
               (SELECT COUNT(*) FROM consultas c WHERE c.gestante_id = g.id AND c.status = 'realizada') AS feitas,
               (SELECT MIN(c.data_hora) FROM consultas c WHERE c.gestante_id = g.id
                  AND c.status IN ('agendada','confirmada') AND c.data_hora >= NOW()) AS proxima,
               (SELECT COUNT(*) FROM consultas c WHERE c.gestante_id = g.id AND c.status = 'falta') AS faltas
        FROM gestantes g JOIN usuarios us ON us.id = g.usuario_id
        WHERE g.unidade_id = ?";
$params = [$u['unidade_id']];
if ($u['perfil'] === 'agente') {
    $sql .= ' AND g.microarea = ?';
    $params[] = $u['microarea'];
}
$sql .= ' ORDER BY us.nome';
$st = $pdo->prepare($sql);
$st->execute($params);
$lista = $st->fetchAll();

$st = $pdo->prepare('SELECT nome, municipio, uf FROM unidades WHERE id = ?');
$st->execute([$u['unidade_id']]);
$unidade = $st->fetch();

registrar_acesso($pdo, (int) $u['id'], null, 'viu lista de gestantes');

$titulo = 'Painel da equipe';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<h1>Painel da equipe</h1>
<p class="subtitulo">
  <?= e($unidade['nome']) ?> — <?= e($unidade['municipio']) ?>/<?= e($unidade['uf']) ?>
  · <?= $u['perfil'] === 'agente' ? 'Agente comunitário(a), microárea ' . e($u['microarea']) : 'Enfermagem' ?>
</p>

<div class="tabela-rolagem">
<table>
  <thead>
    <tr><th>Nome</th><th>Idade</th><th>Semanas</th><th>Consultas feitas</th><th>Próxima consulta</th><th>Situação</th></tr>
  </thead>
  <tbody>
  <?php foreach ($lista as $g):
      $sem_consulta = !$g['proxima'];
      if ($g['faltas'] > 0 && $sem_consulta) { $classe = 'prioridade'; $texto = 'Faltou, sem consulta marcada'; }
      elseif ($sem_consulta) { $classe = 'atencao'; $texto = 'Sem consulta marcada'; }
      else { $classe = 'ok'; $texto = 'Em acompanhamento'; }
  ?>
    <tr>
      <td><?= e($g['nome_social'] ?: $g['nome']) ?><?= $g['nome_social'] ? ' <small class="rotulo">(nome social)</small>' : '' ?></td>
      <td><?= idade($g['data_nascimento']) ?></td>
      <td><?= semanas_gestacao($g['dum']) ?></td>
      <td><?= (int) $g['feitas'] ?></td>
      <td><?= data_br($g['proxima'], true) ?></td>
      <td><span class="etiqueta <?= $classe ?>"><?= $texto ?></span></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$lista): ?><tr><td colspan="6">Nenhuma pessoa gestante na sua área.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
