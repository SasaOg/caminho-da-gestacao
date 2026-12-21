<?php
// Visão da gestão: só números agregados, nunca nomes (versão inicial — indicadores completos vêm depois)
require __DIR__ . '/../includes/auth.php';
$u = exigir_perfil(['gestao']);

$porRegiao = $pdo->query(
    "SELECT un.regiao, un.uf, un.municipio, COUNT(g.id) AS gestantes,
            SUM((SELECT COUNT(*) FROM consultas c WHERE c.gestante_id = g.id AND c.status = 'falta') > 0) AS com_falta
     FROM unidades un LEFT JOIN gestantes g ON g.unidade_id = un.id
     GROUP BY un.id ORDER BY FIELD(un.regiao,'Norte','Nordeste','Centro-Oeste','Sudeste','Sul'), un.uf, un.municipio"
)->fetchAll();

$total = (int) $pdo->query('SELECT COUNT(*) FROM gestantes')->fetchColumn();
$captacao = (int) $pdo->query(
    'SELECT COUNT(*) FROM gestantes WHERE data_primeira_consulta IS NOT NULL
     AND TIMESTAMPDIFF(WEEK, dum, data_primeira_consulta) <= 12'
)->fetchColumn();

$titulo = 'Gestão';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<h1>Visão de gestão</h1>
<p class="subtitulo">Dados agregados de todas as unidades. Nenhum nome é exibido aqui.</p>
<p><a class="botao secundario" href="lembretes.php">🔔 Lembretes automáticos (demo)</a></p>

<div class="grade">
  <div class="cartao"><div class="numero"><?= $total ?></div><div class="rotulo">pessoas gestantes acompanhadas</div></div>
  <div class="cartao"><div class="numero"><?= $total ? round(100 * $captacao / $total) : 0 ?>%</div><div class="rotulo">começaram o pré-natal até 12 semanas</div></div>
</div>

<h2>Por região, estado e cidade</h2>
<div class="tabela-rolagem">
<table>
  <thead><tr><th>Região</th><th>UF</th><th>Cidade</th><th>Gestantes</th><th>Com falta registrada</th></tr></thead>
  <tbody>
  <?php foreach ($porRegiao as $r): ?>
    <tr>
      <td><?= e($r['regiao']) ?></td><td><?= e($r['uf']) ?></td><td><?= e($r['municipio']) ?></td>
      <td><?= (int) $r['gestantes'] ?></td><td><?= (int) $r['com_falta'] ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
