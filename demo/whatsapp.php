<?php
// Simulador do WhatsApp (público, só contas de teste). Usa só recursos da API oficial:
// texto, botões de resposta rápida e WhatsApp Flows (tela de agendamento dentro do app).
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lembretes.php';
require_once __DIR__ . '/../includes/indice.php';

$gid = (int) ($_GET['g'] ?? 0);
$g = gestante_para_bot($pdo, $gid);
if (!$g) { header('Location: index.php'); exit; }
$chat = chat_de($gid);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    $acao = $_POST['acao'] ?? '';
    $erro_flow = null;
    if ($acao === 'receber') {
        bot_enviar_lembrete($pdo, $g);
    } elseif ($acao === 'botao') {
        $id = (string) ($_POST['id'] ?? '');
        $rotulo = (string) ($_POST['rotulo'] ?? '');
        if (in_array($id, ['confirmar', 'reagendar', 'marcar', 'contato', 'equipe', 'retorno'], true)) {
            registrar_mensagem($pdo, $chat, 'entrada', $rotulo ?: $id, null);
            bot_botao($pdo, $g, $id);
        }
    } elseif ($acao === 'texto') {
        $texto = trim((string) ($_POST['texto'] ?? ''));
        if ($texto !== '') {
            registrar_mensagem($pdo, $chat, 'entrada', mb_substr($texto, 0, 500), null);
            bot_texto($pdo, $g, $texto);
        }
    } elseif ($acao === 'flow') {
        $erro_flow = bot_flow($pdo, $g, (string) ($_POST['motivo'] ?? ''), (string) ($_POST['horario'] ?? ''));
        if ($erro_flow) porta_de_saida($pdo, $chat, '⚠️ ' . $erro_flow);
    } elseif ($acao === 'limpar') {
        $pdo->prepare('DELETE FROM mensagens_whatsapp WHERE telefone = ?')->execute([$chat]);
    }
    header('Location: whatsapp.php?g=' . $gid . '#fim');
    exit;
}

$st = $pdo->prepare('SELECT * FROM mensagens_whatsapp WHERE telefone = ? ORDER BY id');
$st->execute([$chat]);
$msgs = $st->fetchAll();

// Botões só ficam ativos na última mensagem do sistema (como no WhatsApp, depois de responder eles "somem")
$ultima_saida = null;
foreach ($msgs as $m) { if ($m['direcao'] === 'saida') $ultima_saida = $m['id']; }
$ultima_e_saida = $msgs && end($msgs)['direcao'] === 'saida';

// Dados do Flow (tela de agendamento)
$proxima = proxima_consulta($pdo, $gid);
$falta = $proxima ? null : falta_sem_remarcar($pdo, $gid);
$pede_motivo = $proxima || $falta;
$livres = horarios_livres($pdo, (int) $g['unidade_id'], 12);
$por_dia = [];
foreach ($livres as $h) { $por_dia[substr($h, 0, 10)][] = $h; }
$indigena = $g['unidade_tipo'] === 'DSEI';

// "No sistema agora": o que a equipe vê
$g_indice = calcular_indice($pdo, $g);
$nome = $g['nome_social'] ?: $g['nome'];

