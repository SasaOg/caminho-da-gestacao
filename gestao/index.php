<?php
// Visão da gestão: apenas números agregados, nunca nomes (LGPD)
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/indice.php';
require __DIR__ . '/../includes/graficos.php';
require_once __DIR__ . '/../includes/beneficios.php';
require_once __DIR__ . '/../includes/sinasc.php';
require_once __DIR__ . '/../includes/puerperio.php';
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
     FROM unidades un LEFT JOIN gestantes g ON g.unidade_id = un.id AND g.situacao = 'acompanhamento'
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

// --- Alcance por estado (mapa)
$por_uf = []; $det_uf = [];
foreach ($unidades as $r) {
    $por_uf[$r['uf']] = ($por_uf[$r['uf']] ?? 0) + (int) $r['gestantes'];
    $det_uf[$r['uf']][] = $r['nome'] . ' (' . $r['municipio'] . ')';
}
$nomes_uf = array_column(json_decode(file_get_contents(__DIR__ . '/../includes/mapa_brasil.json'), true)['ufs'], 'nome', 'id');
$dicas_uf = [];
foreach (SINASC_SEM_7_CONSULTAS as $uf => $taxa) {
    $dicas_uf[$uf] = ($nomes_uf[$uf] ?? $uf) . ': ' . number_format($taxa, 1, ',', '') . '% dos nascidos vivos sem 7 consultas'
        . (isset($por_uf[$uf]) ? ' · Piloto: ' . $por_uf[$uf] . ' pessoas gestantes em ' . count($det_uf[$uf]) . ' unidade' . (count($det_uf[$uf]) > 1 ? 's' : '') : '');
}
$regioes = count(array_unique(array_column($unidades, 'regiao')));

// --- Perfil: idade e raça/cor
$faixas = ['14 a 17' => 0, '18 e 19' => 0, '20 a 24' => 0, '25 a 29' => 0, '30 a 34' => 0, '35 a 39' => 0, '40 ou mais' => 0];
foreach ($pdo->query('SELECT TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) FROM gestantes WHERE situacao = \'acompanhamento\'')->fetchAll(PDO::FETCH_COLUMN) as $id) {
    $f = $id < 18 ? '14 a 17' : ($id < 20 ? '18 e 19' : ($id < 25 ? '20 a 24' : ($id < 30 ? '25 a 29' : ($id < 35 ? '30 a 34' : ($id < 40 ? '35 a 39' : '40 ou mais')))));
    $faixas[$f]++;
}
$racas = [];
foreach ($pdo->query('SELECT raca_cor, COUNT(*) FROM gestantes WHERE situacao = \'acompanhamento\' GROUP BY raca_cor')->fetchAll(PDO::FETCH_KEY_PAIR) as $k => $n) { $racas[RACAS[$k] ?? $k] = (int) $n; }
$diversidade = (int) $pdo->query("SELECT COUNT(*) FROM gestantes WHERE identidade_genero IN ('homem trans','pessoa não binária')")->fetchColumn();

// --- Resultados: remarcações, recuperação após falta, busca ativa
$remarc = ['realizada' => 0, 'futura' => 0, 'falta' => 0];
foreach ($pdo->query(
    "SELECT (SELECT n.status FROM consultas n WHERE n.gestante_id = r.gestante_id AND n.numero = r.numero
             AND n.data_hora > r.data_hora AND n.status <> 'reagendada' ORDER BY n.data_hora LIMIT 1)
     FROM consultas r WHERE r.status = 'reagendada'")->fetchAll(PDO::FETCH_COLUMN) as $st) {
    if ($st === 'realizada') $remarc['realizada']++; elseif ($st === 'falta') $remarc['falta']++; elseif ($st) $remarc['futura']++;
}
$rec = $pdo->query(
    "SELECT COUNT(*) total,
       SUM(EXISTS (SELECT 1 FROM consultas d WHERE d.gestante_id = f.gestante_id AND d.data_hora > f.ultima
                   AND d.status IN ('agendada','confirmada','realizada'))) recuperadas
     FROM (SELECT gestante_id, MAX(data_hora) ultima FROM consultas WHERE status = 'falta' GROUP BY gestante_id) f"
)->fetch();
$ct = $pdo->query("SELECT COUNT(*) total, SUM(resultado <> 'nao_encontrada') ok FROM contatos_busca_ativa")->fetch();
$sete = $pdo->query(
    "SELECT COUNT(*) total, SUM(status = 'confirmada') conf FROM consultas
     WHERE status IN ('agendada','confirmada') AND data_hora >= NOW() AND data_hora <= NOW() + INTERVAL 7 DAY"
)->fetch();

