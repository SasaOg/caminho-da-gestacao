<?php
// Painel da equipe: indicadores, busca ativa (ordenada pelo índice) e lista de todas as pessoas gestantes
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/indice.php';
require_once __DIR__ . '/../includes/puerperio.php';
$u = exigir_perfil(['agente', 'enfermagem']);

$st = $pdo->prepare('SELECT * FROM unidades WHERE id = ?');
$st->execute([$u['unidade_id']]);
$unidade = $st->fetch();
$indigena = $unidade['tipo'] === 'DSEI';

$lista = gestantes_visiveis($pdo, $u);
foreach ($lista as &$g) {
    $g['indice'] = calcular_indice($pdo, $g);
    $g['proxima_status'] = null;
    if ($g['indice']['proxima']) {
        $st = $pdo->prepare("SELECT status FROM consultas WHERE gestante_id = ? AND data_hora = ? AND status IN ('agendada','confirmada') LIMIT 1");
        $st->execute([$g['id'], $g['indice']['proxima']]);
        $g['proxima_status'] = $st->fetchColumn() ?: null;
    }
}
unset($g);

// Ordem: maior índice primeiro; em caso de empate, quem tem mais semanas de gestação
usort($lista, fn($a, $b) => [$b['indice']['pontos'], $a['dum']] <=> [$a['indice']['pontos'], $b['dum']]);
$busca = array_values(array_filter($lista, fn($g) => $g['indice']['busca_ativa']));

// Indicadores (no escopo de quem está vendo)
$total = count($lista);
$ids = array_column($lista, 'id');
$captacao = count(array_filter($lista, fn($g) =>
    $g['data_primeira_consulta'] && (new DateTime($g['dum']))->diff(new DateTime($g['data_primeira_consulta']))->days <= 84));
$com_primeira = count(array_filter($lista, fn($g) => $g['data_primeira_consulta']));
$com_consulta = count(array_filter($lista, fn($g) => !$g['indice']['sem_consulta']));
$confirmadas = count(array_filter($lista, fn($g) => $g['proxima_status'] === 'confirmada'));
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
$pct = fn($n, $de) => $de ? round(100 * $n / $de) : 0;
$microareas = array_values(array_unique(array_column($lista, 'microarea')));
sort($microareas);

registrar_acesso($pdo, (int) $u['id'], null, 'viu painel da equipe');

$papel = $u['perfil'] === 'agente'
    ? ($indigena ? 'Agente Indígena de Saúde (AIS)' : 'Agente Comunitário de Saúde') . ', microárea ' . $u['microarea']
    : 'Enfermagem, todas as microáreas';

function situacao_proxima(array $g): array {
    if ($g['indice']['sem_consulta']) return ['prioridade', 'Sem consulta marcada'];
    return $g['proxima_status'] === 'confirmada' ? ['ok', 'Confirmada'] : ['atencao', 'Aguardando confirmação'];
}

$titulo = 'Painel da equipe';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<div class="cabecalho-pagina">
  <div>
    <h1>Painel da equipe</h1>
    <div class="meta">
      <span><strong><?= e($unidade['nome']) ?></strong> (<?= $indigena ? 'Saúde Indígena' : 'Unidade Básica de Saúde' ?>)</span>
      <span><?= e($unidade['municipio']) ?>/<?= e($unidade['uf']) ?></span>
      <span><?= e($papel) ?></span>
    </div>
  </div>
  <span class="rotulo">Atualizado em <?= date('d/m/Y \à\s H\hi') ?></span>
</div>

<?php $alertas = array_filter($lista, fn($g) => $g['indice']['alerta']); if ($alertas): ?>
  <div class="alerta-equipe" role="alert">
    <strong>Sinal de alerta relatado pelo WhatsApp.</strong> Entre em contato agora com:
    <?php foreach ($alertas as $k => $g): ?><?= $k ? ', ' : ' ' ?><a href="gestante.php?id=<?= (int) $g['id'] ?>"><?= e(nome_gestante($g)) ?></a><?php endforeach; ?>.
    A pessoa já foi orientada a ligar para o 192.
  </div>
<?php endif; ?>

<div class="indicadores">
  <div class="indicador"><div class="valor"><?= $total ?></div><div class="descricao">Pessoas gestantes acompanhadas</div></div>
  <div class="indicador <?= count($busca) ? 'atencao' : 'ok' ?>"><div class="valor"><?= count($busca) ?></div><div class="descricao">Aguardando contato da equipe (busca ativa)</div></div>
  <div class="indicador ok"><div class="valor"><?= $pct($com_consulta, $total) ?>%</div><div class="descricao">Com próxima consulta marcada (<?= $pct($confirmadas, $com_consulta) ?>% confirmadas)</div></div>
  <div class="indicador"><div class="valor"><?= $pct($captacao, $com_primeira) ?>%</div><div class="descricao">Iniciaram o pré-natal até a 12ª semana</div></div>
  <div class="indicador <?= $faltas ? 'alerta' : '' ?>"><div class="valor"><?= $faltas ?></div><div class="descricao">Faltas registradas</div></div>
