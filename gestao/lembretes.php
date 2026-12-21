<?php
// Lembretes automáticos: situação do envio, régua, números da semana e histórico (sem nomes: LGPD).
// As ferramentas da demonstração (simular datas, e-mail da apresentação, restaurar) ficam recolhidas no fim.
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lembretes.php';
$u = exigir_perfil(['gestao']);

$aviso = '';
$resultado = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $aviso = 'Sua sessão expirou. Tente novamente.';
    } else {
        $acao = $_POST['acao'] ?? '';
        if ($acao === 'email_demo') {
            $email = trim($_POST['email_demo'] ?? '');
            if ($email === '') {
                $pdo->prepare("DELETE FROM configuracoes WHERE chave = 'email_demo'")->execute();
                $aviso = 'E-mail da apresentação removido. Os lembretes passam a ser apenas registrados.';
            } elseif (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                config_gravar($pdo, 'email_demo', $email);
                $aviso = 'E-mail da apresentação atualizado: ' . mascarar_email($email) . '.';
            } else {
                $aviso = 'O e-mail informado não é válido.';
            }
        } elseif ($acao === 'rodar') {
            $dias = max(0, min(10, (int) ($_POST['dias'] ?? 0)));
            $quando = $dias === 0 ? new DateTime() : (new DateTime('today 08:00'))->modify("+$dias days");
            $resultado = ['quando' => $quando, 'itens' => processar_lembretes($pdo, $quando)];
            registrar_acesso($pdo, (int) $u['id'], null, "simulou lembretes (+$dias dias)");
        } elseif ($acao === 'exemplo') {
            // Manda agora, para o e-mail da apresentação, o lembrete que esta pessoa receberia (respeita "mensagens discretas")
            $gid = (int) ($_POST['pessoa'] ?? 0);
            $st = $pdo->prepare('SELECT g.*, us.nome, us.nome_social, us.email FROM gestantes g JOIN usuarios us ON us.id = g.usuario_id WHERE g.id = ? AND g.recebe_email_demo = 1');
            $st->execute([$gid]);
            $p = $st->fetch();
            $proxima = $p ? proxima_consulta($pdo, $gid) : null;
            $falta = $p && !$proxima ? falta_sem_remarcar($pdo, $gid) : null;
            if (!$p) {
                $aviso = 'Escolha uma das pessoas da apresentação.';
            } elseif (!$proxima && !$falta) {
                $aviso = 'Essa pessoa não tem consulta marcada nem falta recente para gerar um lembrete.';
            } else {
                $base_l = ['nome' => $p['nome'], 'nome_social' => $p['nome_social'], 'unidade_id' => $p['unidade_id']];
                $m = $proxima
                    ? texto_lembrete($pdo, $_POST['tipo'] ?? 'd7', $base_l + ['consulta_id' => $proxima['id'], 'numero' => $proxima['numero'], 'tipo' => $proxima['tipo'], 'data_hora' => $proxima['data_hora']])
                    : texto_falta($pdo, $base_l + ['consulta_id' => $falta['id'], 'tipo' => $falta['tipo'], 'data_hora' => $falta['data_hora']]);
                if ($p['mensagem_discreta']) $m = mensagem_discreta($m);
                $r = enviar_email($pdo, $p['email'], $m, primeiro_nome($p['nome'], $p['nome_social']), true);
                $aviso = !$r ? 'Configure antes o e-mail da apresentação.'
                    : ($r[0] === 'enviado' ? 'E-mail de exemplo enviado para ' . mascarar_email($r[1]) . ($p['mensagem_discreta'] ? ' (mensagem discreta).' : '.') : 'Não foi possível enviar o e-mail agora.');
            }
        } elseif ($acao === 'zerar') {
            $pdo->exec('DELETE FROM lembretes');
            $aviso = 'Histórico de envios apagado.';
        }
    }
}

