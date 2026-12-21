<?php
// Visão da gestão: apenas números agregados, nunca nomes (LGPD)
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/indice.php';
$u = exigir_perfil(['gestao']);

// Uma linha por unidade, com os indicadores já calculados
$unidades = $pdo->query(
    "SELECT un.id, un.nome, un.tipo, un.regiao, un.uf, un.municipio,
       COUNT(g.id) AS gestantes,
       SUM(g.data_primeira_consulta IS NOT NULL) AS com_primeira,
       SUM(g.data_primeira_consulta IS NOT NULL AND DATEDIFF(g.data_primeira_consulta, g.dum) <= 84) AS captacao,
       SUM(EXISTS (SELECT 1 FROM consultas c WHERE c.gestante_id = g.id AND c.status = 'falta')) AS com_falta,
       SUM(NOT EXISTS (SELECT 1 FROM consultas c WHERE c.gestante_id = g.id AND c.status IN ('agendada','confirmada') AND c.data_hora >= NOW())) AS sem_consulta,
       SUM(EXISTS (SELECT 1 FROM consultas c WHERE c.gestante_id = g.id AND c.status = 'confirmada' AND c.data_hora >= NOW())) AS confirmadas,
       SUM(EXISTS (SELECT 1 FROM consultas c WHERE c.gestante_id = g.id AND c.status IN ('agendada','confirmada') AND c.data_hora >= NOW())) AS com_consulta,
       SUM(TIMESTAMPDIFF(YEAR, g.data_nascimento, CURDATE()) < 20) AS adolescentes
     FROM unidades un LEFT JOIN gestantes g ON g.unidade_id = un.id
     GROUP BY un.id
     ORDER BY FIELD(un.regiao,'Norte','Nordeste','Centro-Oeste','Sudeste','Sul'), un.uf, un.municipio, un.nome"
)->fetchAll();

$soma = fn(string $campo, array $linhas) => array_sum(array_map(fn($r) => (int) $r[$campo], $linhas));
$pct = fn($n, $de) => $de ? round(100 * $n / $de) : 0;
$t = [];
foreach (['gestantes', 'com_primeira', 'captacao', 'com_falta', 'sem_consulta', 'confirmadas', 'com_consulta', 'adolescentes'] as $c) { $t[$c] = $soma($c, $unidades); }

// Motivos de reagendamento e falta (todas as unidades)
$motivos = $pdo->query(
    "SELECT m, COUNT(*) n FROM (
       SELECT motivo_reagendamento m FROM consultas WHERE motivo_reagendamento IS NOT NULL
       UNION ALL SELECT motivo_relatado FROM contatos_busca_ativa WHERE motivo_relatado IS NOT NULL
     ) x GROUP BY m ORDER BY n DESC"
)->fetchAll(PDO::FETCH_KEY_PAIR);

registrar_acesso($pdo, (int) $u['id'], null, 'viu indicadores da gestão');

$titulo = 'Indicadores';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<div class="cabecalho-pagina">
  <div>
    <h1>Indicadores do pré-natal</h1>
    <p class="subtitulo">Dados agregados de <?= count($unidades) ?> unidades. Nenhuma informação pessoal é exibida nesta área.</p>
  </div>
  <span class="rotulo">Atualizado em <?= date('d/m/Y \à\s H\hi') ?></span>
</div>

<div class="indicadores">
  <div class="indicador"><div class="valor"><?= $t['gestantes'] ?></div><div class="descricao">Pessoas gestantes acompanhadas</div></div>
  <div class="indicador ok"><div class="valor"><?= $pct($t['captacao'], $t['com_primeira']) ?>%</div><div class="descricao">Iniciaram o pré-natal até a 12ª semana</div></div>
  <div class="indicador ok"><div class="valor"><?= $pct($t['confirmadas'], $t['com_consulta']) ?>%</div><div class="descricao">Próximas consultas já confirmadas</div></div>
  <div class="indicador atencao"><div class="valor"><?= $t['sem_consulta'] ?></div><div class="descricao">Sem próxima consulta marcada</div></div>
  <div class="indicador alerta"><div class="valor"><?= $pct($t['com_falta'], $t['gestantes']) ?>%</div><div class="descricao">Com ao menos uma falta registrada</div></div>
