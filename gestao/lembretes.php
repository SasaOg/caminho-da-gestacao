<?php
// Lembretes: ajustes da demonstração, "simular passagem do tempo" e histórico de envios.
// Para a gestão, sem nomes: só unidade, tipo, canal e situação (LGPD).
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lembretes.php';
$u = exigir_perfil(['gestao']);

$aviso = '';
$resultado = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $aviso = 'Sua sessão expirou. Tente de novo.';
    } else {
        $acao = $_POST['acao'] ?? '';
        if ($acao === 'email_demo') {
            $email = trim($_POST['email_demo'] ?? '');
            if ($email === '') {
                $pdo->prepare("DELETE FROM configuracoes WHERE chave = 'email_demo'")->execute();
                $aviso = 'E-mail da demonstração removido. Os lembretes das contas de teste só serão registrados.';
            } elseif (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                config_gravar($pdo, 'email_demo', $email);
                $aviso = 'Pronto! Os lembretes das contas de teste vão chegar em ' . mascarar_email($email) . '.';
            } else {
                $aviso = 'Esse e-mail não parece válido.';
            }
        } elseif ($acao === 'rodar') {
            $dias = max(0, min(10, (int) ($_POST['dias'] ?? 0)));
            $quando = new DateTime('today 08:00');
            if ($dias === 0) { $quando = new DateTime(); }
            else { $quando->modify("+$dias days"); }
            $resultado = ['quando' => $quando, 'itens' => processar_lembretes($pdo, $quando)];
            registrar_acesso($pdo, (int) $u['id'], null, "rodou lembretes (+$dias dias)");
        } elseif ($acao === 'zerar') {
            $pdo->exec('DELETE FROM lembretes');
            $aviso = 'Histórico de lembretes apagado. Dá para repetir a demonstração.';
        }
    }
}

$email_demo = config_ler($pdo, 'email_demo', '');
$ultimo_erro = config_ler($pdo, 'ultimo_erro_email');
$via = brevo_configurado() ? 'Brevo' : 'servidor (mail)';
$via_wpp = 'simulador (pronto para a API oficial)';
$historico = $pdo->query(
    "SELECT l.*, c.data_hora, un.nome AS unidade
     FROM lembretes l JOIN consultas c ON c.id = l.consulta_id
     JOIN gestantes g ON g.id = c.gestante_id JOIN unidades un ON un.id = g.unidade_id
     ORDER BY l.id DESC LIMIT 40"
)->fetchAll();
$status_cls = ['enviado' => 'ok', 'simulado' => 'neutra', 'falhou' => 'prioridade'];

$titulo = 'Lembretes';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<p><a href="index.php">← Voltar à gestão</a></p>
<h1>Lembretes automáticos</h1>
<p class="subtitulo">7 dias antes (pede confirmação) · 3 dias antes (só para quem não confirmou) · no dia da consulta.
  Uma Tarefa Cron roda isso sozinha a cada hora.</p>
<div class="cartao demo-qr">
  <div>
    <h2 style="margin-top:0">📱 WhatsApp simulado</h2>
    <p class="rotulo">Qualquer pessoa pode abrir no celular, escolher uma gestante fictícia e conversar com o bot.</p>
    <p><a class="botao" href="../demo/" target="_blank">Abrir a demonstração</a></p>
    <p class="rotulo" style="word-break:break-all"><?= e(APP_URL) ?>/demo/</p>
  </div>
  <div id="qrcode" aria-label="QR code da demonstração"></div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>try { new QRCode(document.getElementById('qrcode'), { text: <?= json_encode(APP_URL . '/demo/') ?>, width: 160, height: 160 }); } catch (e) {}</script>
<p class="rotulo">WhatsApp via: <strong><?= e($via_wpp) ?></strong> · Envio de e-mail via: <strong><?= e($via) ?></strong>
  <?php if ($ultimo_erro): ?> · último erro: <code><?= e($ultimo_erro) ?></code><?php endif; ?></p>