$email_demo = config_ler($pdo, 'email_demo', '');
$ultimo_erro = config_ler($pdo, 'ultimo_erro_email');
$ultima = config_ler($pdo, 'ultima_verificacao');
$ativo = $ultima && (time() - strtotime($ultima)) < 3600;   // a verificação roda a cada 15 minutos

$semana = [];
foreach ($pdo->query(
    "SELECT canal, status, COUNT(*) n FROM lembretes WHERE enviado_em >= NOW() - INTERVAL 7 DAY AND status IN ('enviado','simulado') GROUP BY canal, status"
) as $r) { $semana[$r['canal']][$r['status']] = (int) $r['n']; }
$falhas = (int) $pdo->query("SELECT COUNT(*) FROM lembretes WHERE status = 'falhou' AND enviado_em >= NOW() - INTERVAL 7 DAY")->fetchColumn();
$prox = $pdo->query(
    "SELECT SUM(status = 'confirmada') conf, COUNT(*) total FROM consultas
     WHERE status IN ('agendada','confirmada') AND data_hora >= NOW() AND data_hora <= NOW() + INTERVAL 7 DAY"
)->fetch();
$personagens = $pdo->query(
    "SELECT SUBSTRING_INDEX(COALESCE(us.nome_social, us.nome), ' ', 1) FROM gestantes g JOIN usuarios us ON us.id = g.usuario_id
     WHERE g.recebe_email_demo = TRUE ORDER BY g.id"
)->fetchAll(PDO::FETCH_COLUMN);
$historico = $pdo->query(
    "SELECT l.*, c.data_hora, un.nome AS unidade
     FROM lembretes l JOIN consultas c ON c.id = l.consulta_id
     JOIN gestantes g ON g.id = c.gestante_id JOIN unidades un ON un.id = g.unidade_id
     ORDER BY l.enviado_em DESC, l.id DESC LIMIT 30"
)->fetchAll();

function situacao_envio(array $h): array {
    if ($h['status'] === 'enviado') return ['ok', 'Enviado'];
    if ($h['status'] === 'falhou')  return ['prioridade', 'Falhou'];
    return $h['canal'] === 'whatsapp' ? ['ok', 'Enviado (simulador)'] : ['neutra', 'Registrado'];
}

$titulo = 'Lembretes automáticos';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<div class="cabecalho-pagina">
  <div>
    <h1>Lembretes automáticos</h1>
    <p class="subtitulo">Os lembretes de consulta são enviados automaticamente por e-mail e WhatsApp, sem nenhuma ação da equipe.</p>
  </div>
  <span class="etiqueta <?= $ativo ? 'ok' : 'atencao' ?>" style="font-size:.85rem;padding:5px 12px">
    <?php if ($ativo): ?><span class="ponto"></span>Envio automático ativo<?php else: ?>Aguardando a próxima verificação<?php endif; ?>
  </span>
</div>

<?php if ($aviso): ?><p class="aviso"><?= e($aviso) ?></p><?php endif; ?>
<?php if (isset($_GET['restaurado'])): ?>
  <p class="<?= $_GET['restaurado'] ? 'sucesso' : 'erro' ?>"><?= $_GET['restaurado'] ? 'Demonstração restaurada. Os dados voltaram ao estado inicial, com as datas de hoje.' : 'Não foi possível restaurar a demonstração.' ?></p>
<?php endif; ?>

<section class="painel">
  <div class="painel-titulo">
    <h2>Régua de lembretes</h2>
    <span class="rotulo">Verificação a cada 15 minutos<?= $ultima ? ' · última em ' . data_br($ultima, true) : '' ?></span>
  </div>
  <div class="regua">
    <div><strong>7 dias antes</strong><span>Lembrete com pedido de confirmação de presença</span></div>
    <div><strong>3 dias antes</strong><span>Novo lembrete, apenas para quem ainda não confirmou</span></div>
    <div><strong>No dia da consulta</strong><span>Horário, local e o que levar</span></div>
    <div><strong>Após uma falta</strong><span>Convite para marcar nova consulta e contato da unidade</span></div>
  </div>
</section>

