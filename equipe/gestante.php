<?php
// Ficha da pessoa gestante vista pela equipe + registro de contato da busca ativa.
// Agente vê o mínimo para a busca ativa; enfermagem vê também a parte clínica (LGPD).
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/indice.php';
require_once __DIR__ . '/../includes/consultas.php';
require_once __DIR__ . '/../includes/beneficios.php';
require_once __DIR__ . '/../includes/puerperio.php';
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
    'contato_feito'  => 'Contato realizado',
    'nao_encontrada' => 'Sem sucesso (não atendeu ou não foi localizada)',
    'reagendou'      => 'Contato realizado e consulta marcada',
];

const DESFECHOS = [
    'parto'   => 'Parto: começar o acompanhamento do puerpério',
    'perda'   => 'Perda gestacional',
    'mudanca' => 'Mudou de município ou de unidade',
    'privado' => 'Passou a fazer o pré-natal na rede privada',
    'outro'   => 'Outro motivo',
];

// Encerrar ou reabrir o acompanhamento (só enfermagem): os lembretes param e a pessoa sai das listas.
// Parto não encerra: a pessoa passa para o puerpério (42 dias), com visita domiciliar e consulta do puerpério.
$erro_parto = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $clinico && in_array($_POST['acao'] ?? '', ['encerrar', 'reabrir', 'concluir'], true) && csrf_ok()) {
    $data_parto = (string) ($_POST['data_parto'] ?? '');
    $parto_ok = preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_parto) && $data_parto <= date('Y-m-d') && $data_parto >= date('Y-m-d', strtotime('-' . PUERPERIO_DIAS . ' days'));
    if ($_POST['acao'] === 'encerrar' && ($_POST['desfecho'] ?? '') === 'parto') {
        if (!$parto_ok) {
            header('Location: gestante.php?id=' . $g['id'] . '&erro_parto=1#encerrar');
            exit;
        }
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE gestantes SET situacao = 'puerperio', desfecho = 'parto', data_parto = ?, encerrada_em = NULL WHERE id = ?")->execute([$data_parto, $g['id']]);
        $pdo->prepare("UPDATE consultas SET status = 'cancelada' WHERE gestante_id = ? AND tipo = 'prenatal' AND status IN ('agendada','confirmada') AND data_hora >= NOW()")->execute([$g['id']]);
        $pdo->prepare('UPDATE pedidos_retorno SET atendido = TRUE WHERE gestante_id = ?')->execute([$g['id']]);
        marcar_consulta_puerperio($pdo, (int) $g['id'], (int) $g['unidade_id'], $data_parto);
        $pdo->commit();
        registrar_acesso($pdo, (int) $u['id'], (int) $g['id'], 'registrou o parto: início do puerpério');
    } elseif ($_POST['acao'] === 'concluir') {
        $pdo->prepare("UPDATE gestantes SET situacao = 'encerrada', encerrada_em = CURDATE() WHERE id = ? AND situacao = 'puerperio'")->execute([$g['id']]);
        $pdo->prepare("UPDATE consultas SET status = 'cancelada' WHERE gestante_id = ? AND status IN ('agendada','confirmada') AND data_hora >= NOW()")->execute([$g['id']]);
        registrar_acesso($pdo, (int) $u['id'], (int) $g['id'], 'concluiu o puerpério');
    } elseif ($_POST['acao'] === 'encerrar' && isset(DESFECHOS[$_POST['desfecho'] ?? ''])) {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE gestantes SET situacao = 'encerrada', desfecho = ?, encerrada_em = CURDATE() WHERE id = ?")->execute([$_POST['desfecho'], $g['id']]);
        $pdo->prepare("UPDATE consultas SET status = 'cancelada' WHERE gestante_id = ? AND status IN ('agendada','confirmada') AND data_hora >= NOW()")->execute([$g['id']]);
        $pdo->prepare('UPDATE pedidos_retorno SET atendido = TRUE WHERE gestante_id = ?')->execute([$g['id']]);
        $pdo->commit();
        registrar_acesso($pdo, (int) $u['id'], (int) $g['id'], 'encerrou o acompanhamento');
    } elseif ($_POST['acao'] === 'reabrir') {
        $pdo->prepare("UPDATE gestantes SET situacao = 'acompanhamento', desfecho = NULL, encerrada_em = NULL, data_parto = NULL WHERE id = ?")->execute([$g['id']]);
        registrar_acesso($pdo, (int) $u['id'], (int) $g['id'], 'reabriu o acompanhamento');
    }
    header('Location: gestante.php?id=' . $g['id']);
    exit;
}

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
        $erro = 'Informe o tipo de contato e o resultado.';
    } elseif ($motivo !== '' && !isset(MOTIVOS[$motivo])) {
        $erro = 'Motivo inválido.';
    } else {
        $pdo->prepare(
            'INSERT INTO contatos_busca_ativa (gestante_id, usuario_id, tipo, resultado, motivo_relatado, observacao) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$g['id'], $u['id'], $tipo, $resultado, $motivo ?: null, mb_substr($obs, 0, 255)]);
        if ($resultado !== 'nao_encontrada') {
            $pdo->prepare('UPDATE pedidos_retorno SET atendido = TRUE WHERE gestante_id = ? AND atendido = FALSE')->execute([$g['id']]);
        }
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
// Motivos já relatados (reagendamentos, faltas e contatos) alimentam as orientações
$motivos_relatados = array_values(array_unique(array_filter(array_merge(
    array_column($consultas, 'motivo_reagendamento'), array_column($contatos, 'motivo_relatado')))));
$beneficios = beneficios_para($g + ['unidade_tipo' => $unidade['tipo']], $motivos_relatados);

$titulo = nome_gestante($g);
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<p class="migalha"><a href="index.php">Painel da equipe</a> › Ficha da pessoa gestante</p>
<div class="cabecalho-pagina">
  <div>
    <h1><?= e(nome_gestante($g)) ?></h1>
    <div class="meta">
      <span><strong><?= idade($g['data_nascimento']) ?></strong> anos</span>
      <?php if ($g['situacao'] === 'puerperio'): ?><span>Puerpério: <strong><?= (int) (new DateTime($g['data_parto']))->diff(new DateTime('today'))->days ?></strong> dia(s) depois do parto</span>
      <?php else: ?><span><strong><?= $semanas ?></strong> semanas de gestação</span><?php endif; ?>
      <span><strong><?= (int) $g['feitas'] ?></strong> consulta(s) realizada(s)</span>
      <span>Microárea <strong><?= e($g['microarea']) ?></strong></span>
    </div>
  </div>
  <span class="etiqueta <?= $indice['faixa'] ?>">Índice: <?= rotulo_faixa($indice['faixa']) ?> · <?= $indice['pontos'] ?> de 5</span>
</div>

<?php if ($g['situacao'] === 'puerperio'): $sp = situacao_puerperio($pdo, $g); ?>
  <section class="painel puerperio-painel">
    <div class="painel-titulo"><h2>Puerpério: <?= $sp['dias'] ?> dia(s) depois do parto</h2><span class="rotulo">Parto em <?= data_br($g['data_parto']) ?>. Acompanhamento até <?= data_br(date('Y-m-d', strtotime($g['data_parto'] . ' +' . PUERPERIO_DIAS . ' days'))) ?>.</span></div>
    <div class="painel-corpo">
      <dl class="dados">
        <dt>Visita domiciliar</dt><dd><?= $sp['visita'] ? '<span class="etiqueta ok">Feita em ' . data_br($sp['visita']) . '</span>' : '<span class="etiqueta ' . ($sp['dias'] <= VISITA_ATE_DIAS ? 'atencao' : 'prioridade') . '">Pendente (primeira semana)</span>' ?></dd>
        <dt>Consulta do puerpério</dt><dd><?= e($sp['txt_consulta']) ?></dd>
      </dl>
      <p class="rotulo">Na visita: conferir teste do pezinho (3º ao 5º dia) e vacinas BCG e hepatite B do bebê na Caderneta da Criança, perguntar se o bebê já foi registrado no cartório, observar a amamentação,
        perguntar sobre sinais de alerta (febre, sangramento forte, dor, tristeza que não passa) e confirmar a consulta do puerpério.</p>
      <?php if ($clinico): ?>
        <form method="post" onsubmit="return confirm('Concluir o puerpério? A pessoa sai das listas.');">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="acao" value="concluir">
          <button class="botao pequeno secundario" type="submit">Concluir o puerpério</button>
        </form>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>

<?php if ($g['situacao'] === 'encerrada'): ?>
  <div class="info encerrada">
    <strong>Acompanhamento do pré-natal encerrado em <?= data_br($g['encerrada_em']) ?>.</strong>
    <?= $clinico ? 'Motivo: ' . e($g['desfecho'] === 'parto' ? 'parto, puerpério concluído' : (DESFECHOS[$g['desfecho']] ?? 'não informado')) . '.' : '' ?>
    Os lembretes estão pausados e a pessoa não aparece nas listas.
    <?php if ($clinico): ?>
      <form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="acao" value="reabrir">
        <button class="botao pequeno secundario" type="submit">Reabrir</button></form>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if (isset($_GET['registrado'])): ?>
  <p class="sucesso">Contato registrado com sucesso.</p>
  <?php if (!empty($_GET['motivo']) && ($apoio = card_apoio($_GET['motivo'], $indigena, true, $unidade))): ?>
    <p class="rotulo">Orientações de apoio que podem ser compartilhadas com <?= e(nome_gestante($g)) ?>:</p>
    <?= $apoio ?>
  <?php endif; ?>
<?php endif; ?>

<?php if ($indice['alerta']):
    $st = $pdo->prepare("SELECT texto, criado_em FROM pedidos_retorno WHERE gestante_id = ? AND tipo = 'alerta' AND atendido = FALSE ORDER BY id DESC LIMIT 1");
    $st->execute([$g['id']]); $al = $st->fetch(); ?>
  <div class="alerta-equipe" role="alert"><strong>Sinal de alerta relatado pelo WhatsApp</strong> em <?= data_br($al['criado_em'], true) ?>:
    "<?= e($al['texto']) ?>". O sistema orientou a pessoa a ligar para o 192 ou ir à maternidade. Entre em contato agora e registre o contato abaixo.</div>
<?php endif; ?>

<?php if ($indice['pediu_retorno']): ?>
  <p class="info"><strong>Pedido de ligação:</strong> a pessoa solicitou pelo WhatsApp, em <?= data_br($indice['pediu_retorno'], true) ?>, que a equipe ligue para ela. Registre o contato abaixo após a ligação.</p>
<?php endif; ?>

<div class="grade-2">
  <section class="painel">
    <div class="painel-titulo"><h2>Índice de atenção</h2></div>
    <div class="painel-corpo">
      <?php if ($indice['conta']): ?>
        <table class="conta-indice">
          <caption class="rotulo">Como o índice foi calculado</caption>
          <?php foreach ($indice['conta'] as [$txt, $p]): ?><tr><td><?= e($txt) ?></td><td class="num">+<?= $p ?></td></tr><?php endforeach; ?>
          <tr class="total"><td>Total<?= $indice['soma'] > 5 ? ' (o índice vai até 5)' : '' ?></td><td class="num"><?= $indice['pontos'] ?></td></tr>
        </table>
      <?php else: ?>
        <p class="rotulo">Nenhum sinal de atenção. Índice 0.</p>
      <?php endif; ?>
      <p class="rotulo" style="margin:12px 0 0">O índice mostra a prioridade de contato: quanto maior, antes esta pessoa deve ser contatada pela equipe. Também ajuda a lembrar dos apoios a oferecer. Não é critério clínico.</p>
    </div>
  </section>

  <section class="painel">
    <div class="painel-titulo"><h2>Dados de contato</h2></div>
    <div class="painel-corpo">
      <dl class="dados">
        <dt>Telefone</dt><dd><?= e($g['telefone'] ?: 'Sem telefone cadastrado. Contato pela equipe do território.') ?></dd>
        <dt>Endereço</dt><dd><?= e($g['endereco']) ?>, <?= e($g['bairro']) ?></dd>
        <dt>Próxima consulta</dt><dd><strong><?= $indice['proxima'] ? data_br($indice['proxima'], true) : 'Não marcada' ?></strong></dd>
      </dl>
    </div>
  </section>
</div>

<div class="grade-2">
  <section class="painel">
    <div class="painel-titulo"><h2>Informações da pessoa gestante</h2><span class="rotulo">Autodeclaradas</span></div>
    <div class="painel-corpo">
      <dl class="dados">
        <?php if ($g['nome_social'] && $clinico): ?><dt>Nome de registro</dt><dd><?= e($g['nome']) ?> <span class="rotulo">(usar só em documentos)</span></dd><?php endif; ?>
        <dt>Identidade de gênero</dt><dd><?= e(rotulo_identidade($g['identidade_genero'])) ?></dd>
        <dt>Raça/cor</dt><dd><?= e(RACAS[$g['raca_cor']] ?? 'Não informado') ?></dd>
        <dt>Escolaridade</dt><dd><?= e(ESCOLARIDADE[$g['escolaridade']] ?? 'Não informado') ?></dd>
        <dt>Trabalho</dt><dd><?= e(TRABALHO[$g['trabalho']] ?? 'Não informado') ?></dd>
        <dt>Cadastro Único</dt><dd><?= $g['cadunico'] ? 'Sim' : 'Não' ?></dd>
        <dt>Bolsa Família</dt><dd><?= $g['bolsa_familia'] ? 'Sim' : 'Não' ?></dd>
      </dl>
    </div>
  </section>

  <section class="painel">
    <div class="painel-titulo"><h2>Benefícios e direitos para orientar</h2><a class="rotulo" href="programas.php">Ver todos os programas</a></div>
    <div class="painel-corpo">
      <?php if (!$beneficios): ?><p class="rotulo" style="margin:0">Nenhuma orientação específica indicada pelos dados cadastrados.</p><?php endif; ?>
      <ul class="beneficios">
        <?php foreach ($beneficios as [$ancora, $titulo_b, $por_que, $como]): ?>
          <li>
            <strong><?= e($titulo_b) ?></strong>
            <span class="por-que">Por que aparece: <?= e($por_que) ?></span>
            <span><?= e($como) ?> <a href="programas.php#<?= $ancora ?>">Detalhes</a></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>
</div>

<section class="painel">
  <div class="painel-titulo"><h2>Registrar contato de busca ativa</h2></div>
  <div class="painel-corpo">
  <?php if ($erro): ?><p class="erro"><?= e($erro) ?></p><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="grade">
      <div>
        <label for="tipo">Tipo de contato</label>
        <select id="tipo" name="tipo" required>
          <option value="">Selecione</option>
          <?php foreach (TIPOS_CONTATO as $v => $t): ?><option value="<?= $v ?>"><?= $t ?></option><?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="resultado">Resultado</label>
        <select id="resultado" name="resultado" required>
          <option value="">Selecione</option>
          <?php foreach (RESULTADOS as $v => $t): ?><option value="<?= $v ?>"><?= $t ?></option><?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="motivo">Motivo relatado</label>
        <select id="motivo" name="motivo">
          <option value="">Não informado</option>
          <?php foreach (MOTIVOS as $v => $t): ?><option value="<?= $v ?>"><?= e($t) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <label for="observacao">Observação</label>
    <input type="text" id="observacao" name="observacao" maxlength="255"
           placeholder="Ex.: mora longe do ponto de ônibus; prefere ligação no período da tarde">
    <p class="rotulo">Não registre sintomas nem informações clínicas neste campo.</p>
    <button class="botao" type="submit">Registrar contato</button>
  </form>
  </div>
</section>

<div class="grade-2">
  <section class="painel">
    <div class="painel-titulo"><h2>Consultas</h2></div>
    <div class="tabela-rolagem"><table>
      <thead><tr><th>Nº</th><th>Data e hora</th><th>Situação</th><th>Motivo</th></tr></thead>
      <tbody>
      <?php foreach ($consultas as $c): [$cls, $txt] = $status_txt[$c['status']]; ?>
        <tr><td><?= (int) $c['numero'] ?>ª</td><td><?= data_br($c['data_hora'], true) ?></td>
            <td><span class="etiqueta <?= $cls ?>"><?= $txt ?></span></td>
            <td><?= $c['motivo_reagendamento'] ? e(ucfirst(TEXTO_MOTIVO_CURTO[$c['motivo_reagendamento']])) : '<span class="rotulo">Não se aplica</span>' ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$consultas): ?><tr><td colspan="4" class="vazio">Nenhuma consulta registrada.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>

  <section class="painel">
    <div class="painel-titulo"><h2>Histórico de contatos</h2></div>
    <div class="tabela-rolagem"><table>
      <thead><tr><th>Data</th><th>Contato</th><th>Resultado</th></tr></thead>
      <tbody>
      <?php foreach ($contatos as $c): ?>
        <tr><td><?= data_br($c['criado_em'], true) ?></td>
            <td><?= TIPOS_CONTATO[$c['tipo']] ?><br><span class="rotulo"><?= e($c['profissional']) ?></span></td>
            <td><?= e(RESULTADOS[$c['resultado']]) ?><?= $c['motivo_relatado'] ? '<br><span class="rotulo">Motivo: ' . e(TEXTO_MOTIVO_CURTO[$c['motivo_relatado']]) . '</span>' : '' ?>
                <?= $c['observacao'] ? '<br><span class="rotulo">' . e($c['observacao']) . '</span>' : '' ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$contatos): ?><tr><td colspan="3" class="vazio">Nenhum contato registrado.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
