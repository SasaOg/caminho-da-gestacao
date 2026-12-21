<?php
// Rota do dia: quem visitar, por quê e o que levar. Funciona sem internet (zona rural):
// a página fica salva no celular e as visitas registradas offline são enviadas quando a conexão voltar.
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/indice.php';
require_once __DIR__ . '/../includes/consultas.php';
require_once __DIR__ . '/../includes/puerperio.php';
$u = exigir_perfil(['agente', 'enfermagem']);

const RESULTADOS_VISITA = [
    'contato_feito'  => 'Visitei e conversei',
    'reagendou'      => 'Visitei e marcamos consulta',
    'nao_encontrada' => 'Não encontrei a pessoa',
];

// Registro de visita (vem do formulário ou da fila offline, em JSON)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $gid = (int) ($_POST['gestante_id'] ?? 0);
    $resultado = $_POST['resultado'] ?? '';
    $motivo = $_POST['motivo'] ?? '';
    $obs = mb_substr(trim((string) ($_POST['observacao'] ?? '')), 0, 200);
    $quando = $_POST['registrado_em'] ?? '';
    if (!csrf_ok()) { http_response_code(403); exit(json_encode(['ok' => false, 'erro' => 'Sessão expirada. Entre de novo para enviar.'])); }
    $g = gestantes_visiveis($pdo, $u, $gid)[0] ?? null;
    if (!$g || !isset(RESULTADOS_VISITA[$resultado]) || ($motivo !== '' && !isset(MOTIVOS[$motivo]))) {
        http_response_code(422); exit(json_encode(['ok' => false, 'erro' => 'Dados inválidos.']));
    }
    $offline = preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $quando) ? ' (registrada sem internet em ' . date('d/m H\hi', strtotime($quando)) . ')' : '';
    $pdo->prepare('INSERT INTO contatos_busca_ativa (gestante_id, usuario_id, tipo, resultado, motivo_relatado, observacao) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$gid, $u['id'], 'visita', $resultado, $motivo ?: null, mb_substr($obs . $offline, 0, 255)]);
    if ($resultado !== 'nao_encontrada') {
        $pdo->prepare('UPDATE pedidos_retorno SET atendido = TRUE WHERE gestante_id = ? AND atendido = FALSE')->execute([$gid]);
    }
    registrar_acesso($pdo, (int) $u['id'], $gid, 'registrou visita pela rota do dia');
    exit(json_encode(['ok' => true]));
}

$st = $pdo->prepare('SELECT * FROM unidades WHERE id = ?');
$st->execute([$u['unidade_id']]);
$unidade = $st->fetch();
$indigena = $unidade['tipo'] === 'DSEI';

$rota = [];
foreach (gestantes_visiveis($pdo, $u) as $g) {
    $i = calcular_indice($pdo, $g);
    if ($i['busca_ativa']) $rota[] = $g + ['indice' => $i];
}
// Puerpério: visita da primeira semana (ou falta na consulta do puerpério) entra na rota com prioridade
foreach (puerperas_visiveis($pdo, $u) as $p) {
    $sp = situacao_puerperio($pdo, $p);
    if (!$sp['na_rota']) continue;
    $rota[] = $p + ['puerperio' => $sp, 'indice' => ['pontos' => 5, 'faixa' => 'prioridade', 'conta' => array_map(fn($t) => [$t, 0], $sp['pendencias']),
        'alerta' => null, 'sem_consulta' => false, 'nao_confirmou' => false, 'proxima' => null]];
}
usort($rota, fn($a, $b) => [$b['indice']['pontos'], $a['bairro'], $a['endereco']] <=> [$a['indice']['pontos'], $b['bairro'], $b['endereco']]);
$livres = array_slice(horarios_livres($pdo, (int) $u['unidade_id']), 0, 3);

