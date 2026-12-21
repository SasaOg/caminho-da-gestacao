<?php
// Visão da pessoa gestante: "Minha gestação": resumo, próxima consulta e linha do tempo por trimestre
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/consultas.php';
require_once __DIR__ . '/../includes/puerperio.php';
$u = exigir_perfil(['gestante']);

$st = $pdo->prepare(
    'SELECT g.*, un.nome AS unidade_nome, un.tipo AS unidade_tipo, un.municipio, un.uf
     FROM gestantes g JOIN unidades un ON un.id = g.unidade_id
     WHERE g.usuario_id = ?'
);
$st->execute([$u['id']]);
$g = $st->fetch();
if (!$g) { exit('Cadastro de gestação não encontrado.'); }

$semanas = semanas_gestacao($g['dum']);
$dpp = (new DateTime($g['dum']))->modify('+280 days')->format('Y-m-d');   // data prevista do parto
$trimestre_atual = $semanas <= 13 ? 1 : ($semanas <= 27 ? 2 : 3);

$st = $pdo->prepare('SELECT * FROM consultas WHERE gestante_id = ? ORDER BY data_hora');
$st->execute([$g['id']]);
$consultas = $st->fetchAll();

$st = $pdo->prepare('SELECT * FROM exames WHERE gestante_id = ? ORDER BY semana_inicio');
$st->execute([$g['id']]);
$exames = $st->fetchAll();

$feitas = count(array_filter($consultas, fn($c) => $c['status'] === 'realizada'));
$proxima = null;
foreach ($consultas as $c) {
    if (in_array($c['status'], ['agendada', 'confirmada'], true) && $c['data_hora'] >= date('Y-m-d H:i:s')) {
        $proxima = $c;
        break;
    }
}

// Em que trimestre caiu cada consulta (pela semana de gestação na data)
function trimestre_da_data(string $dum, string $data): int {
    $sem = intdiv((new DateTime($dum))->diff(new DateTime(substr($data, 0, 10)))->days, 7);
    return $sem <= 13 ? 1 : ($sem <= 27 ? 2 : 3);
}
function trimestre_do_exame(array $e): int {
    return $e['semana_inicio'] <= 13 ? 1 : ($e['semana_inicio'] <= 27 ? 2 : 3);
}

// Texto e cor de cada consulta
function situacao_consulta(array $c): array {
    $futura = $c['data_hora'] >= date('Y-m-d H:i:s');
    switch ($c['status']) {
        case 'realizada':  return ['ok', 'Realizada'];
        case 'confirmada': return ['ok', 'Confirmada'];
        case 'agendada':   return $futura ? ['atencao', 'Aguardando sua confirmação'] : ['neutra', 'Agendada'];
        case 'falta':      return ['prioridade', 'Não compareceu'];
        case 'reagendada': return ['neutra', 'Reagendada'];
        case 'cancelada':  return ['neutra', 'Cancelada'];
    }
    return ['neutra', $c['status']];
}

// Texto e cor de cada exame, de acordo com a semana atual
function situacao_exame(array $e, int $semanas): array {
    if ($e['status'] === 'realizado') return ['ok', 'Feito'];
    if ($e['status'] === 'agendado')  return ['ok', 'Agendado'];
    if ($semanas < $e['semana_inicio']) return ['neutra', 'Mais para frente'];
    if ($semanas <= $e['semana_fim'])   return ['atencao', 'É a hora de fazer'];
    return ['prioridade', 'Ainda não feito. Fale com a sua equipe'];
}

$nomes_trimestre = [1 => '1º trimestre', 2 => '2º trimestre', 3 => '3º trimestre'];
$faixas = [1 => 'até 13 semanas', 2 => '14 a 27 semanas', 3 => '28 semanas até o parto'];

registrar_acesso($pdo, (int) $u['id'], (int) $g['id'], 'viu a própria gestação');

$titulo = 'Minha gestação';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<h1>Olá, <?= e(nome_exibicao($u)) ?>!</h1>
<p class="subtitulo">Sua unidade: <?= e($g['unidade_nome']) ?>, <?= e($g['municipio']) ?>/<?= e($g['uf']) ?></p>