</div>

<?php if ($clinico): ?>
<div>
  <section class="painel">
    <div class="painel-titulo"><h2>Exames de rotina</h2><span class="rotulo">Visível apenas para enfermagem e medicina</span></div>
    <div class="tabela-rolagem"><table>
      <thead><tr><th>Exame</th><th>Janela</th><th>Situação</th></tr></thead>
      <tbody>
      <?php foreach ($exames as $ex):
          $atrasado = $ex['status'] === 'pendente' && $semanas > $ex['semana_fim'];
          $agora = $ex['status'] === 'pendente' && $semanas >= $ex['semana_inicio'] && !$atrasado; ?>
        <tr><td><?= e($ex['nome']) ?></td><td><?= (int) $ex['semana_inicio'] ?> a <?= (int) $ex['semana_fim'] ?> sem.</td>
          <td><span class="etiqueta <?= $ex['status'] === 'realizado' ? 'ok' : ($atrasado ? 'prioridade' : ($agora ? 'atencao' : 'neutra')) ?>">
            <?= $ex['status'] === 'realizado' ? 'Realizado' : ($atrasado ? 'Pendente, fora da janela' : ($agora ? 'Na janela' : 'Previsto')) ?></span></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>
</div>
<?php endif; ?>

<?php if ($clinico && $g['situacao'] === 'acompanhamento'): ?>
<section class="painel" id="encerrar">
  <div class="painel-titulo"><h2>Registrar parto ou encerrar o pré-natal</h2><span class="rotulo">Parto: a pessoa passa para o puerpério, com visita domiciliar e consulta do puerpério marcada. Outros motivos: os lembretes param e a pessoa sai das listas.</span></div>
  <div class="painel-corpo">
    <form method="post" class="encerrar" onsubmit="return this.desfecho.value === 'parto' || confirm('Encerrar o acompanhamento? Os lembretes param e as consultas futuras são canceladas.');">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="acao" value="encerrar">
      <label for="desfecho">Motivo</label>
      <select id="desfecho" name="desfecho" required>
        <option value="">Selecione</option>
        <?php foreach (DESFECHOS as $v => $t): ?><option value="<?= $v ?>"><?= e($t) ?></option><?php endforeach; ?>
      </select>
      <div class="campo-parto"><label for="data_parto">Data do parto</label>
        <input type="date" id="data_parto" name="data_parto" max="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d', strtotime('-' . PUERPERIO_DIAS . ' days')) ?>" value="<?= date('Y-m-d') ?>"></div>
      <button class="botao secundario" type="submit">Registrar</button>
      <?php if (isset($_GET['erro_parto'])): ?><p class="erro" style="width:100%">Informe a data do parto (até <?= PUERPERIO_DIAS ?> dias atrás).</p><?php endif; ?>
    </form>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