// O que levar ou oferecer, conforme os sinais de cada pessoa
function o_que_levar_visita(array $g, array $livres, bool $indigena): array {
    $i = $g['indice']; $itens = [];
    if (!empty($g['puerperio'])) {
        return [
            'Caderneta da Criança: conferir teste do pezinho (3º ao 5º dia) e vacinas BCG e hepatite B',
            'Perguntar se o bebê já tem certidão de nascimento; se não, explicar o registro no cartório com a DNV (gratuito)',
            'Observar e apoiar a amamentação',
            'Perguntar sobre sinais de alerta: febre, sangramento forte, dor, tristeza que não passa',
            'Confirmar a consulta do puerpério (' . $g['puerperio']['txt_consulta'] . ')',
        ];
    }
    if ($i['alerta']) $itens[] = 'Sinal de alerta relatado: ligue antes de sair e, se for o caso, oriente procurar atendimento ou o 192 na hora';
    if ($i['sem_consulta'] && $livres) $itens[] = 'Horários livres para marcar na hora: ' . implode(', ', array_map(fn($h) => dia_semana($h) . ' ' . (new DateTime($h))->format('d/m H\hi'), $livres));
    if ($i['nao_confirmou']) $itens[] = 'Confirmar presença na próxima consulta (' . data_br($i['proxima'], true) . ')';
    foreach ($i['conta'] as [$txt]) {
        if ($txt === 'Dificuldade de transporte') $itens[] = $indigena ? 'Informações do transporte pelo DSEI e da CASAI' : 'Informações do transporte sanitário do município';
        if (strpos($txt, 'Fora do ritmo') === 0) $itens[] = 'Conferir a Caderneta da Gestante e os exames pendentes';
    }
    $itens[] = 'Lembrar de levar a Caderneta da Gestante e o Cartão do SUS na consulta';
    return array_values(array_unique($itens));
}

registrar_acesso($pdo, (int) $u['id'], null, 'viu a rota do dia');
$titulo = 'Rota do dia';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<div class="cabecalho-pagina">
  <div>
    <h1>Rota do dia</h1>
    <div class="meta">
      <span><strong><?= e($unidade['nome']) ?></strong></span>
      <span><?= $u['perfil'] === 'agente' ? 'Microárea ' . e($u['microarea']) : 'Todas as microáreas' ?></span>
      <span><?= count($rota) ?> visita(s) sugerida(s)</span>
    </div>
  </div>
  <span class="etiqueta" id="estado-rede" aria-live="polite">Conectado</span>
</div>

<p class="info">Abra esta página com internet antes de sair: ela fica salva no celular. Sem sinal, as visitas registradas ficam guardadas
  e são enviadas sozinhas quando a conexão voltar. Ordem: maior prioridade primeiro e, depois, por bairro.</p>
<p class="aviso" id="pendentes" hidden></p>

<?php if (!$rota): ?><div class="cartao"><p>Nenhuma visita sugerida hoje.</p></div><?php endif; ?>