</div>

<section class="painel">
  <div class="painel-titulo">
    <h2>Busca ativa: prioridade de contato</h2>
    <span class="rotulo">Quem tem índice 4 ou 5, está sem consulta marcada, não confirmou a próxima, pediu ligação ou relatou sinal de alerta. O índice mostra quem contatar primeiro: quanto maior, mais prioridade. Não é critério clínico.</span>
  </div>
  <div class="tabela-rolagem">
  <table class="cartoes">
    <thead><tr><th>Índice</th><th>Nome</th><th class="num">Idade</th><th class="num">IG (sem.)</th><th>Microárea</th><th>Sinais</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($busca as $g): $i = $g['indice']; ?>
      <tr>
        <td><span class="etiqueta <?= $i['faixa'] ?>"><?= rotulo_faixa($i['faixa']) ?> · <?= $i['pontos'] ?></span></td>
        <td><a href="gestante.php?id=<?= (int) $g['id'] ?>"><?= e(nome_gestante($g)) ?></a></td>
        <td class="num" data-rotulo="Idade"><?= idade($g['data_nascimento']) ?></td>
        <td class="num" data-rotulo="Semanas"><?= semanas_gestacao($g['dum']) ?></td>
        <td data-rotulo="Microárea"><?= e($g['microarea']) ?></td>
        <td><div class="motivos">
          <?= $i['sem_consulta'] ? '<span class="chip">Sem consulta marcada</span>' : '' ?>
          <?php foreach ($i['motivos'] as $m): ?><span class="chip<?= preg_match('/^(Relatou sinal|Pediu)/', $m) ? ' destaque' : '' ?>"><?= e($m) ?></span><?php endforeach; ?>
        </div></td>
        <td><a class="botao pequeno secundario" href="gestante.php?id=<?= (int) $g['id'] ?>">Abrir ficha</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$busca): ?><tr><td colspan="7" class="vazio">Nenhuma pessoa gestante aguarda contato no momento.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</section>

<?php $puerperas = puerperas_visiveis($pdo, $u); if ($puerperas): ?>
<section class="painel">
  <div class="painel-titulo">
    <h2>Puerpério: até 42 dias depois do parto</h2>
    <span class="rotulo">Visita domiciliar do agente na primeira semana e consulta do puerpério até 42 dias.</span>
  </div>
  <div class="tabela-rolagem">
  <table class="cartoes">
    <thead><tr><th>Nome</th><th class="num">Dias após o parto</th><th>Visita domiciliar</th><th>Consulta do puerpério</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($puerperas as $p): $sp = situacao_puerperio($pdo, $p); ?>
      <tr>
        <td><a href="gestante.php?id=<?= (int) $p['id'] ?>"><?= e(nome_gestante($p)) ?></a></td>
        <td class="num" data-rotulo="Dias após o parto"><?= $sp['dias'] ?></td>
        <td data-rotulo="Visita"><?= $sp['visita'] ? '<span class="etiqueta ok">Feita</span>' : '<span class="etiqueta ' . ($sp['dias'] <= VISITA_ATE_DIAS ? 'atencao' : 'prioridade') . '">Pendente</span>' ?></td>
        <td data-rotulo="Consulta"><?= e($sp['txt_consulta']) ?></td>
        <td><a class="botao pequeno secundario" href="gestante.php?id=<?= (int) $p['id'] ?>">Abrir ficha</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php endif; ?>

