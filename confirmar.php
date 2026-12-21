<?php
// Confirmação de presença pelo link do lembrete (sem precisar entrar no site)
require __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/app.php';

$id = (int) ($_GET['c'] ?? 0);
$token = (string) ($_GET['t'] ?? '');
$c = null;
if ($id && hash_equals(token_consulta($pdo, $id), $token)) {
    $st = $pdo->prepare(
        'SELECT c.*, g.usuario_id, us.nome, us.nome_social, un.nome AS unidade_nome
         FROM consultas c JOIN gestantes g ON g.id = c.gestante_id
         JOIN usuarios us ON us.id = g.usuario_id JOIN unidades un ON un.id = g.unidade_id
         WHERE c.id = ?'
    );
    $st->execute([$id]);
    $c = $st->fetch() ?: null;
}

$situacao = 'invalido';
if ($c) {
    if ($c['status'] === 'agendada' && $c['data_hora'] >= date('Y-m-d H:i:s')) {
        // Só confirma com um clique de verdade (POST), para que pré-visualizações de link não confirmem sozinhas
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $pdo->prepare("UPDATE consultas SET status = 'confirmada' WHERE id = ? AND status = 'agendada'")->execute([$id]);
            registrar_acesso($pdo, (int) $c['usuario_id'], (int) $c['gestante_id'], 'confirmou consulta pelo lembrete');
            $situacao = 'confirmou';
        } else {
            $situacao = 'perguntar';
        }
    } elseif ($c['status'] === 'confirmada') {
        $situacao = 'ja_confirmada';
    } else {
        $situacao = 'indisponivel';
    }
}
$nome = $c ? ($c['nome_social'] ?: explode(' ', $c['nome'])[0]) : '';

$titulo = 'Confirmar presença';
require __DIR__ . '/includes/header.php';
?>
<div class="cartao formulario" style="max-width:460px">
<?php if ($situacao === 'perguntar'): ?>
  <h1>Oi, <?= e($nome) ?>!</h1>
  <p>Consulta do pré-natal em <strong><?= data_br($c['data_hora'], true) ?></strong>, em <?= e($c['unidade_nome']) ?>.</p>
  <form method="post">
    <button class="botao largo" type="submit">Vou comparecer</button>
  </form>
  <p style="margin-top:14px">Não vai conseguir? <a href="login.php">Entre para reagendar</a>.</p>
<?php elseif ($situacao === 'confirmou' || $situacao === 'ja_confirmada'): ?>
  <h1>Presença confirmada ✅</h1>
  <p>Obrigada por avisar, <?= e($nome) ?>! A sua equipe já sabe que você vai em <strong><?= data_br($c['data_hora'], true) ?></strong>.</p>
  <p>Se algo mudar, <a href="login.php">entre para reagendar</a>.</p>
<?php elseif ($situacao === 'indisponivel'): ?>
  <h1>Esta consulta mudou</h1>
  <p>Ela foi reagendada, cancelada ou já passou. <a href="login.php">Entre</a> para ver a sua próxima consulta.</p>
<?php else: ?>
  <h1>Link inválido</h1>
  <p>Este link não funciona mais. <a href="login.php">Entre</a> para ver as suas consultas.</p>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