<ol class="rota">
<?php foreach ($rota as $n => $g): $i = $g['indice']; ?>
  <li class="cartao parada" id="p<?= (int) $g['id'] ?>">
    <div class="parada-topo">
      <span class="parada-num"><?= $n + 1 ?></span>
      <div>
        <h2><a href="gestante.php?id=<?= (int) $g['id'] ?>"><?= e(nome_gestante($g)) ?></a></h2>
        <p class="rotulo"><?= e($g['endereco']) ?>, <?= e($g['bairro']) ?> · <?= $g['telefone'] ? e($g['telefone']) : 'Sem telefone' ?></p>
      </div>
      <?php if (!empty($g['puerperio'])): ?><span class="etiqueta broto">Puerpério · <?= $g['puerperio']['dias'] ?> dia(s)</span>
      <?php else: ?><span class="etiqueta <?= $i['faixa'] ?>"><?= rotulo_faixa($i['faixa']) ?> · <?= $i['pontos'] ?></span><?php endif; ?>
    </div>
    <p><strong>Por que visitar:</strong> <?= e(implode('; ', array_column($i['conta'], 0))) ?>.</p>
    <p><strong>O que levar ou oferecer:</strong></p>
    <ul><?php foreach (o_que_levar_visita($g, $livres, $indigena) as $item): ?><li><?= e($item) ?></li><?php endforeach; ?></ul>
    <form class="visita" data-gestante="<?= (int) $g['id'] ?>">
      <div class="grade">
        <div><label for="r<?= (int) $g['id'] ?>">Resultado da visita</label>
          <select id="r<?= (int) $g['id'] ?>" name="resultado" required><option value="">Selecione</option>
            <?php foreach (RESULTADOS_VISITA as $v => $t): ?><option value="<?= $v ?>"><?= $t ?></option><?php endforeach; ?></select></div>
        <div><label for="m<?= (int) $g['id'] ?>">Motivo relatado</label>
          <select id="m<?= (int) $g['id'] ?>" name="motivo"><option value="">Não informado</option>
            <?php foreach (MOTIVOS as $v => $t): ?><option value="<?= $v ?>"><?= e($t) ?></option><?php endforeach; ?></select></div>
      </div>
      <input type="text" name="observacao" maxlength="200" placeholder="Observação (sem informações clínicas)" aria-label="Observação">
      <button class="botao pequeno" type="submit">Registrar visita</button>
      <span class="parada-status" aria-live="polite"></span>
    </form>
  </li>
<?php endforeach; ?>
</ol>

<script>
(function () {
  var CSRF = <?= json_encode(csrf_token()) ?>;
  var CHAVE = 'rota-pendentes-<?= (int) $u['id'] ?>';
  var fila = function () { try { return JSON.parse(localStorage.getItem(CHAVE) || '[]'); } catch (e) { return []; } };
  var salvar = function (f) { try { localStorage.setItem(CHAVE, JSON.stringify(f)); } catch (e) {} };
  var agoraLocal = function () { var d = new Date(); return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16); };
  var aviso = document.getElementById('pendentes');
  var rede = document.getElementById('estado-rede');

  function atualizar() {
    var n = fila().length;
    aviso.hidden = !n;
    aviso.textContent = n + (n === 1 ? ' visita registrada sem internet aguarda envio.' : ' visitas registradas sem internet aguardam envio.');
    rede.textContent = navigator.onLine ? 'Conectado' : 'Sem internet';
    rede.className = 'etiqueta ' + (navigator.onLine ? 'ok' : 'atencao');
  }
  function enviar(item) {
    var dados = new FormData();
    Object.keys(item).forEach(function (k) { dados.append(k, item[k]); });
    dados.append('csrf', CSRF);
    return fetch('rota.php', { method: 'POST', body: dados, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { if (!j.ok) throw new Error(j.erro || 'erro'); }); });
  }
  function sincronizar() {
    if (!navigator.onLine) return atualizar();
    var f = fila(); if (!f.length) return atualizar();
    var restantes = [];
    f.reduce(function (p, item) {
      return p.then(function () { return enviar(item).catch(function () { restantes.push(item); }); });
    }, Promise.resolve()).then(function () { salvar(restantes); atualizar(); });
  }
  document.querySelectorAll('form.visita').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var item = { gestante_id: form.dataset.gestante, resultado: form.resultado.value, motivo: form.motivo.value,
                   observacao: form.observacao.value, registrado_em: agoraLocal() };
      var status = form.querySelector('.parada-status');
      var guardar = function () { var f = fila(); f.push(item); salvar(f); status.textContent = 'Guardada no celular. Será enviada quando houver internet.'; atualizar(); };
      if (!navigator.onLine) return guardar();
      item.registrado_em = '';
      enviar(item).then(function () { status.textContent = 'Visita registrada.'; form.closest('.parada').classList.add('feita'); })
        .catch(function () { item.registrado_em = agoraLocal(); guardar(); });
    });
  });
  window.addEventListener('online', sincronizar);
  window.addEventListener('offline', atualizar);
  sincronizar();
  if ('serviceWorker' in navigator) { navigator.serviceWorker.register('../sw.js?v=3').catch(function () {}); }
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