// --- Motivos por unidade (reagendamentos, faltas com motivo e contatos)
$mot_unidade = [];
foreach ($pdo->query(
    "SELECT un.nome, x.m, COUNT(*) n FROM (
       SELECT gestante_id, motivo_reagendamento m FROM consultas WHERE motivo_reagendamento IS NOT NULL
       UNION ALL SELECT gestante_id, motivo_relatado FROM contatos_busca_ativa WHERE motivo_relatado IS NOT NULL
     ) x JOIN gestantes g ON g.id = x.gestante_id JOIN unidades un ON un.id = g.unidade_id
     GROUP BY un.id, x.m ORDER BY un.id")->fetchAll() as $r) {
    $mot_unidade[$r['nome']][$r['m']] = (int) $r['n'];
}
$colunas_motivo = array_map('ucfirst', TEXTO_MOTIVO_CURTO);

// --- Ritmo das 7 consultas: consultas realizadas x esperadas para a semana de gestação
$ritmo = []; $ritmo_total = [0, 0];
foreach ($pdo->query(
    "SELECT g.unidade_id, g.dum, (SELECT COUNT(*) FROM consultas c WHERE c.gestante_id = g.id AND c.status = 'realizada') feitas
     FROM gestantes g WHERE g.situacao = 'acompanhamento'") as $r) {
    $ok = (int) $r['feitas'] >= consultas_esperadas(semanas_gestacao($r['dum']));
    $ritmo[$r['unidade_id']][0] = ($ritmo[$r['unidade_id']][0] ?? 0) + (int) $ok;
    $ritmo[$r['unidade_id']][1] = ($ritmo[$r['unidade_id']][1] ?? 0) + 1;
    $ritmo_total[0] += (int) $ok; $ritmo_total[1]++;
}

// --- Barreiras: quando um motivo domina numa unidade, o painel sugere uma ação
const ACOES_BARREIRA = [
    'transporte' => 'avaliar transporte sanitário para as consultas e ampliar visitas domiciliares do agente',
    'horario'    => 'oferecer horários estendidos ou aos sábados para o pré-natal',
    'trabalho'   => 'abrir horário estendido e reforçar a orientação sobre a dispensa do trabalho para consultas (CLT, art. 392)',
    'filhos'     => 'permitir que as crianças acompanhem a consulta ou combinar visitas domiciliares',
];
$barreiras = [];
foreach ($mot_unidade as $nome_un => $vals) {
    $tot = array_sum($vals); arsort($vals); $m = array_key_first($vals);
    if ($tot >= 3 && isset(ACOES_BARREIRA[$m]) && $vals[$m] / $tot >= 0.5) $barreiras[] = [$nome_un, TEXTO_MOTIVO_CURTO[$m], $vals[$m], $tot, ACOES_BARREIRA[$m]];
}
// --- Puerpério (até 42 dias depois do parto)
$puerp = ['total' => 0, 'visita' => 0, 'consulta' => 0, 'marcada' => 0];
foreach ($pdo->query("SELECT * FROM gestantes WHERE situacao = 'puerperio' AND data_parto >= CURDATE() - INTERVAL " . PUERPERIO_DIAS . " DAY") as $p) {
    $sp = situacao_puerperio($pdo, $p);
    $puerp['total']++;
    if ($sp['visita']) $puerp['visita']++;
    if ($sp['consulta'] && $sp['consulta']['status'] === 'realizada') $puerp['consulta']++;
    elseif ($sp['consulta'] && in_array($sp['consulta']['status'], ['agendada', 'confirmada'], true)) $puerp['marcada']++;
}
$pequeno = fn(int $n) => $n > 0 && $n < 5 ? '&lt; 5' : (string) $n;   // não expõe grupos muito pequenos
$plural = fn(int $n, string $um, string $varios) => $n . ' ' . ($n === 1 ? $um : $varios);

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
  <div class="indicador ok"><div class="valor"><?= $pct($ritmo_total[0], $ritmo_total[1]) ?>%</div><div class="descricao">No ritmo das 7 consultas para a semana de gestação</div></div>
  <div class="indicador ok"><div class="valor"><?= $pct($t['confirmadas'], $t['com_consulta']) ?>%</div><div class="descricao">Próximas consultas já confirmadas</div></div>
  <div class="indicador atencao"><div class="valor"><?= $t['sem_consulta'] ?></div><div class="descricao">Sem próxima consulta marcada</div></div>
  <div class="indicador alerta"><div class="valor"><?= $pct($t['com_falta'], $t['gestantes']) ?>%</div><div class="descricao">Com ao menos uma falta registrada</div></div>
</div>

<section class="painel">
  <div class="painel-titulo"><h2>Onde o pré-natal mais precisa de apoio</h2><span class="rotulo"><?= e(SINASC_FONTE) ?></span></div>
  <div class="painel-corpo mapa-area">
    <div class="mapa-caixa">
      <?= mapa_brasil(SINASC_SEM_7_CONSULTAS, $dicas_uf, array_keys($por_uf), 8) ?>
      <?= legenda_escala(8, 43) ?>
      <p class="rotulo" style="text-align:center;margin:4px 0 0">Cor: nascidos vivos sem as 7 consultas de pré-natal recomendadas (quanto mais escuro, pior).<br><span class="chave-piloto"></span>Contorno amarelo: estados onde o piloto começa.</p>
    </div>
    <div>
      <h3 class="subtitulo-painel">Por que estes estados</h3>
      <p>Em cada região, o piloto começa pelo estado com a maior proporção de nascidos vivos sem as 7 consultas recomendadas. No Brasil, essa proporção é de <?= number_format(SINASC_BRASIL['sem_7_consultas'], 0) ?>%. No Norte, a região mais crítica, entram também o Amapá e o Acre, o 2º e o 3º piores estados do país. No Centro-Oeste, Goiás e o Distrito Federal estão empatados.</p>
      <ul class="lista-uf">
        <?php uksort($por_uf, fn($x, $y) => SINASC_SEM_7_CONSULTAS[$y] <=> SINASC_SEM_7_CONSULTAS[$x]); foreach ($por_uf as $uf => $n): ?>
          <li><span class="amostra" style="background:<?= cor_sequencial(SINASC_SEM_7_CONSULTAS[$uf] - 8, 35) ?>"></span><strong><?= e($nomes_uf[$uf] ?? $uf) ?></strong><span class="num"><?= number_format(SINASC_SEM_7_CONSULTAS[$uf], 0) ?>%</span>
            <span class="rotulo"><?= $n ?> pessoas gestantes no piloto · <?= e(implode('; ', $det_uf[$uf])) ?></span></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <p class="credito">Dados públicos e agregados do SINASC 2025 (TabNet/DATASUS, consultados em dezembro de 2026): proporção de nascidos vivos sem 7 ou mais consultas registradas, incluindo os registros com número de consultas ignorado. Outras fontes podem trazer valores um pouco diferentes conforme o ano e o tratamento dos ignorados. As pessoas gestantes do piloto são de demonstração, com perfil de idade e raça/cor calibrado pelo SINASC de cada estado. Desenho do mapa: @svg-maps/brazil, licença CC BY 4.0.</p>
</section>

<div class="grade-2">
  <section class="painel">
    <div class="painel-titulo"><h2>Faixa etária</h2><span class="rotulo"><?= $faixas['14 a 17'] + $faixas['18 e 19'] ?> adolescentes (até 19 anos)</span></div>
    <div class="painel-corpo"><?= grafico_colunas($faixas, 'Pessoas gestantes por faixa etária') ?>
      <p class="referencia">Referência nacional (<?= e(SINASC_FONTE) ?>): <?= number_format(SINASC_BRASIL['adolescentes'], 0) ?>% das mães tinham até 19 anos e <?= number_format(SINASC_BRASIL['mais_35'], 0) ?>% tinham 35 anos ou mais.</p></div>
  </section>
  <section class="painel">
    <div class="painel-titulo"><h2>Raça/cor</h2><span class="rotulo">Autodeclarada · <?= $diversidade ?> pessoas trans ou não binárias</span></div>
    <div class="painel-corpo"><?= grafico_barras($racas) ?>
      <p class="referencia">Referência nacional: <?= e(implode(', ', array_map(fn($k, $v) => mb_strtolower($k) . ' ' . ($v < 1 ? number_format($v, 1, ',', '') : number_format($v, 0)) . '%', array_keys(SINASC_BRASIL['raca']), SINASC_BRASIL['raca']))) ?>. O piloto tem mais pessoas indígenas porque inclui um Polo Base em Roraima.</p></div>
  </section>
</div>

<section class="painel">
  <div class="painel-titulo"><h2>Resultados do acompanhamento</h2><span class="rotulo">Dados simulados da demonstração, não são resultados reais</span></div>
  <div class="resultados">
    <?php
      $rem_total = array_sum($remarc);
      $tiles = [
        ['Remarcações que viraram consulta', $remarc['realizada'], $remarc['realizada'] + $remarc['falta'],
         "{$plural($remarc['futura'], 'remarcação ainda vai acontecer', 'remarcações ainda vão acontecer')}; {$plural($remarc['falta'], 'terminou em falta', 'terminaram em falta')}."],
        ['Recuperação após falta', (int) $rec['recuperadas'], (int) $rec['total'], 'Pessoas que faltaram e voltaram a ter consulta marcada ou realizada.'],
        ['Contatos de busca ativa com sucesso', (int) $ct['ok'], (int) $ct['total'], 'Ligações, visitas e mensagens em que a equipe falou com a pessoa.'],
        ['Consultas dos próximos 7 dias confirmadas', (int) $sete['conf'], (int) $sete['total'], 'Confirmações pelo WhatsApp, e-mail ou site.'],
      ];
      foreach ($tiles as [$rot, $num, $den, $nota]): $p = $den ? round(100 * $num / $den) : 0; ?>
      <div class="resultado" data-dica="<?= e("$rot: $num de $den") ?>">
        <div class="valor"><?= $p ?>%</div>
        <div class="descricao"><?= e($rot) ?></div>
        <div class="medidor" aria-hidden="true"><span style="width:<?= $p ?>%"></span></div>
        <div class="rotulo"><?= $num ?> de <?= $den ?>. <?= e($nota) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="painel">
  <div class="painel-titulo"><h2>Puerpério</h2><span class="rotulo">Até 42 dias depois do parto: visita domiciliar na primeira semana e consulta do puerpério</span></div>
  <div class="resultados">
    <div class="resultado"><div class="valor"><?= $puerp['total'] ?></div><div class="descricao">Pessoas no puerpério agora</div></div>
    <?php foreach ([['Com visita domiciliar feita', $puerp['visita']], ['Com consulta do puerpério feita', $puerp['consulta']], ['Com consulta do puerpério marcada', $puerp['marcada']]] as [$rot, $n]): $p = $puerp['total'] ? round(100 * $n / $puerp['total']) : 0; ?>
      <div class="resultado"><div class="valor"><?= $p ?>%</div><div class="descricao"><?= e($rot) ?></div>
        <div class="medidor" aria-hidden="true"><span style="width:<?= $p ?>%"></span></div><div class="rotulo">Entre as pessoas no puerpério agora.</div></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="painel">
  <div class="painel-titulo"><h2>Motivos informados por unidade</h2><span class="rotulo">Reagendamentos, faltas e contatos de busca ativa. Cor mais escura: mais vezes.</span></div>
  <?= mapa_calor($mot_unidade, $colunas_motivo, 'Unidade') ?>
  <?php if ($barreiras): ?>
  <div class="painel-corpo barreiras">
    <h3 class="subtitulo-painel">Ações sugeridas</h3>
    <ul>
      <?php foreach ($barreiras as [$nome_un, $mot, $n, $tot, $acao]): ?>
        <li><strong><?= e($nome_un) ?>:</strong> <?= e($mot) ?> aparece em <?= $n ?> de <?= $tot ?> motivos. Sugestão: <?= e($acao) ?>.</li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
</section>

<section class="painel">
  <div class="painel-titulo">
    <h2>Por região, estado e município</h2>
    <span class="rotulo">Início até 12 sem.: sobre quem já fez a 1ª consulta. Confirmadas: sobre quem tem consulta marcada. Com falta e no ritmo: sobre o total. Valores de 1 a 4 aparecem como "< 5" para não identificar pessoas.</span>
  </div>
  <div class="tabela-rolagem">
  <table>
    <thead><tr>
      <th>Unidade</th><th>Município/UF</th><th class="num">Gestantes</th><th class="num">Início até 12 sem.</th>
      <th class="num">No ritmo das 7 consultas</th><th class="num">Consultas confirmadas</th><th class="num">Sem consulta marcada</th><th class="num">Com falta</th><th class="num">Adolescentes</th>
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
          <td class="num"><?php $rr = [0, 0]; foreach ($da_regiao as $x) { $rr[0] += $ritmo[$x['id']][0] ?? 0; $rr[1] += $ritmo[$x['id']][1] ?? 0; } ?><?= $pct($rr[0], $rr[1]) ?>%</td>
          <td class="num"><?= $pct($soma('confirmadas', $da_regiao), $soma('com_consulta', $da_regiao)) ?>%</td>
          <td class="num"><?= $pequeno($soma('sem_consulta', $da_regiao)) ?></td>
          <td class="num"><?= $pct($soma('com_falta', $da_regiao), $soma('gestantes', $da_regiao)) ?>%</td>
          <td class="num"><?= $pequeno($soma('adolescentes', $da_regiao)) ?></td>
        </tr>
      <?php endif; ?>
      <tr>
        <td><?= e($r['nome']) ?><?= $r['tipo'] === 'DSEI' ? ' <span class="etiqueta azul">Saúde Indígena</span>' : '' ?></td>
        <td><?= e($r['municipio']) ?>/<?= e($r['uf']) ?></td>
        <td class="num"><?= (int) $r['gestantes'] ?></td>
        <td class="num"><?= $pct($r['captacao'], $r['com_primeira']) ?>%</td>
        <td class="num"><?= $pct($ritmo[$r['id']][0] ?? 0, $ritmo[$r['id']][1] ?? 0) ?>%</td>
        <td class="num"><?= $pct($r['confirmadas'], $r['com_consulta']) ?>%</td>
        <td class="num"><?= $pequeno((int) $r['sem_consulta']) ?></td>
        <td class="num"><?= $pct($r['com_falta'], $r['gestantes']) ?>%</td>
        <td class="num"><?= $pequeno((int) $r['adolescentes']) ?></td>
      </tr>
    <?php endforeach; ?>
      <tr class="total">
        <td colspan="2">Total</td>
        <td class="num"><?= $t['gestantes'] ?></td>
        <td class="num"><?= $pct($t['captacao'], $t['com_primeira']) ?>%</td>
        <td class="num"><?= $pct($ritmo_total[0], $ritmo_total[1]) ?>%</td>
        <td class="num"><?= $pct($t['confirmadas'], $t['com_consulta']) ?>%</td>
        <td class="num"><?= $t['sem_consulta'] ?></td>
        <td class="num"><?= $pct($t['com_falta'], $t['gestantes']) ?>%</td>
        <td class="num"><?= $t['adolescentes'] ?></td>
      </tr>
    </tbody>
  </table>
  </div>
</section>

<?= script_dicas() ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