function fmt_wpp(string $t): string {
    $t = e($t);
    $t = preg_replace('/\*([^*\n]+)\*/', '<strong>$1</strong>', $t);
    $t = preg_replace('/(^|\s)_([^_\n]+)_/', '$1<em>$2</em>', $t);
    $t = preg_replace('~(https?://[^\s<]+)~', '<a href="$1" target="_blank" rel="noopener">$1</a>', $t);
    return nl2br($t);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#008069">
  <title>WhatsApp (simulação) · <?= e($g['unidade_nome']) ?></title>
  <link rel="stylesheet" href="../assets/whatsapp.css">
</head>
<body>
<div class="wpp-pagina">
  <div class="wpp-faixa">Simulação de WhatsApp · demonstração do protótipo · <a href="index.php">trocar pessoa</a></div>

  <div class="wpp-app">
    <header class="wpp-topo">
      <a class="wpp-voltar" href="index.php" aria-label="Voltar">←</a>
      <div class="wpp-avatar"><svg width="26" height="26" viewBox="0 0 34 34" aria-hidden="true"><path d="M9 26c3-1 4-4 6-7s5-4 7-7" fill="none" stroke="#1f5fa6" stroke-width="3" stroke-linecap="round" stroke-dasharray="0.1 5.2"/><circle cx="23.5" cy="10" r="3.6" fill="#1f5fa6"/><circle cx="9" cy="26" r="2" fill="#7fa6d3"/></svg></div>
      <div class="wpp-contato">
        <strong><?= e($g['unidade_nome']) ?></strong>
        <span>Caminho da Gestação · conta comercial</span>
      </div>
    </header>

    <main class="wpp-conversa" id="conversa">
      <div class="wpp-aviso-cripto">🔒 Você está conversando com <?= e($g['unidade_nome']) ?> como <strong><?= e($nome) ?></strong>. As mensagens são automáticas.</div>
      <?php $dia_atual = ''; foreach ($msgs as $m):
          $dia = substr($m['criado_em'], 0, 10);
          if ($dia !== $dia_atual): $dia_atual = $dia; ?>
            <div class="wpp-dia"><?= $dia === date('Y-m-d') ? 'Hoje' : data_br($dia) ?></div>
          <?php endif;
          $botoes = $m['botoes'] ? json_decode($m['botoes'], true) : [];
          $ativos = $m['id'] == $ultima_saida && $ultima_e_saida; ?>
        <div class="wpp-msg <?= $m['direcao'] === 'saida' ? 'recebida' : 'enviada' ?>">
          <div class="wpp-balao">
            <?= fmt_wpp($m['texto']) ?>
            <span class="wpp-hora"><?= (new DateTime($m['criado_em']))->format('H:i') ?><?= $m['direcao'] === 'entrada' ? ' <span class="wpp-tiques">✓✓</span>' : '' ?></span>
          </div>
          <?php if ($botoes): ?>
            <div class="wpp-botoes">
              <?php foreach ($botoes as $b): ?>
                <?php if (!empty($b['flow'])): ?>
                  <button type="button" class="wpp-botao" <?= $ativos ? 'onclick="abrirFlow()"' : 'disabled' ?>><?= e($b['titulo']) ?></button>
                <?php else: ?>
                  <form method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="acao" value="botao">
                    <input type="hidden" name="id" value="<?= e($b['id']) ?>">
                    <input type="hidden" name="rotulo" value="<?= e($b['titulo']) ?>">
                    <button type="submit" class="wpp-botao" <?= $ativos ? '' : 'disabled' ?>><?= e($b['titulo']) ?></button>
                  </form>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

      <?php if (!$msgs): ?>
        <div class="wpp-vazio">
          <p>Nenhuma mensagem ainda.</p>
          <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="acao" value="receber">
            <button class="wpp-acao" type="submit">🔔 Receber lembrete</button>
          </form>
          <p class="wpp-dica">Simula o momento em que o sistema manda a mensagem (7 dias, 3 dias ou no dia da consulta, ou depois de uma falta).</p>
        </div>
      <?php endif; ?>
      <div id="fim"></div>
    </main>

    <form class="wpp-rodape" method="post">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="acao" value="texto">
      <input type="text" name="texto" placeholder="Mensagem" autocomplete="off" aria-label="Digite uma mensagem">
      <button type="submit" class="wpp-enviar" aria-label="Enviar">➤</button>
    </form>
  </div>

  <aside class="wpp-sistema">
    <h2>No sistema agora</h2>
    <p class="rotulo">O que a equipe de saúde vê sobre <?= e($nome) ?>:</p>
    <ul>
      <li>Próxima consulta: <strong><?= $proxima ? data_br($proxima['data_hora'], true) . ($proxima['status'] === 'confirmada' ? ' · confirmada' : ' · aguardando confirmação') : 'nenhuma marcada' ?></strong></li>
      <li>Índice de atenção: <strong><?= rotulo_faixa($g_indice['faixa']) ?> · <?= $g_indice['pontos'] ?> de 5</strong></li>
      <li>Na lista de busca ativa: <strong><?= $g_indice['busca_ativa'] ? 'sim' : 'não' ?></strong></li>
      <?php if ($g_indice['pediu_retorno']): ?><li>Pedido de ligação da equipe: <strong>aguardando</strong></li><?php endif; ?>
    </ul>
    <div class="wpp-sistema-acoes">
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="acao" value="receber">
        <button class="wpp-acao secundaria" type="submit">🔔 Receber novo lembrete</button>
      </form>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="acao" value="limpar">
        <button class="wpp-acao secundaria" type="submit">🧹 Limpar conversa</button>
      </form>
    </div>
    <p class="rotulo">Equipe e gestão podem acompanhar as mudanças entrando no site com as contas de teste.</p>
  </aside>
</div>

<!-- WhatsApp Flow: tela de agendamento que abre dentro do WhatsApp -->
<div class="flow-fundo" id="flow" hidden>
  <form class="flow" method="post" id="flow-form">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="acao" value="flow">
    <header class="flow-topo">
      <button type="button" class="flow-fechar" onclick="fecharFlow()" aria-label="Fechar">✕</button>
      <strong><?= $proxima ? 'Reagendar consulta' : 'Marcar consulta' ?></strong>
      <span class="flow-marca"><?= e($g['unidade_nome']) ?></span>
    </header>

    <?php if ($pede_motivo): ?>
    <section class="flow-tela" data-tela="1">
      <h3><?= $proxima ? 'Por que você precisa mudar?' : 'O que aconteceu?' ?></h3>
      <p class="flow-sub">Isso ajuda a sua equipe a entender o que pode melhorar.</p>
      <?php foreach (MOTIVOS as $v => $t): ?>
        <label class="flow-opcao"><input type="radio" name="motivo" value="<?= $v ?>" required> <span><?= e($t) ?></span></label>
      <?php endforeach; ?>
      <button type="button" class="flow-botao" onclick="irPara(2)">Continuar</button>
    </section>
    <?php endif; ?>

    <section class="flow-tela" data-tela="2" <?= $pede_motivo ? 'hidden' : '' ?>>
      <?php $un_apoio = unidade_contato($pdo, (int) $g['unidade_id']); foreach (['horario', 'transporte', 'trabalho', 'filhos'] as $mv): $a = apoio_itens($mv, $indigena, $un_apoio); ?>
        <div class="flow-apoio" data-motivo="<?= $mv ?>" hidden>
          <strong><?= e($a[0]) ?></strong>
          <ul><?php foreach ($a[1] as $i): ?><li><?= e($i) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endforeach; ?>
      <h3>Escolha o dia</h3>
      <?php if (!$por_dia): ?><p class="flow-sub">Não há horários livres nas próximas semanas. Fale com a sua unidade pelo botão "Contato da unidade".</p><?php endif; ?>
      <div class="flow-chips">
        <?php $i = 0; foreach ($por_dia as $dia => $hs): ?>
          <button type="button" class="flow-chip<?= $i++ === 0 ? ' ativo' : '' ?>" data-dia="<?= $dia ?>" onclick="escolherDia('<?= $dia ?>')">
            <?= dia_semana($dia) ?><br><strong><?= (new DateTime($dia))->format('d/m') ?></strong>
          </button>
        <?php endforeach; ?>
      </div>
      <h3>Escolha o horário</h3>
      <?php $i = 0; foreach ($por_dia as $dia => $hs): ?>
        <div class="flow-horarios" data-dia="<?= $dia ?>" <?= $i++ === 0 ? '' : 'hidden' ?>>
          <?php foreach ($hs as $h): ?>
            <label class="flow-opcao"><input type="radio" name="horario" value="<?= e($h) ?>" required> <span><?= (new DateTime($h))->format('H\hi') ?></span></label>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
      <button type="submit" class="flow-botao" <?= $por_dia ? '' : 'disabled' ?>>Confirmar novo horário</button>
      <?php if ($pede_motivo): ?><button type="button" class="flow-link" onclick="irPara(1)">← Voltar</button><?php endif; ?>
      <p class="flow-rodape">Gerenciado por <?= e($g['unidade_nome']) ?> · Caminho da Gestação</p>
    </section>
  </form>
</div>

<script>
  var c = document.getElementById('conversa'); c.scrollTop = c.scrollHeight;
  function abrirFlow() { document.getElementById('flow').hidden = false; }
  function fecharFlow() { document.getElementById('flow').hidden = true; }
  function irPara(n) {
    if (n === 2) {
      var m = document.querySelector('input[name=motivo]:checked');
      if (!m) { alertaSuave('Escolha um motivo para continuar.'); return; }
      document.querySelectorAll('.flow-apoio').forEach(function (a) { a.hidden = a.dataset.motivo !== m.value; });
    }
    document.querySelectorAll('.flow-tela').forEach(function (t) { t.hidden = t.dataset.tela !== String(n); });
  }
  function escolherDia(d) {
    document.querySelectorAll('.flow-chip').forEach(function (b) { b.classList.toggle('ativo', b.dataset.dia === d); });
    document.querySelectorAll('.flow-horarios').forEach(function (h) { h.hidden = h.dataset.dia !== d; });
  }
  function alertaSuave(t) {
    var el = document.createElement('div'); el.className = 'flow-alerta'; el.textContent = t;
    document.querySelector('.flow').appendChild(el); setTimeout(function () { el.remove(); }, 2500);
  }
</script>
</body>
</html>