<section class="painel" id="todas">
  <div class="painel-titulo"><h2>Pessoas gestantes acompanhadas</h2></div>
  <div class="filtros">
    <div class="busca"><label for="f-nome">Buscar por nome</label><input type="search" id="f-nome" placeholder="Digite um nome"></div>
    <?php if (count($microareas) > 1): ?>
    <div><label for="f-micro">Microárea</label>
      <select id="f-micro"><option value="">Todas</option>
        <?php foreach ($microareas as $m): ?><option><?= e($m) ?></option><?php endforeach; ?>
      </select></div>
    <?php endif; ?>
    <div><label for="f-situacao">Próxima consulta</label>
      <select id="f-situacao"><option value="">Todas</option><option>Confirmada</option><option>Aguardando confirmação</option><option>Sem consulta marcada</option></select></div>
    <div><label for="f-indice">Índice</label>
      <select id="f-indice"><option value="">Todos</option><option>Normal</option><option>Atenção</option><option>Prioridade</option></select></div>
  </div>
  <div class="tabela-rolagem">
  <table id="tabela-gestantes" class="cartoes">
    <thead><tr>
      <th data-ordem="texto">Nome</th><th data-ordem="num" class="num">Idade</th><th data-ordem="num" class="num">IG (sem.)</th>
      <th data-ordem="texto">Microárea</th><th data-ordem="num" class="num">Consultas realizadas</th>
      <th data-ordem="texto">Próxima consulta</th><th data-ordem="texto">Situação</th><th data-ordem="num">Índice</th>
    </tr></thead>
    <tbody>
    <?php foreach ($lista as $g): $i = $g['indice']; [$scls, $stxt] = situacao_proxima($g); ?>
      <tr data-nome="<?= e(mb_strtolower(nome_gestante($g))) ?>" data-micro="<?= e($g['microarea']) ?>" data-situacao="<?= e($stxt) ?>" data-indice="<?= rotulo_faixa($i['faixa']) ?>">
        <td data-v="<?= e(nome_gestante($g)) ?>"><a href="gestante.php?id=<?= (int) $g['id'] ?>"><?= e(nome_gestante($g)) ?></a></td>
        <td class="num" data-rotulo="Idade" data-v="<?= idade($g['data_nascimento']) ?>"><?= idade($g['data_nascimento']) ?></td>
        <td class="num" data-rotulo="Semanas" data-v="<?= semanas_gestacao($g['dum']) ?>"><?= semanas_gestacao($g['dum']) ?></td>
        <td data-rotulo="Microárea" data-v="<?= e($g['microarea']) ?>"><?= e($g['microarea']) ?></td>
        <td class="num" data-rotulo="Consultas realizadas" data-v="<?= (int) $g['feitas'] ?>"><?= (int) $g['feitas'] ?></td>
        <td data-rotulo="Próxima consulta" data-v="<?= e($i['proxima'] ?? '9999') ?>"><?= $i['proxima'] ? data_br($i['proxima'], true) : '<span class="rotulo">Não marcada</span>' ?></td>
        <td data-v="<?= e($stxt) ?>"><span class="etiqueta <?= $scls ?>"><?= e($stxt) ?></span></td>
        <td data-v="<?= $i['pontos'] ?>"><span class="etiqueta <?= $i['faixa'] ?>"><?= rotulo_faixa($i['faixa']) ?> · <?= $i['pontos'] ?></span></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$lista): ?><tr><td colspan="8" class="vazio">Nenhuma pessoa gestante cadastrada na sua área.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <div class="contagem" id="contagem"><?= $total ?> registro(s)</div>
</section>

<?php if ($motivos): $maior = max($motivos); ?>
<section class="painel">
  <div class="painel-titulo"><h2>Motivos informados em faltas e reagendamentos</h2></div>
  <div class="painel-corpo">
    <ul class="barras">
      <?php foreach ($motivos as $m => $n): ?>
        <li><span><?= e(ucfirst(TEXTO_MOTIVO_CURTO[$m] ?? $m)) ?></span><span class="trilho"><span style="width:<?= round(100 * $n / $maior) ?>%"></span></span><strong class="num"><?= (int) $n ?></strong></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<script>
(function () {
  var tabela = document.getElementById('tabela-gestantes');
  if (!tabela) return;
  var corpo = tabela.tBodies[0];
  var linhas = Array.prototype.slice.call(corpo.rows).filter(function (r) { return r.dataset.nome !== undefined; });
  var campos = { nome: 'f-nome', micro: 'f-micro', situacao: 'f-situacao', indice: 'f-indice' };
  function filtrar() {
    var nome = (document.getElementById('f-nome').value || '').toLowerCase().trim();
    var v = function (id) { var el = document.getElementById(id); return el ? el.value : ''; };
    var n = 0;
    linhas.forEach(function (r) {
      var ok = (!nome || r.dataset.nome.indexOf(nome) !== -1)
        && (!v('f-micro') || r.dataset.micro === v('f-micro'))
        && (!v('f-situacao') || r.dataset.situacao === v('f-situacao'))
        && (!v('f-indice') || r.dataset.indice === v('f-indice'));
      r.hidden = !ok; if (ok) n++;
    });
    document.getElementById('contagem').textContent = n + ' de ' + linhas.length + ' registro(s)';
  }
  Object.keys(campos).forEach(function (k) {
    var el = document.getElementById(campos[k]);
    if (el) el.addEventListener('input', filtrar);
  });
  Array.prototype.forEach.call(tabela.tHead.rows[0].cells, function (th, col) {
    if (!th.dataset.ordem) return;
    th.addEventListener('click', function () {
      var asc = !th.classList.contains('asc');
      Array.prototype.forEach.call(tabela.tHead.rows[0].cells, function (c) { c.classList.remove('asc', 'desc'); });
      th.classList.add(asc ? 'asc' : 'desc');
      linhas.sort(function (a, b) {
        var x = a.cells[col].dataset.v, y = b.cells[col].dataset.v;
        var r = th.dataset.ordem === 'num' ? (parseFloat(x) - parseFloat(y)) : x.localeCompare(y, 'pt-BR');
        return asc ? r : -r;
      });
      linhas.forEach(function (r) { corpo.appendChild(r); });
    });
  });
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
