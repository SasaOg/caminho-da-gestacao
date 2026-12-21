<?php
// Ficha da pessoa gestante vista pela equipe + registro de contato da busca ativa.
// Agente vê o mínimo para a busca ativa; enfermagem vê também a parte clínica (LGPD).
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/indice.php';
require_once __DIR__ . '/../includes/consultas.php';
$u = exigir_perfil(['agente', 'enfermagem']);
$clinico = $u['perfil'] === 'enfermagem';

$id = (int) ($_GET['id'] ?? 0);
$g = gestantes_visiveis($pdo, $u, $id)[0] ?? null;
if (!$g) { http_response_code(404); exit('Pessoa gestante não encontrada na sua área.'); }

$st = $pdo->prepare('SELECT * FROM unidades WHERE id = ?');
$st->execute([$g['unidade_id']]);
$unidade = $st->fetch();
$indigena = $unidade['tipo'] === 'DSEI';

const TIPOS_CONTATO = ['ligacao' => 'Ligação', 'visita' => 'Visita', 'whatsapp' => 'WhatsApp'];
const RESULTADOS = [
    'contato_feito'  => 'Conversei com a pessoa',
    'nao_encontrada' => 'Não consegui falar / não encontrei',
    'reagendou'      => 'Conversei e a consulta foi marcada',
];

// Registrar contato
$erro = '';
$registrado = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = $_POST['tipo'] ?? '';
    $resultado = $_POST['resultado'] ?? '';
    $motivo = $_POST['motivo'] ?? '';
    $obs = trim($_POST['observacao'] ?? '');
    if (!csrf_ok()) {
        $erro = 'Sua sessão expirou. Tente de novo.';
    } elseif (!isset(TIPOS_CONTATO[$tipo], RESULTADOS[$resultado])) {
        $erro = 'Escolha como foi o contato e o resultado.';
    } elseif ($motivo !== '' && !isset(MOTIVOS[$motivo])) {
        $erro = 'Motivo inválido.';
    } else {
        $pdo->prepare(
            'INSERT INTO contatos_busca_ativa (gestante_id, usuario_id, tipo, resultado, motivo_relatado, observacao) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$g['id'], $u['id'], $tipo, $resultado, $motivo ?: null, mb_substr($obs, 0, 255)]);
        registrar_acesso($pdo, (int) $u['id'], (int) $g['id'], 'registrou contato de busca ativa');
        header('Location: gestante.php?id=' . $g['id'] . '&registrado=1' . ($motivo ? '&motivo=' . $motivo : ''));
        exit;
    }
}

$indice = calcular_indice($pdo, $g);

$st = $pdo->prepare('SELECT * FROM consultas WHERE gestante_id = ? ORDER BY data_hora');
$st->execute([$g['id']]);
$consultas = $st->fetchAll();

$st = $pdo->prepare(
    'SELECT c.*, us.nome AS profissional FROM contatos_busca_ativa c JOIN usuarios us ON us.id = c.usuario_id
     WHERE c.gestante_id = ? ORDER BY c.criado_em DESC'
);
$st->execute([$g['id']]);
$contatos = $st->fetchAll();

$exames = [];
if ($clinico) {
    $st = $pdo->prepare('SELECT * FROM exames WHERE gestante_id = ? ORDER BY semana_inicio');
    $st->execute([$g['id']]);
    $exames = $st->fetchAll();
}

registrar_acesso($pdo, (int) $u['id'], (int) $g['id'], $clinico ? 'viu ficha completa' : 'viu ficha de busca ativa');

$status_txt = [
    'realizada' => ['ok', 'Realizada'], 'confirmada' => ['ok', 'Confirmada'], 'agendada' => ['atencao', 'Sem confirmação'],
    'falta' => ['prioridade', 'Faltou'], 'reagendada' => ['neutra', 'Reagendada'], 'cancelada' => ['neutra', 'Cancelada'],
];
$semanas = semanas_gestacao($g['dum']);

$titulo = nome_gestante($g);
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<p><a href="index.php">← Voltar ao painel</a></p>
<h1><?= e(nome_gestante($g)) ?></h1>
<p class="subtitulo">
  <?php if ($g['nome_social']): ?>Nome social · <?php endif; ?>
  <?= idade($g['data_nascimento']) ?> anos · <?= $semanas ?> semanas · <?= (int) $g['feitas'] ?> consulta(s) feita(s)
</p>

<?php if (isset($_GET['registrado'])): ?>
  <p class="sucesso">Contato registrado. Obrigada por cuidar!</p>
  <?php if (!empty($_GET['motivo'])): ?>
    <p class="rotulo">Apoios que você pode compartilhar com <?= e(nome_gestante($g)) ?>:</p>
    <?= card_apoio($_GET['motivo'], $indigena) ?>
  <?php endif; ?>
<?php endif; ?>