</div>

<section class="painel">
  <div class="painel-titulo">
    <h2>Por região, estado e município</h2>
    <span class="rotulo">Percentuais calculados sobre o total de cada linha</span>
  </div>
  <div class="tabela-rolagem">
  <table>
    <thead><tr>
      <th>Unidade</th><th>Município/UF</th><th class="num">Gestantes</th><th class="num">Início até 12 sem.</th>
      <th class="num">Consultas confirmadas</th><th class="num">Sem consulta marcada</th><th class="num">Com falta</th><th class="num">Adolescentes</th>
    </tr></thead>
    <tbody>
    <?php $regiao = null; foreach ($unidades as $r):
      if ($r['regiao'] !== $regiao):
        $regiao = $r['regiao'];
        $da_regiao = array_filter($unidades, fn($x) => $x['regiao'] === $regiao); ?>
        <tr class="grupo">
          <td colspan="2"><?= e($regiao) ?></td>
          <td class="num"><?= $soma('gestantes', $da_regiao) ?></td>
          <td class="num"><?= $pct($soma('captacao', $da_regiao), $soma('com_primeira', $da_regiao)) ?>%</td>
          <td class="num"><?= $pct($soma('confirmadas', $da_regiao), $soma('com_consulta', $da_regiao)) ?>%</td>
          <td class="num"><?= $soma('sem_consulta', $da_regiao) ?></td>
          <td class="num"><?= $pct($soma('com_falta', $da_regiao), $soma('gestantes', $da_regiao)) ?>%</td>
          <td class="num"><?= $soma('adolescentes', $da_regiao) ?></td>
        </tr>
      <?php endif; ?>
      <tr>
        <td><?= e($r['nome']) ?><?= $r['tipo'] === 'DSEI' ? ' <span class="etiqueta azul">Saúde Indígena</span>' : '' ?></td>
        <td><?= e($r['municipio']) ?>/<?= e($r['uf']) ?></td>
        <td class="num"><?= (int) $r['gestantes'] ?></td>
        <td class="num"><?= $pct($r['captacao'], $r['com_primeira']) ?>%</td>
        <td class="num"><?= $pct($r['confirmadas'], $r['com_consulta']) ?>%</td>
        <td class="num"><?= (int) $r['sem_consulta'] ?></td>
        <td class="num"><?= $pct($r['com_falta'], $r['gestantes']) ?>%</td>
        <td class="num"><?= (int) $r['adolescentes'] ?></td>
      </tr>
    <?php endforeach; ?>
      <tr class="total">
        <td colspan="2">Total</td>
        <td class="num"><?= $t['gestantes'] ?></td>
        <td class="num"><?= $pct($t['captacao'], $t['com_primeira']) ?>%</td>
        <td class="num"><?= $pct($t['confirmadas'], $t['com_consulta']) ?>%</td>
        <td class="num"><?= $t['sem_consulta'] ?></td>
        <td class="num"><?= $pct($t['com_falta'], $t['gestantes']) ?>%</td>
        <td class="num"><?= $t['adolescentes'] ?></td>
      </tr>
    </tbody>
  </table>
  </div>
</section>

<?php if ($motivos): $maior = max($motivos); ?>
<section class="painel">
  <div class="painel-titulo"><h2>Motivos informados em faltas e reagendamentos</h2><span class="rotulo">Ajudam a planejar transporte, horários e apoio</span></div>
  <div class="painel-corpo">
    <ul class="barras">
      <?php foreach ($motivos as $m => $n): ?>
        <li><span><?= e(ucfirst(TEXTO_MOTIVO_CURTO[$m] ?? $m)) ?></span><span class="trilho"><span style="width:<?= round(100 * $n / $maior) ?>%"></span></span><strong class="num"><?= (int) $n ?></strong></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