<?php if ($g['situacao'] === 'puerperio'):
    $sp = situacao_puerperio($pdo, $g);
    $msg_p = ['confirmada' => 'Presença confirmada. Obrigada por avisar!', 'reagendada' => 'Consulta reagendada e confirmada.', 'marcada' => 'Consulta marcada e confirmada.'];
    $ok = $_GET['ok'] ?? '';
    if (isset($msg_p[$ok])): ?><p class="sucesso"><?= e($msg_p[$ok]) ?></p><?php endif; ?>
  <div class="cartao puerperio-boas-vindas">
    <div class="pb-icone"><?= icone_estagio(4, 56) ?></div>
    <div>
      <h2 style="margin:0">Depois do parto</h2>
      <p style="margin:4px 0 0">Seu bebê nasceu há <strong><?= $sp['dias'] ?> dia(s)</strong>. Agora é o puerpério: até 42 dias de cuidado com você,
        com uma visita do agente de saúde em casa e a consulta do puerpério.</p>
    </div>
  </div>
  <div class="cartao">
    <h2 style="margin-top:0">Consulta do puerpério</h2>
    <?php if ($proxima): [$cls, $txt] = situacao_consulta($proxima); ?>
      <p><strong><?= data_br($proxima['data_hora'], true) ?></strong>, em <?= e($g['unidade_nome']) ?></p>
      <span class="etiqueta <?= $cls ?>"><?= $txt ?></span>
      <div class="acoes">
        <?php if ($proxima['status'] === 'agendada'): ?>
          <form method="post" action="consulta.php"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="acao" value="confirmar">
            <button class="botao" type="submit">Vou comparecer</button></form>
        <?php endif; ?>
        <a class="botao secundario" href="consulta.php">Preciso reagendar</a>
      </div>
    <?php elseif ($sp['consulta'] && $sp['consulta']['status'] === 'realizada'): ?>
      <p>Feita em <?= data_br($sp['consulta']['data_hora']) ?>. Se surgir qualquer dúvida, fale com a sua unidade.</p>
    <?php else: ?>
      <p class="aviso">Você ainda não tem a consulta do puerpério marcada.</p>
      <div class="acoes"><a class="botao" href="consulta.php">Marcar consulta</a></div>
    <?php endif; ?>
    <p class="rotulo" style="margin-top:12px">Visita do agente de saúde: <?= $sp['visita'] ? 'feita em ' . data_br($sp['visita']) : 'na primeira semana depois do parto' ?>.</p>
  </div>
  <?php if ($proxima): ?><?= card_o_que_levar_puerperio(substr($proxima['data_hora'], 0, 10) === date('Y-m-d')) ?><?php endif; ?>
  <?= card_documentos_bebe() ?>
  <?= card_orientacoes_puerperio() ?>
  <?= card_contato_unidade(unidade_contato($pdo, (int) $g['unidade_id'])) ?>
  <?php require __DIR__ . '/../includes/footer.php'; exit; ?>
<?php endif; ?>

<?php if ($g['situacao'] !== 'acompanhamento'): ?>
  <div class="cartao">
    <h2 style="margin-top:0">Acompanhamento encerrado</h2>
    <p>O seu acompanhamento do pré-natal nesta unidade foi encerrado pela equipe, e os lembretes foram pausados.
       Se tiver qualquer dúvida, ou se isso não estiver certo, fale com a sua unidade.</p>
  </div>
  <?= card_contato_unidade(unidade_contato($pdo, (int) $g['unidade_id'])) ?>
  <?php require __DIR__ . '/../includes/footer.php'; exit; ?>
<?php endif; ?>

<?php
// Mensagem depois de confirmar / reagendar / marcar
$mensagens = [
    'confirmada' => 'Presença confirmada. Obrigada por avisar! A sua equipe já sabe que você vai.',
    'reagendada' => 'Consulta reagendada e confirmada. O horário antigo ficou livre para outra pessoa.',
    'marcada'    => 'Consulta marcada e confirmada. A sua equipe já foi avisada.',
];
$ok = $_GET['ok'] ?? '';
if (isset($mensagens[$ok])): ?>
  <p class="sucesso"><?= e($mensagens[$ok]) ?></p>
  <?= card_apoio($_GET['motivo'] ?? '', $g['unidade_tipo'] === 'DSEI', false, unidade_contato($pdo, (int) $g['unidade_id'])) ?>