<?php if ($aviso): ?><p class="aviso"><?= e($aviso) ?></p><?php endif; ?>
<?php if (isset($_GET['restaurado'])): ?>
  <p class="<?= $_GET['restaurado'] ? 'sucesso' : 'erro' ?>"><?= $_GET['restaurado'] ? 'Demonstração restaurada: os dados fictícios voltaram ao começo.' : 'Não foi possível restaurar a demonstração.' ?></p>
<?php endif; ?>

<?php if ($resultado): ?>
  <div class="cartao">
    <h2 style="margin-top:0">Resultado: como se hoje fosse <?= $resultado['quando']->format('d/m/Y') ?></h2>
    <?php if (!$resultado['itens']): ?>
      <p>Nenhum lembrete novo para essa data (ou eles já tinham sido enviados).</p>
    <?php else: ?>
      <ul>
        <?php foreach ($resultado['itens'] as $i): ?>
          <li><?= NOMES_TIPO[$i['tipo']] ?> · <?= e($i['canal']) ?> · <span class="etiqueta <?= $status_cls[$i['status']] ?>"><?= e($i['status']) ?></span></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="grade">
  <form method="post" class="cartao">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="acao" value="rodar">
    <h2 style="margin-top:0">Simular passagem do tempo</h2>
    <label for="dias">Rodar os lembretes como se hoje fosse…</label>
    <select id="dias" name="dias">
      <option value="0">Hoje (agora)</option>
      <?php for ($d = 1; $d <= 10; $d++): ?>
        <option value="<?= $d ?>">daqui a <?= $d ?> dia<?= $d > 1 ? 's' : '' ?> (<?= (new DateTime("+$d days"))->format('d/m') ?>)</option>
      <?php endfor; ?>
    </select>
    <button class="botao largo" type="submit">Rodar lembretes</button>
  </form>

  <form method="post" class="cartao">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="acao" value="email_demo">
    <h2 style="margin-top:0">E-mail da demonstração</h2>
    <p class="rotulo">As contas de teste usam e-mails falsos (@demo.com). Os lembretes delas vão para este endereço.</p>
    <p>Atual: <strong><?= $email_demo ? e(mascarar_email($email_demo)) : 'nenhum (os lembretes só ficam registrados)' ?></strong></p>
    <input type="email" name="email_demo" value="" placeholder="Novo e-mail (deixe vazio e salve para remover)">
    <button class="botao largo secundario" type="submit">Salvar</button>
  </form>
</div>

<form method="post" action="restaurar.php" class="cartao" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <div style="flex:1;min-width:220px"><strong>Restaurar demonstração</strong><br>
    <span class="rotulo">Volta todas as gestantes, consultas e conversas do WhatsApp para o começo (com as datas de hoje). Use antes de apresentar.</span></div>
  <button class="botao secundario" type="submit">↺ Restaurar</button>
</form>

<h2>Últimos envios</h2>
<form method="post" style="margin-bottom:10px" onsubmit="return confirm('Apagar o histórico de lembretes?')">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="acao" value="zerar">
  <button class="botao secundario" type="submit">Apagar histórico (repetir a demo)</button>
</form>
<div class="tabela-rolagem">
<table>
  <thead><tr><th>Enviado em</th><th>Unidade</th><th>Consulta</th><th>Lembrete</th><th>Canal</th><th>Situação</th></tr></thead>
  <tbody>
  <?php foreach ($historico as $h): ?>
    <tr>
      <td><?= data_br($h['enviado_em'], true) ?></td>
      <td><?= e($h['unidade']) ?></td>
      <td><?= data_br($h['data_hora'], true) ?></td>
      <td><?= NOMES_TIPO[$h['tipo']] ?></td>
      <td><?= e($h['canal']) ?></td>
      <td><span class="etiqueta <?= $status_cls[$h['status']] ?>"><?= e($h['status']) ?></span></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$historico): ?><tr><td colspan="6">Nenhum lembrete enviado ainda.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
