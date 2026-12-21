<?php
// Meus lembretes: a pessoa escolhe por onde quer receber os avisos e se eles devem ser discretos
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/consultas.php';
$u = exigir_perfil(['gestante']);

$st = $pdo->prepare('SELECT g.id, g.telefone, g.canal_lembrete, g.mensagem_discreta FROM gestantes g WHERE g.usuario_id = ?');
$st->execute([$u['id']]);
$g = $st->fetch();
if (!$g) { exit('Cadastro de gestação não encontrado.'); }

const OPCOES_CANAL = [
    'ambos'    => ['WhatsApp e e-mail', 'Recomendado: se uma mensagem não chegar, a outra chega.'],
    'whatsapp' => ['Só WhatsApp', ''],
    'email'    => ['Só e-mail', ''],
    'nenhum'   => ['Não quero receber lembretes', 'A sua equipe pode entrar em contato se você faltar a uma consulta.'],
];

$salvo = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    $canal = $_POST['canal'] ?? '';
    if (isset(OPCOES_CANAL[$canal])) {
        $discreta = !empty($_POST['discreta']) ? 1 : 0;
        $pdo->prepare('UPDATE gestantes SET canal_lembrete = ?, mensagem_discreta = ? WHERE id = ?')->execute([$canal, $discreta, $g['id']]);
        registrar_acesso($pdo, (int) $u['id'], (int) $g['id'], 'mudou as preferências de lembrete');
        $g['canal_lembrete'] = $canal;
        $g['mensagem_discreta'] = $discreta;
        $salvo = true;
    }
}

$titulo = 'Meus lembretes';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<h1>Meus lembretes</h1>
<p class="subtitulo">Você escolhe como quer ser lembrada das consultas. Dá para mudar quando quiser.</p>

<?php if ($salvo): ?><p class="sucesso">Pronto, suas escolhas foram salvas.</p><?php endif; ?>

<form method="post" class="cartao" style="max-width:640px">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <fieldset class="opcoes">
    <legend>Por onde você quer receber os lembretes?</legend>
    <?php foreach (OPCOES_CANAL as $v => [$rotulo, $ajuda]): ?>
      <label class="opcao">
        <input type="radio" name="canal" value="<?= $v ?>" <?= $g['canal_lembrete'] === $v ? 'checked' : '' ?>>
        <span><?= e($rotulo) ?><?= $ajuda ? '<br><small class="rotulo">' . e($ajuda) . '</small>' : '' ?></span>
      </label>
    <?php endforeach; ?>
  </fieldset>

  <fieldset class="opcoes">
    <legend>Privacidade</legend>
    <label class="opcao">
      <input type="checkbox" name="discreta" value="1" <?= $g['mensagem_discreta'] ? 'checked' : '' ?>>
      <span>Mensagens discretas<br><small class="rotulo">O aviso que aparece na tela do celular, o remetente e o assunto do e-mail falam apenas em "consulta",
        sem citar pré-natal ou gestação. Ative se preferir mais privacidade.</small></span>
    </label>
  </fieldset>

  <button class="botao" type="submit">Salvar</button>
  <p class="rotulo" style="margin-top:12px">Ao escolher um canal, você autoriza o envio de lembretes das suas consultas por ele.
    Os lembretes falam só de data, horário e local. Este serviço não substitui a sua equipe de saúde. Em emergência, ligue 192 (SAMU).</p>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
