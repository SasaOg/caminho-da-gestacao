<?php
// Conceito: o módulo Caminho da Gestação dentro do aplicativo de saúde que a pessoa já usa.
// Tela de celular pública (só contas de teste), mostrada dentro da moldura de demo/app.php.
// O que se faz aqui atualiza o sistema, como no simulador do WhatsApp.
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lembretes.php';
require_once __DIR__ . '/../includes/marca.php';
require_once __DIR__ . '/../includes/puerperio.php';

$gid = (int) ($_GET['g'] ?? 0);
$g = gestante_para_bot($pdo, $gid);
if (!$g) { http_response_code(404); exit('Pessoa não encontrada.'); }
$tela = in_array($_GET['tela'] ?? '', ['inicio', 'modulo', 'agenda'], true) ? $_GET['tela'] : 'inicio';
$indigena = $g['unidade_tipo'] === 'DSEI';
$un = unidade_contato($pdo, (int) $g['unidade_id']);
$url = fn(string $t, string $extra = '') => 'celular.php?g=' . $gid . '&tela=' . $t . $extra;

$proxima = proxima_consulta($pdo, $gid);
$falta = $proxima ? null : falta_sem_remarcar($pdo, $gid);
$modo = $proxima ? 'reagendar' : ($falta ? 'remarcar' : 'marcar');

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    if (!csrf_ok()) {
        $erro = 'A página ficou aberta muito tempo. Tente de novo.';
    } elseif ($acao === 'confirmar') {
        if ($proxima && $proxima['status'] === 'agendada') {
            $pdo->prepare("UPDATE consultas SET status = 'confirmada' WHERE id = ? AND gestante_id = ?")->execute([$proxima['id'], $gid]);
            registrar_acesso($pdo, (int) $g['usuario_id'], $gid, 'confirmou consulta pelo app');
        }
        header('Location: ' . $url('modulo', '&ok=confirmada'));
        exit;
    } elseif ($acao === 'agendar') {
        $motivo = (string) ($_POST['motivo'] ?? '');
        $horario = (string) ($_POST['horario'] ?? '');
        if ($modo !== 'marcar' && !isset(MOTIVOS[$motivo])) {
            $erro = 'Escolha o motivo. Ele ajuda a sua equipe a entender o que pode melhorar.';
        } elseif (!in_array($horario, horarios_livres($pdo, (int) $g['unidade_id']), true)) {
            $erro = 'Esse horário não está mais livre. Escolha outro.';
        } else {
            $erro = $proxima ? reagendar_consulta($pdo, $proxima, $motivo, $horario)
                             : marcar_consulta($pdo, $gid, $motivo ?: null, $horario);
            if (!$erro) {
                registrar_acesso($pdo, (int) $g['usuario_id'], $gid, ($proxima ? 'reagendou' : 'marcou') . ' consulta pelo app');
                header('Location: ' . $url('modulo', '&ok=' . ($proxima ? 'reagendada' : 'marcada') . ($motivo ? '&motivo=' . $motivo : '')));
                exit;
            }
        }
        $tela = 'agenda';
    }
}

$nome = primeiro_nome($g['nome'], $g['nome_social']);
$semanas = semanas_gestacao($g['dum']);
$dpp = (new DateTime($g['dum']))->modify('+280 days')->format('Y-m-d');
$trimestre_atual = $semanas <= 13 ? 1 : ($semanas <= 27 ? 2 : 3);
$st = $pdo->prepare("SELECT COUNT(*) FROM consultas WHERE gestante_id = ? AND status = 'realizada'");
$st->execute([$gid]);
$feitas = (int) $st->fetchColumn();

