<?php
// Confirmar, reagendar ou remarcar (depois de uma falta), sempre com motivo obrigatório ao mudar
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/consultas.php';
$u = exigir_perfil(['gestante']);

$st = $pdo->prepare(
    'SELECT g.*, un.nome AS unidade_nome, un.tipo AS unidade_tipo
     FROM gestantes g JOIN unidades un ON un.id = g.unidade_id WHERE g.usuario_id = ?'
);
$st->execute([$u['id']]);
$g = $st->fetch();
if (!$g) { exit('Cadastro de gestação não encontrado.'); }
$gid = (int) $g['id'];

$proxima = proxima_consulta($pdo, $gid);
$falta   = $proxima ? null : falta_sem_remarcar($pdo, $gid);
// O que esta tela vai fazer: reagendar a próxima, remarcar depois de falta, ou marcar uma nova
$modo = $proxima ? 'reagendar' : ($falta ? 'remarcar' : 'marcar');

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $erro = 'Sua sessão expirou. Tente de novo.';
    } elseif (($_POST['acao'] ?? '') === 'confirmar') {
        // Confirmar presença
        if ($proxima && $proxima['status'] === 'agendada') {
            $pdo->prepare("UPDATE consultas SET status = 'confirmada' WHERE id = ? AND gestante_id = ?")
                ->execute([$proxima['id'], $gid]);
            registrar_acesso($pdo, (int) $u['id'], $gid, 'confirmou consulta');
        }
        header('Location: index.php?ok=confirmada');
        exit;
    } else {
        // Reagendar / remarcar / marcar
        $motivo  = $_POST['motivo'] ?? '';
        $horario = $_POST['horario'] ?? '';
        $livres  = horarios_livres($pdo, (int) $g['unidade_id']);

        if ($modo !== 'marcar' && !isset(MOTIVOS[$motivo])) {
            $erro = 'Escolha o motivo. Ele ajuda a sua equipe a entender o que pode ser melhorado.';
        } elseif (!in_array($horario, $livres, true)) {
            $erro = 'Escolha um dos horários disponíveis.';
        } elseif ($modo === 'reagendar' && vezes_reagendada($pdo, $gid, (int) $proxima['numero']) >= LIMITE_REAGENDAMENTOS) {
            $erro = 'Esta consulta já foi reagendada ' . LIMITE_REAGENDAMENTOS . ' vezes. A sua equipe vai entrar em contato para combinar o melhor horário.';
        } else {
            $pdo->beginTransaction();
            if ($modo === 'reagendar') {
                $numero = (int) $proxima['numero'];
                $pdo->prepare("UPDATE consultas SET status = 'reagendada', motivo_reagendamento = ? WHERE id = ?")
                    ->execute([$motivo, $proxima['id']]);
            } else {
                $numero = numero_proxima($pdo, $gid);
                if ($modo === 'remarcar') {
                    // Guarda o motivo da falta: vira dado para a equipe e para a gestão
                    $pdo->prepare('UPDATE consultas SET motivo_reagendamento = ? WHERE id = ?')
                        ->execute([$motivo, $falta['id']]);
                }
            }
            // Quem escolhe o horário já está confirmando a presença
            $tipo = $modo === 'reagendar' ? ($proxima['tipo'] ?? 'prenatal') : tipo_consulta_nova($pdo, $gid);
            if ($tipo === 'puerperio' && $modo !== 'reagendar') $numero = 1;
            $pdo->prepare("INSERT INTO consultas (gestante_id, numero, tipo, data_hora, status) VALUES (?, ?, ?, ?, 'confirmada')")
                ->execute([$gid, $numero, $tipo, $horario]);
            $pdo->commit();
            registrar_acesso($pdo, (int) $u['id'], $gid, $modo === 'reagendar' ? 'reagendou consulta' : 'marcou consulta');

            header('Location: index.php?ok=' . ($modo === 'reagendar' ? 'reagendada' : 'marcada') . ($motivo ? '&motivo=' . $motivo : ''));
            exit;
        }
    }
}

$limite_atingido = $modo === 'reagendar' && vezes_reagendada($pdo, $gid, (int) $proxima['numero']) >= LIMITE_REAGENDAMENTOS;
$livres = horarios_livres($pdo, (int) $g['unidade_id']);