<div class="indicadores">
  <div class="indicador"><div class="valor"><?= (int) ($semana['email']['enviado'] ?? 0) ?></div><div class="descricao">E-mails enviados nos últimos 7 dias<?= !empty($semana['email']['simulado']) ? ' (mais ' . (int) $semana['email']['simulado'] . ' só registrados: contas de teste sem caixa de entrada)' : '' ?></div></div>
  <div class="indicador"><div class="valor"><?= (int) array_sum($semana['whatsapp'] ?? []) ?></div><div class="descricao">Mensagens no simulador de WhatsApp nos últimos 7 dias</div></div>
  <div class="indicador ok"><div class="valor"><?= (int) $prox['conf'] ?> de <?= (int) $prox['total'] ?></div><div class="descricao">Consultas dos próximos 7 dias já confirmadas</div></div>
  <div class="indicador <?= $falhas ? 'alerta' : '' ?>"><div class="valor"><?= $falhas ?></div><div class="descricao">Falhas de envio (são tentadas novamente)</div></div>
</div>
<?php if ($ultimo_erro): ?><p class="erro">Último erro no envio de e-mail: <code><?= e($ultimo_erro) ?></code></p><?php endif; ?>

<section class="painel">
  <div class="painel-titulo"><h2>Últimos envios</h2><span class="rotulo">Sem dados pessoais: apenas unidade, data da consulta, etapa e canal</span></div>
  <div class="tabela-rolagem">
  <table class="cartoes">
    <thead><tr><th>Enviado em</th><th>Unidade</th><th>Consulta</th><th>Etapa</th><th>Canal</th><th>Situação</th></tr></thead>
    <tbody>
    <?php foreach ($historico as $h): [$cls, $txt] = situacao_envio($h); ?>
      <tr>
        <td data-rotulo="Enviado em"><?= data_br($h['enviado_em'], true) ?></td>
        <td data-rotulo="Unidade"><?= e($h['unidade']) ?></td>
        <td data-rotulo="Consulta"><?= data_br($h['data_hora'], true) ?></td>
        <td data-rotulo="Etapa"><?= NOMES_TIPO[$h['tipo']] ?></td>
        <td data-rotulo="Canal"><?= NOMES_CANAL[$h['canal']] ?? e($h['canal']) ?></td>
        <td><span class="etiqueta <?= $cls ?>"><?= $txt ?></span></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$historico): ?><tr><td colspan="6" class="vazio">Nenhum lembrete enviado ainda.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <div class="contagem">Registrado: lembrete gerado para uma conta de teste, sem envio real. Os 30 envios mais recentes.</div>
</section>