// Ícones simples (traço) para os serviços do app
function icone_servico(string $nome): string {
    $p = [
        'vacina'   => '<path d="M14 4l6 6M17 7l-9 9-3 1 1-3 9-9M9 12l3 3M4 20l2-2"/>',
        'exame'    => '<path d="M9 3h6v4l4 11a2 2 0 0 1-2 3H7a2 2 0 0 1-2-3L9 7z"/><path d="M8 14h8"/>',
        'remedio'  => '<rect x="3" y="9" width="18" height="7" rx="3.5"/><path d="M12 9v7"/>',
        'caderneta'=> '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3z"/><path d="M9 8h6M9 12h6"/>',
        'inicio'   => '<path d="M4 11l8-7 8 7v9h-5v-6H9v6H4z"/>',
        'busca'    => '<circle cx="11" cy="11" r="6"/><path d="M20 20l-4.5-4.5"/>',
        'perfil'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/>',
    ][$nome] ?? '';
    return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

$mensagens_ok = [
    'confirmada' => 'Presença confirmada. A sua equipe já sabe que você vai.',
    'reagendada' => 'Consulta reagendada e confirmada. O horário antigo ficou livre para outra pessoa.',
    'marcada'    => 'Consulta marcada e confirmada. A sua equipe já foi avisada.',
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Caminho da Gestação no app</title>
<link rel="preload" href="../assets/fonts/lexend-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="../assets/style.css?v=17">
<link rel="stylesheet" href="../assets/celular.css?v=2">
</head>
<body class="cel perfil-gestante">

<?php if ($tela === 'inicio'): ?>
  <header class="cel-app-topo">
    <span class="cel-app-nome">Meu SUS Digital</span>
    <span class="cel-perfil"><?= icone_servico('perfil') ?></span>
  </header>
  <main class="cel-corpo">
    <p class="cel-ola">Olá, <?= e($nome) ?></p>

    <a class="cel-aviso" href="<?= e($url('modulo')) ?>">
      <span class="cel-aviso-marca"><?= logo_svg(28) ?></span>
      <span>
        <?php if ($g['situacao'] === 'puerperio'): ?>
          <strong>Cuidados depois do parto</strong><br><?= $proxima ? 'Consulta do puerpério: ' . dia_semana($proxima['data_hora']) . ', ' . data_br($proxima['data_hora'], true) : 'Veja as orientações para você e o bebê' ?>
        <?php elseif ($g['situacao'] !== 'acompanhamento'): ?>
          <strong>Acompanhamento encerrado</strong><br>Os lembretes estão pausados
        <?php elseif ($proxima && $proxima['status'] === 'agendada'): ?>
          <strong>Confirme a sua consulta</strong><br>Pré-natal em <?= dia_semana($proxima['data_hora']) ?>, <?= data_br($proxima['data_hora'], true) ?>
        <?php elseif ($proxima): ?>
          <strong>Próxima consulta confirmada</strong><br><?= dia_semana($proxima['data_hora']) ?>, <?= data_br($proxima['data_hora'], true) ?>
        <?php elseif ($falta): ?>
          <strong>Vamos marcar de novo?</strong><br>Você não foi à consulta de <?= data_br($falta['data_hora']) ?>
        <?php else: ?>
          <strong>Marque a sua próxima consulta</strong><br>É rápido, direto por aqui
        <?php endif; ?>
      </span>
    </a>

    <h2 class="cel-secao">Serviços</h2>
    <a class="cel-modulo" href="<?= e($url('modulo')) ?>">
      <?= logo_svg(40) ?>
      <span><strong>Caminho da Gestação</strong><br><span class="rotulo">Consultas do pré-natal, lembretes e reagendamento</span></span>
      <span class="cel-novo">Novo</span>
    </a>
    <div class="cel-servicos">
      <?php foreach (['vacina' => 'Vacinas', 'exame' => 'Exames', 'remedio' => 'Medicamentos', 'caderneta' => 'Caderneta da Gestante'] as $ic => $rot): ?>
        <button type="button" class="cel-servico" data-fora><?= icone_servico($ic) ?><span><?= e($rot) ?></span></button>
      <?php endforeach; ?>
    </div>
  </main>
  <nav class="cel-nav" aria-label="Menu do aplicativo">
    <span class="ativo"><?= icone_servico('inicio') ?>Início</span>
    <span><?= icone_servico('busca') ?>Buscar</span>
    <span><?= icone_servico('perfil') ?>Perfil</span>
  </nav>
  <div class="cel-toast" id="toast" role="status" hidden>Esta área é do aplicativo e não faz parte do protótipo.</div>

<?php elseif ($tela === 'modulo'): ?>
  <header class="cel-barra">
    <a href="<?= e($url('inicio')) ?>" aria-label="Voltar para o início do aplicativo">‹</a>
    <span class="cel-barra-titulo"><?= logo_svg(26) ?> Caminho da Gestação</span>
  </header>
  <main class="cel-corpo">
    <?php $ok = $_GET['ok'] ?? ''; if (isset($mensagens_ok[$ok])): ?>
      <p class="sucesso"><?= e($mensagens_ok[$ok]) ?></p>
      <?= card_apoio($_GET['motivo'] ?? '', $indigena, false, $un) ?>
    <?php endif; ?>

    <?php if ($g['situacao'] === 'puerperio'): $sp = situacao_puerperio($pdo, $g); ?>
      <div class="cel-puerperio"><?= icone_estagio(4, 44) ?><div><strong>Depois do parto</strong><br><span class="rotulo">Seu bebê nasceu há <?= $sp['dias'] ?> dia(s). Puerpério: até 42 dias de cuidado com você.</span></div></div>
      <div class="cartao">
        <h2 class="cel-h2">Consulta do puerpério</h2>
        <?php if ($proxima): ?>
          <p><strong><?= dia_semana($proxima['data_hora']) ?>, <?= data_br($proxima['data_hora'], true) ?></strong><br><?= e($g['unidade_nome']) ?></p>
          <?php if ($proxima['status'] === 'agendada'): ?>
            <span class="etiqueta atencao">Aguardando sua confirmação</span>
            <form method="post" action="<?= e($url('modulo')) ?>"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="acao" value="confirmar">
              <button class="botao largo" type="submit">Vou comparecer</button></form>
          <?php else: ?><span class="etiqueta ok">Confirmada</span><?php endif; ?>
          <a class="botao secundario largo" href="<?= e($url('agenda')) ?>">Preciso reagendar</a>
        <?php elseif ($sp['consulta'] && $sp['consulta']['status'] === 'realizada'): ?>
          <p>Feita em <?= data_br($sp['consulta']['data_hora']) ?>.</p>
        <?php else: ?>
          <p class="aviso">Você ainda não tem a consulta do puerpério marcada.</p>
          <a class="botao largo" href="<?= e($url('agenda')) ?>">Marcar consulta</a>
        <?php endif; ?>
        <p class="rotulo" style="margin:10px 0 0">Visita do agente de saúde: <?= $sp['visita'] ? 'feita em ' . data_br($sp['visita']) : 'na primeira semana depois do parto' ?>.</p>
      </div>
      <?php if ($proxima): ?><?= card_o_que_levar_puerperio(substr($proxima['data_hora'], 0, 10) === date('Y-m-d')) ?><?php endif; ?>
      <?= card_documentos_bebe() ?>
      <?= card_orientacoes_puerperio() ?>
      <?= card_contato_unidade($un) ?>
    <?php elseif ($g['situacao'] !== 'acompanhamento'): ?>
      <div class="cartao"><h2 class="cel-h2">Acompanhamento encerrado</h2>
        <p>O seu acompanhamento do pré-natal nesta unidade foi encerrado pela equipe, e os lembretes foram pausados. Se tiver dúvidas, fale com a sua unidade.</p></div>
      <?= card_contato_unidade($un) ?>
    <?php else: ?>
    <div class="cel-resumo">
      <div><strong><?= $semanas ?></strong><span>semanas</span></div>
      <div><strong><?= $feitas ?> de 7</strong><span>consultas feitas</span></div>
      <div><strong><?= (new DateTime($dpp))->format('d/m') ?></strong><span>data prevista do parto</span></div>
    </div>

    <div class="cartao">
      <h2 class="cel-h2">Próxima consulta</h2>
      <?php if ($proxima): ?>
        <p><strong><?= dia_semana($proxima['data_hora']) ?>, <?= data_br($proxima['data_hora'], true) ?></strong><br><?= e($g['unidade_nome']) ?></p>
        <?php if ($proxima['status'] === 'agendada'): ?>
          <span class="etiqueta atencao">Aguardando sua confirmação</span>
          <form method="post" action="<?= e($url('modulo')) ?>">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="acao" value="confirmar">
            <button class="botao largo" type="submit">Vou comparecer</button>
          </form>
        <?php else: ?>
          <span class="etiqueta ok">Confirmada</span>
        <?php endif; ?>
        <a class="botao secundario largo" href="<?= e($url('agenda')) ?>">Preciso reagendar</a>
      <?php else: ?>
        <p class="aviso"><?= $falta ? 'Você não foi à consulta de ' . data_br($falta['data_hora']) . '. Tudo bem, vamos marcar de novo.' : 'Você não tem consulta marcada.' ?></p>
        <a class="botao largo" href="<?= e($url('agenda')) ?>">Marcar consulta</a>
      <?php endif; ?>
    </div>

    <h2 class="cel-secao">Seu caminho</h2>
    <ol class="cel-caminho">
      <?php foreach ([1 => ['1º trimestre', 'até 13 semanas'], 2 => ['2º trimestre', '14 a 27 semanas'], 3 => ['3º trimestre', '28 semanas até o parto']] as $t => [$nt, $fx]):
          $estado = $t < $trimestre_atual ? 'passado' : ($t === $trimestre_atual ? 'atual' : 'futuro'); ?>
        <li class="<?= $estado ?>">
          <?= icone_estagio($t, 34) ?>
          <span><strong><?= $nt ?></strong> <span class="rotulo">· <?= $fx ?></span>
          <?php if ($estado === 'atual'): ?><br><span class="cel-aqui">Você está aqui: semana <?= $semanas ?></span><?php endif; ?></span>
        </li>
      <?php endforeach; ?>
    </ol>

    <p class="cel-caderneta"><?= icone_servico('caderneta') ?> As consultas e exames registrados pela equipe também aparecem na sua Caderneta da Gestante.</p>

    <?php if ($proxima): ?><?= card_o_que_levar(substr($proxima['data_hora'], 0, 10) === date('Y-m-d')) ?><?php endif; ?>

    <?= card_contato_unidade($un) ?>
    <?php endif; ?>

    <p class="cel-nota">Este módulo não substitui a orientação da sua equipe de saúde. Em emergência, ligue 192 (SAMU).</p>
  </main>

<?php else: /* agenda */
    $limite = $modo === 'reagendar' && vezes_reagendada($pdo, $gid, (int) $proxima['numero']) >= LIMITE_REAGENDAMENTOS;
    $livres = horarios_livres($pdo, (int) $g['unidade_id']);
    $titulo_agenda = ['reagendar' => 'Reagendar consulta', 'remarcar' => 'Marcar de novo', 'marcar' => 'Marcar consulta'][$modo]; ?>
  <header class="cel-barra">
    <a href="<?= e($url('modulo')) ?>" aria-label="Voltar">‹</a>
    <span class="cel-barra-titulo"><?= e($titulo_agenda) ?></span>
  </header>
  <main class="cel-corpo">
    <?php if ($erro): ?><p class="erro"><?= e($erro) ?></p><?php endif; ?>
    <?php if ($limite): ?>
      <div class="cartao"><p>Esta consulta já foi reagendada <?= LIMITE_REAGENDAMENTOS ?> vezes. Para combinar um novo horário, fale direto com a sua unidade.</p></div>
      <?= card_contato_unidade($un) ?>
    <?php else: ?>
    <form method="post" action="<?= e($url('agenda')) ?>">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="acao" value="agendar">
      <?php if ($modo !== 'marcar'): ?>
        <fieldset class="opcoes">
          <legend><?= $modo === 'remarcar' ? 'O que aconteceu?' : 'Por que precisa mudar?' ?></legend>
          <?php foreach (MOTIVOS as $valor => $texto): ?>
            <label class="opcao"><input type="radio" name="motivo" value="<?= $valor ?>" required <?= ($_POST['motivo'] ?? '') === $valor ? 'checked' : '' ?>><span><?= e($texto) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
        <?php foreach (['horario', 'transporte', 'trabalho', 'filhos'] as $m): ?>
          <div class="apoio-previa" data-motivo="<?= $m ?>" hidden><?= card_apoio($m, $indigena, false, $un) ?></div>
        <?php endforeach; ?>
      <?php endif; ?>
      <fieldset class="opcoes">
        <legend>Escolha um novo horário</legend>
        <?php if (!$livres): ?><p class="aviso">Não há horários livres nas próximas semanas. Ligue para a sua unidade: <?= e($un['telefone'] ?? '') ?>.</p><?php endif; ?>
        <div class="horarios">
          <?php foreach ($livres as $h): ?>
            <label class="horario"><input type="radio" name="horario" value="<?= e($h) ?>" required <?= ($_POST['horario'] ?? '') === $h ? 'checked' : '' ?>>
              <span><strong><?= dia_semana($h) ?>, <?= (new DateTime($h))->format('d/m') ?></strong><br><?= (new DateTime($h))->format('H\hi') ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <button class="botao largo" type="submit" <?= $livres ? '' : 'disabled' ?>><?= $modo === 'reagendar' ? 'Reagendar' : 'Marcar consulta' ?></button>
      <p class="rotulo" style="margin-top:8px">Ao escolher o horário, a sua presença já fica confirmada.</p>
    </form>
    <?php endif; ?>
  </main>
<?php endif; ?>

<script>
  document.querySelectorAll('input[name=motivo]').forEach(function (r) {
    r.addEventListener('change', function () {
      document.querySelectorAll('.apoio-previa').forEach(function (c) { c.hidden = c.dataset.motivo !== r.value; });
    });
  });
  var marcado = document.querySelector('input[name=motivo]:checked');
  if (marcado) marcado.dispatchEvent(new Event('change'));
  var toast = document.getElementById('toast'), tempo;
  document.querySelectorAll('[data-fora]').forEach(function (b) {
    b.addEventListener('click', function () {
      toast.hidden = false; clearTimeout(tempo);
      tempo = setTimeout(function () { toast.hidden = true; }, 2200);
    });
  });
</script>
</body>
</html>