<?php endif; ?>

<div class="grade resumo" style="margin-bottom:16px">
  <div class="cartao"><div class="numero"><?= $semanas ?></div><div class="rotulo">semanas de gestação</div></div>
  <div class="cartao"><div class="numero"><?= $feitas ?> de 7</div><div class="rotulo">consultas mínimas feitas</div></div>
  <div class="cartao"><div class="numero"><?= data_br($dpp) ?></div><div class="rotulo">data prevista do parto</div></div>
</div>

<div class="cartao">
  <h2 style="margin-top:0">Próxima consulta</h2>
  <?php if ($proxima): [$cls, $txt] = situacao_consulta($proxima); ?>
    <p><strong><?= data_br($proxima['data_hora'], true) ?></strong>, em <?= e($g['unidade_nome']) ?></p>
    <span class="etiqueta <?= $cls ?>"><?= $txt ?></span>
    <div class="acoes">
      <?php if ($proxima['status'] === 'agendada'): ?>
        <form method="post" action="consulta.php">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="acao" value="confirmar">
          <button class="botao" type="submit">Vou comparecer</button>
        </form>
      <?php endif; ?>
      <a class="botao secundario" href="consulta.php">Preciso reagendar</a>
    </div>
  <?php else: ?>
    <p class="aviso">Você não tem consulta marcada.</p>
    <div class="acoes"><a class="botao" href="consulta.php">Marcar consulta</a></div>
  <?php endif; ?>
</div>

<?php if ($proxima): ?><?= card_o_que_levar(substr($proxima['data_hora'], 0, 10) === date('Y-m-d')) ?><?php endif; ?>

<?= card_contato_unidade(unidade_contato($pdo, (int) $g['unidade_id'])) ?>

<h2>Seu caminho</h2>
<div class="linha-tempo">
<?php foreach ([1, 2, 3] as $t):
    $cs = array_filter($consultas, fn($c) => trimestre_da_data($g['dum'], $c['data_hora']) === $t);
    $es = array_filter($exames, fn($e) => trimestre_do_exame($e) === $t);
    $estado = $t < $trimestre_atual ? 'passado' : ($t === $trimestre_atual ? 'atual' : 'futuro');
?>
  <section class="etapa <?= $estado ?>">
    <div class="etapa-marca"><?= icone_estagio($t, 40) ?></div>
    <div class="etapa-corpo">
      <h3><?= $nomes_trimestre[$t] ?> <small class="rotulo">· <?= $faixas[$t] ?></small></h3>
      <?php if ($estado === 'atual'): ?>
        <p class="voce-esta-aqui">📍 Você está aqui: semana <?= $semanas ?></p>
      <?php endif; ?>

      <?php if ($cs): ?>
        <h4>Consultas</h4>
        <ul class="itens">
        <?php foreach ($cs as $c): [$cls, $txt] = situacao_consulta($c); ?>
          <li><span><?= (int) $c['numero'] ?>ª consulta · <?= data_br($c['data_hora'], true) ?></span>
              <span class="etiqueta <?= $cls ?>"><?= $txt ?></span></li>
        <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <?php if ($es): ?>
        <h4>Exames</h4>
        <ul class="itens">
        <?php foreach ($es as $e): [$cls, $txt] = situacao_exame($e, $semanas); ?>
          <li><span><?= e($e['nome']) ?> <small class="rotulo">(semanas <?= (int) $e['semana_inicio'] ?> a <?= (int) $e['semana_fim'] ?>)</small></span>
              <span class="etiqueta <?= $cls ?>"><?= $txt ?></span></li>
        <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <?php if (!$cs && !$es): ?><p class="rotulo">Nada marcado ainda para este período.</p><?php endif; ?>
    </div>
  </section>
<?php endforeach; ?>
</div>

<p class="aviso">
  O Ministério da Saúde recomenda começar o pré-natal até a 12ª semana e fazer pelo menos 7 consultas.
  Se algo não parecer bem, procure a sua unidade. Em emergência, ligue 192 (SAMU).
  Este aplicativo não substitui a orientação da sua equipe de saúde.
</p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