<details class="ferramentas" <?= ($resultado || $aviso || isset($_GET['restaurado'])) ? 'open' : '' ?>>
  <summary>Ferramentas da demonstração (uso na apresentação do hackathon)</summary>
  <div class="ferramentas-corpo">
    <p class="rotulo">Em produção esta seção não existe: os lembretes saem sozinhos. Aqui ela serve para mostrar à banca, em poucos minutos, o que aconteceria ao longo dos dias.</p>

    <?php if ($resultado): ?>
      <div class="cartao">
        <strong>Simulação: como se hoje fosse <?= $resultado['quando']->format('d/m/Y') ?></strong>
        <?php if (!$resultado['itens']): ?>
          <p class="rotulo" style="margin:6px 0 0">Nenhum lembrete novo para essa data (os devidos já tinham sido enviados).</p>
        <?php else: ?>
          <p class="rotulo" style="margin:6px 0 0"><?= count($resultado['itens']) ?> lembrete(s) gerado(s). Veja em "Últimos envios".</p>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="cartao demo-qr">
      <div>
        <strong>WhatsApp simulado</strong>
        <p class="rotulo">A banca pode abrir no celular, escolher uma pessoa gestante e conversar com o assistente.</p>
        <p><a class="botao" href="../demo/" target="_blank">Abrir a demonstração</a></p>
        <p class="rotulo" style="word-break:break-all;margin:0"><?= e(APP_URL) ?>/demo/</p>
      </div>
      <div id="qrcode" aria-label="QR code da demonstração"></div>
    </div>

    <div class="grade-2">
      <form method="post" class="cartao">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="acao" value="rodar">
        <strong>Simular a passagem do tempo</strong>
        <label for="dias">Gerar os lembretes como se hoje fosse</label>
        <select id="dias" name="dias">
          <option value="0">Hoje (agora)</option>
          <?php for ($d = 1; $d <= 10; $d++): ?>
            <option value="<?= $d ?>"><?= (new DateTime("+$d days"))->format('d/m') ?> (daqui a <?= $d ?> dia<?= $d > 1 ? 's' : '' ?>)</option>
          <?php endfor; ?>
        </select>
        <button class="botao largo" type="submit">Simular</button>
      </form>

      <form method="post" class="cartao">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="acao" value="email_demo">
        <strong>E-mail da apresentação</strong>
        <p class="rotulo">Os lembretes de <?= e(count($personagens) > 1 ? implode(', ', array_slice($personagens, 0, -1)) . ' e ' . end($personagens) : implode('', $personagens)) ?> chegam neste endereço. Os das demais contas de teste ficam apenas registrados.</p>
        <p style="margin:0 0 6px">Atual: <strong><?= $email_demo ? e(mascarar_email($email_demo)) : 'nenhum' ?></strong></p>
        <input type="email" name="email_demo" value="" placeholder="Novo e-mail (deixe vazio e salve para remover)">
        <button class="botao largo secundario" type="submit">Salvar</button>
      </form>
    </div>

    <?php $pessoas_demo = $pdo->query("SELECT g.id, COALESCE(us.nome_social, us.nome) nome, g.mensagem_discreta FROM gestantes g JOIN usuarios us ON us.id = g.usuario_id WHERE g.recebe_email_demo = 1 ORDER BY g.id")->fetchAll(); ?>
    <form method="post" class="cartao">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="acao" value="exemplo">
      <strong>Ver um e-mail de lembrete agora</strong>
      <p class="rotulo">Envia para o e-mail da apresentação o lembrete que a pessoa receberia. Se ela não tiver consulta marcada, vai o convite para marcar de novo.
        Quem ativou "Mensagens discretas" em Meus lembretes recebe a versão discreta.</p>
      <div class="grade">
        <div><label for="pessoa">Pessoa</label>
          <select id="pessoa" name="pessoa"><?php foreach ($pessoas_demo as $pd): ?><option value="<?= (int) $pd['id'] ?>"><?= e($pd['nome']) ?><?= $pd['mensagem_discreta'] ? ' (discreta)' : '' ?></option><?php endforeach; ?></select></div>
        <div><label for="tipo">Lembrete</label>
          <select id="tipo" name="tipo"><option value="d7">7 dias antes</option><option value="d3">3 dias antes</option><option value="d0">No dia</option></select></div>
      </div>
      <button class="botao secundario" type="submit">Enviar exemplo</button>
    </form>

    <div class="grade-2">
      <form method="post" action="restaurar.php" class="cartao">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <strong>Restaurar demonstração</strong>
        <p class="rotulo">Volta pessoas gestantes, consultas e conversas do WhatsApp ao estado inicial, com as datas de hoje. Use antes de apresentar.</p>
        <button class="botao secundario" type="submit">Restaurar</button>
      </form>
      <form method="post" class="cartao" onsubmit="return confirm('Apagar o histórico de envios?')">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="acao" value="zerar">
        <strong>Apagar histórico de envios</strong>
        <p class="rotulo">Permite repetir a simulação de lembretes desde o início, sem mudar as consultas.</p>
        <button class="botao secundario" type="submit">Apagar histórico</button>
      </form>
    </div>
  </div>
</details>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>try { new QRCode(document.getElementById('qrcode'), { text: <?= json_encode(APP_URL . '/demo/') ?>, width: 150, height: 150, colorDark: '#3b2560' }); } catch (e) {}</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