<div class="grade">
  <div class="cartao">
    <h2 style="margin-top:0">Índice de atenção</h2>
    <span class="etiqueta <?= $indice['faixa'] ?>"><?= rotulo_faixa($indice['faixa']) ?> · <?= $indice['pontos'] ?> de 5</span>
    <div class="motivos">
      <?= $indice['sem_consulta'] ? '<span class="chip">Sem consulta marcada</span>' : '' ?>
      <?php foreach ($indice['motivos'] as $m): ?><span class="chip"><?= e($m) ?></span><?php endforeach; ?>
      <?php if (!$indice['motivos'] && !$indice['sem_consulta']): ?><span class="rotulo">Nenhum sinal de alerta.</span><?php endif; ?>
    </div>
    <p class="rotulo" style="margin-bottom:0">O índice serve só para oferecer contato e apoio.</p>
  </div>

  <div class="cartao">
    <h2 style="margin-top:0">Contato</h2>
    <p style="margin:0">📞 <?= e($g['telefone'] ?: 'Sem telefone — contato pela equipe do território') ?></p>
    <p style="margin:4px 0">📍 <?= e($g['endereco']) ?> — <?= e($g['bairro']) ?> (<?= e($g['microarea']) ?>)</p>
    <p style="margin:0">Próxima consulta: <strong><?= data_br($indice['proxima'], true) ?></strong></p>
    <?php if (isset(TEXTO_APOIO_SOCIAL[$g['sinal_apoio_social']])): ?>
      <p class="aviso" style="margin:10px 0 0">🤝 <?= e(TEXTO_APOIO_SOCIAL[$g['sinal_apoio_social']]) ?></p>
    <?php endif; ?>
  </div>
</div>

<div class="cartao">
  <h2 style="margin-top:0">Registrar contato</h2>
  <?php if ($erro): ?><p class="erro"><?= e($erro) ?></p><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="grade">
      <div>
        <label for="tipo">Como foi</label>
        <select id="tipo" name="tipo" required>
          <option value="">Escolha…</option>
          <?php foreach (TIPOS_CONTATO as $v => $t): ?><option value="<?= $v ?>"><?= $t ?></option><?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="resultado">Resultado</label>
        <select id="resultado" name="resultado" required>
          <option value="">Escolha…</option>
          <?php foreach (RESULTADOS as $v => $t): ?><option value="<?= $v ?>"><?= $t ?></option><?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="motivo">Motivo relatado <small class="rotulo">(se houver)</small></label>
        <select id="motivo" name="motivo">
          <option value="">Nenhum / não informou</option>
          <?php foreach (MOTIVOS as $v => $t): ?><option value="<?= $v ?>"><?= e($t) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <label for="observacao">Observação curta</label>
    <input type="text" id="observacao" name="observacao" maxlength="255"
           placeholder="Ex.: mora longe do ponto de ônibus; prefere ligação à tarde">
    <p class="rotulo">Não escreva sintomas nem informações clínicas aqui.</p>
    <button class="botao" type="submit">Registrar contato</button>
  </form>
</div>

<?php if ($contatos): ?>
<h2>Contatos anteriores</h2>
<ul class="itens cartao">
  <?php foreach ($contatos as $c): ?>
    <li>
      <span><strong><?= data_br($c['criado_em'], true) ?></strong> · <?= TIPOS_CONTATO[$c['tipo']] ?> por <?= e($c['profissional']) ?><br>
        <?= e(RESULTADOS[$c['resultado']]) ?><?= $c['motivo_relatado'] ? ' · motivo: ' . e(TEXTO_MOTIVO_CURTO[$c['motivo_relatado']]) : '' ?>
        <?= $c['observacao'] ? '<br><span class="rotulo">' . e($c['observacao']) . '</span>' : '' ?></span>
    </li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>

<h2>Consultas</h2>
<ul class="itens cartao">
  <?php foreach ($consultas as $c): [$cls, $txt] = $status_txt[$c['status']]; ?>
    <li><span><?= (int) $c['numero'] ?>ª — <?= data_br($c['data_hora'], true) ?>
        <?= $c['motivo_reagendamento'] ? '<small class="rotulo">· motivo: ' . e(TEXTO_MOTIVO_CURTO[$c['motivo_reagendamento']]) . '</small>' : '' ?></span>
        <span class="etiqueta <?= $cls ?>"><?= $txt ?></span></li>
  <?php endforeach; ?>
</ul>

<?php if ($clinico): ?>
  <h2>Exames <small class="rotulo">(visível só para enfermagem/medicina)</small></h2>
  <ul class="itens cartao">
    <?php foreach ($exames as $ex):
        $atrasado = $ex['status'] === 'pendente' && $semanas > $ex['semana_fim'];
        $agora = $ex['status'] === 'pendente' && $semanas >= $ex['semana_inicio'] && !$atrasado; ?>
      <li><span><?= e($ex['nome']) ?> <small class="rotulo">(semanas <?= (int) $ex['semana_inicio'] ?>–<?= (int) $ex['semana_fim'] ?>)</small></span>
        <span class="etiqueta <?= $ex['status'] === 'realizado' ? 'ok' : ($atrasado ? 'prioridade' : ($agora ? 'atencao' : 'neutra')) ?>">
          <?= $ex['status'] === 'realizado' ? 'Feito' : ($atrasado ? 'Atrasado' : ($agora ? 'Na janela' : 'Mais para frente')) ?></span></li>
    <?php endforeach; ?>
  </ul>
  <div class="cartao">
    <h2 style="margin-top:0">Dados para equidade <small class="rotulo">(autodeclarados)</small></h2>
    <?php
      $racas = ['branca' => 'Branca', 'preta' => 'Preta', 'parda' => 'Parda', 'amarela' => 'Amarela', 'indigena' => 'Indígena'];
      $escol = ['fundamental' => 'Ensino fundamental', 'medio' => 'Ensino médio', 'superior' => 'Ensino superior'];
    ?>
    <p style="margin:0">Raça/cor: <?= e($racas[$g['raca_cor']] ?? '—') ?> · Escolaridade: <?= e($escol[$g['escolaridade']] ?? '—') ?>
      <?= $g['identidade_genero'] ? ' · Identidade de gênero: ' . e($g['identidade_genero']) : '' ?></p>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