$titulos = [
    'reagendar' => 'Reagendar consulta',
    'remarcar'  => 'Marcar de novo a sua consulta',
    'marcar'    => 'Marcar consulta',
];
$titulo = $titulos[$modo];
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<p class="migalha"><a href="index.php">Minha gestação</a> › <?= e($titulo) ?></p>
<h1><?= e($titulo) ?></h1>

<?php if ($modo === 'reagendar'): ?>
  <p class="subtitulo">Consulta atual: <?= data_br($proxima['data_hora'], true) ?>, em <?= e($g['unidade_nome']) ?></p>
<?php elseif ($modo === 'remarcar'): ?>
  <p class="subtitulo">Você não foi à consulta de <?= data_br($falta['data_hora'], true) ?>. Tudo bem, vamos marcar de novo.</p>
<?php endif; ?>

<?php if ($erro): ?><p class="erro"><?= e($erro) ?></p><?php endif; ?>

<?php if ($limite_atingido): ?>
  <div class="cartao">
    <p>Esta consulta já foi reagendada <?= LIMITE_REAGENDAMENTOS ?> vezes.</p>
    <p>Para combinar um novo horário, fale direto com a sua unidade.</p>
  </div>
  <?= card_contato_unidade(unidade_contato($pdo, (int) $g['unidade_id'])) ?>
<?php else: ?>
<form method="post" class="cartao" id="form-agenda">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

  <?php if ($modo !== 'marcar'): ?>
    <fieldset class="opcoes">
      <legend><?= $modo === 'remarcar' ? 'O que aconteceu?' : 'Por que precisa mudar?' ?> <small class="rotulo">(obrigatório)</small></legend>
      <?php foreach (MOTIVOS as $valor => $texto): ?>
        <label class="opcao">
          <input type="radio" name="motivo" value="<?= $valor ?>" required <?= ($_POST['motivo'] ?? '') === $valor ? 'checked' : '' ?>>
          <span><?= e($texto) ?></span>
        </label>
      <?php endforeach; ?>
    </fieldset>
    <!-- O card de apoio aparece assim que a pessoa escolhe o motivo -->
    <?php $un_apoio = unidade_contato($pdo, (int) $g['unidade_id']); foreach (['horario', 'transporte', 'trabalho', 'filhos'] as $m): ?>
      <div class="apoio-previa" data-motivo="<?= $m ?>" hidden><?= card_apoio($m, $g['unidade_tipo'] === 'DSEI', false, $un_apoio) ?></div>
    <?php endforeach; ?>
  <?php endif; ?>

  <fieldset class="opcoes">
    <legend>Escolha um novo horário</legend>
    <?php if (!$livres): ?>
      <p class="aviso">Não há horários livres nas próximas semanas. Fale com a sua unidade pelo telefone ou WhatsApp que aparecem em "Minha gestação".</p>
    <?php endif; ?>
    <div class="horarios">
      <?php foreach ($livres as $h): ?>
        <label class="horario">
          <input type="radio" name="horario" value="<?= e($h) ?>" required <?= ($_POST['horario'] ?? '') === $h ? 'checked' : '' ?>>
          <span><strong><?= dia_semana($h) ?>, <?= (new DateTime($h))->format('d/m') ?></strong><br><?= (new DateTime($h))->format('H\hi') ?></span>
        </label>
      <?php endforeach; ?>
    </div>
  </fieldset>

  <button class="botao largo" type="submit" <?= $livres ? '' : 'disabled' ?>>
    <?= $modo === 'reagendar' ? 'Reagendar' : 'Marcar consulta' ?>
  </button>
  <p class="rotulo" style="margin-top:8px">Ao escolher o horário, a sua presença já fica confirmada.</p>
</form>
<?php endif; ?>

<script>
  // Mostra o card de apoio correspondente ao motivo escolhido
  document.querySelectorAll('input[name=motivo]').forEach(function (r) {
    r.addEventListener('change', function () {
      document.querySelectorAll('.apoio-previa').forEach(function (c) {
        c.hidden = c.dataset.motivo !== r.value;
      });
    });
  });
  var marcado = document.querySelector('input[name=motivo]:checked');
  if (marcado) marcado.dispatchEvent(new Event('change'));
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
