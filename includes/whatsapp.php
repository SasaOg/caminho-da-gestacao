<?php
// WhatsApp: "porta de saída" das mensagens e bot de confirmação, reagendamento e contato da unidade.
//
// No protótipo, as mensagens vão para o SIMULADOR (demo/whatsapp.php), que imita o WhatsApp
// usando só recursos que a API oficial (WhatsApp Business Platform / Cloud API) oferece:
//   • texto com *negrito* e emoji
//   • botões de resposta rápida (até 3 por mensagem)
//   • WhatsApp Flows: telas dentro do WhatsApp com seleção de opções, datas e horários
//
// Em produção, basta trocar a função porta_de_saida() por uma chamada à Cloud API:
//   POST https://graph.facebook.com/v{versão}/{phone-number-id}/messages
//   - lembretes fora da janela de 24h usam um MODELO aprovado (categoria "utilidade")
//   - as respostas da pessoa chegam por webhook e são tratadas pelas mesmas funções do bot abaixo
require_once __DIR__ . '/app.php';
require_once __DIR__ . '/consultas.php';

// Cada pessoa gestante tem a sua conversa no simulador
function chat_de(int $gestante_id): string {
    return 'demo:' . $gestante_id;
}

function registrar_mensagem(PDO $pdo, string $chat, string $direcao, string $texto, ?int $consulta_id, ?array $botoes = null): void {
    $pdo->prepare('INSERT INTO mensagens_whatsapp (telefone, direcao, texto, consulta_id, origem, botoes) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$chat, $direcao, $texto, $consulta_id, 'simulado', $botoes ? json_encode($botoes, JSON_UNESCAPED_UNICODE) : null]);
}

// Ponto único de envio. Hoje: simulador. Em produção: Cloud API do WhatsApp (ver comentário no topo).
function porta_de_saida(PDO $pdo, string $chat, string $texto, ?int $consulta_id = null, ?array $botoes = null): string {
    registrar_mensagem($pdo, $chat, 'saida', $texto, $consulta_id, $botoes);
    return 'simulado';
}

// Botões padrão (a API oficial aceita até 3 botões de resposta rápida por mensagem)
const BOTAO_CONTATO = ['id' => 'contato', 'titulo' => '📞 Contato da unidade'];
function botoes_lembrete(string $tipo): array {
    if ($tipo === 'falta') return [['id' => 'marcar', 'titulo' => '📅 Marcar nova consulta'], BOTAO_CONTATO];
    if ($tipo === 'd0') return [['id' => 'confirmar', 'titulo' => '👍 Estou indo'], ['id' => 'reagendar', 'titulo' => '📅 Não vou conseguir'], BOTAO_CONTATO];
    return [['id' => 'confirmar', 'titulo' => '✅ Vou comparecer'], ['id' => 'reagendar', 'titulo' => '📅 Preciso reagendar'], BOTAO_CONTATO];
}

// Texto do lembrete no formato WhatsApp (sem HTML)
function texto_whatsapp(array $m): string {
    return $m['whatsapp'];
}

// Chamado pela régua de lembretes (Cron). Devolve [status, destino] ou null (sem telefone: quem acompanha é a equipe do território).
function enviar_lembrete_whatsapp(PDO $pdo, ?string $telefone, string $tipo, array $m, string $nome, int $consulta_id, int $gestante_id): ?array {
    if (!$telefone) return null;
    $status = porta_de_saida($pdo, chat_de($gestante_id), texto_whatsapp($m), $consulta_id, botoes_lembrete($tipo));
    return [$status, 'simulador'];
}

// ---------------------------------------------------------------------------
// O bot. Todas as ações recebem a pessoa gestante (linha com unidade) e devolvem nada:
// as respostas são registradas na conversa pela porta_de_saida().
// ---------------------------------------------------------------------------

function gestante_para_bot(PDO $pdo, int $gestante_id): ?array {
    $st = $pdo->prepare(
        'SELECT g.*, us.nome, us.nome_social, un.nome AS unidade_nome, un.tipo AS unidade_tipo
         FROM gestantes g JOIN usuarios us ON us.id = g.usuario_id JOIN unidades un ON un.id = g.unidade_id WHERE g.id = ?'
    );
    $st->execute([$gestante_id]);
    return $st->fetch() ?: null;
}

// "Receber lembrete" na demonstração: manda a mensagem que a régua mandaria agora (ou a de busca ativa, se faltou)
function bot_enviar_lembrete(PDO $pdo, array $g): void {
    $chat = chat_de((int) $g['id']);
    if (($g['situacao'] ?? 'acompanhamento') !== 'acompanhamento') {
        porta_de_saida($pdo, $chat, "Os lembretes de consulta estão pausados porque o seu acompanhamento foi encerrado pela equipe da unidade.\nSe tiver dúvidas, fale com a sua unidade.", null, [BOTAO_CONTATO]);
        return;
    }
    $nome = primeiro_nome($g['nome'], $g['nome_social']);
    $proxima = proxima_consulta($pdo, (int) $g['id']);
    if ($proxima) {
        $dias = (int) (new DateTime('today'))->diff(new DateTime(substr($proxima['data_hora'], 0, 10)))->format('%a');
        $tipo = $dias === 0 ? 'd0' : ($dias <= 3 ? 'd3' : 'd7');
        if ($proxima['status'] === 'confirmada' && $tipo !== 'd0') $tipo = 'd7';
        $c = $proxima + ['consulta_id' => $proxima['id'], 'nome' => $g['nome'], 'nome_social' => $g['nome_social'], 'unidade_id' => $g['unidade_id']];
        $m = texto_lembrete($pdo, $tipo, $c);
        if (!empty($g['mensagem_discreta'])) $m = mensagem_discreta($m);
        porta_de_saida($pdo, $chat, texto_whatsapp($m), (int) $proxima['id'], botoes_lembrete($tipo));
        return;
    }
    $falta = falta_sem_remarcar($pdo, (int) $g['id']);
    if ($falta) {
        $m = texto_falta($pdo, ['data_hora' => $falta['data_hora'], 'nome' => $g['nome'], 'nome_social' => $g['nome_social'], 'unidade_id' => $g['unidade_id']]);
        if (!empty($g['mensagem_discreta'])) $m = mensagem_discreta($m);
        porta_de_saida($pdo, $chat, texto_whatsapp($m), (int) $falta['id'], botoes_lembrete('falta'));
        return;
    }
    porta_de_saida($pdo, $chat, "Oi, $nome! Você ainda não tem a próxima consulta marcada. Vamos marcar?", null,
        [['id' => 'marcar', 'titulo' => '📅 Marcar consulta'], BOTAO_CONTATO]);
}

function bot_botao(PDO $pdo, array $g, string $id): void {
    $chat = chat_de((int) $g['id']);
    $proxima = proxima_consulta($pdo, (int) $g['id']);
    switch ($id) {
        case 'confirmar':
            if (!$proxima) { bot_enviar_lembrete($pdo, $g); return; }
            $pdo->prepare("UPDATE consultas SET status = 'confirmada' WHERE id = ? AND status = 'agendada'")->execute([$proxima['id']]);
            registrar_acesso($pdo, (int) $g['usuario_id'], (int) $g['id'], 'confirmou consulta pelo WhatsApp');
            porta_de_saida($pdo, $chat, "Presença confirmada ✅\nTe esperamos em *" . data_br($proxima['data_hora'], true) . "*, em {$g['unidade_nome']}.\n\nNo dia, leve:\n• " . implode("\n• ", O_QUE_LEVAR) . "\n💛");
            return;
        case 'reagendar':
        case 'marcar':
            if ($proxima && vezes_reagendada($pdo, (int) $g['id'], (int) $proxima['numero']) >= LIMITE_REAGENDAMENTOS) {
                porta_de_saida($pdo, $chat, 'Esta consulta já foi reagendada ' . LIMITE_REAGENDAMENTOS . " vezes. Para combinar um novo horário, fale direto com a sua unidade:\n\n"
                    . contato_unidade_texto(unidade_contato($pdo, (int) $g['unidade_id'])), null,
                    [['id' => 'retorno', 'titulo' => '📲 Quero que me liguem']]);
                return;
            }
            porta_de_saida($pdo, $chat, "Tudo bem! Toque no botão abaixo para escolher um novo horário.\nÉ rapidinho e você não precisa sair do WhatsApp.", null,
                [['id' => 'flow', 'titulo' => '📅 Escolher novo horário', 'flow' => true]]);
            return;
        case 'contato':
        case 'equipe':      // nome antigo do botão
            porta_de_saida($pdo, $chat, "Estes são os contatos da sua unidade:\n\n" . contato_unidade_texto(unidade_contato($pdo, (int) $g['unidade_id']))
                . "\n\nSe preferir, a equipe pode ligar para você.\nEm emergência, ligue *192* (SAMU).", null,
                [['id' => 'retorno', 'titulo' => '📲 Quero que me liguem']]);
            return;
        case 'retorno':
            $ja = $pdo->prepare("SELECT 1 FROM pedidos_retorno WHERE gestante_id = ? AND atendido = FALSE AND tipo = 'retorno'");
            $ja->execute([$g['id']]);
            if (!$ja->fetchColumn()) {
                $pdo->prepare("INSERT INTO pedidos_retorno (gestante_id, canal) VALUES (?, 'whatsapp')")->execute([$g['id']]);
            }
            registrar_acesso($pdo, (int) $g['usuario_id'], (int) $g['id'], 'pediu retorno da equipe pelo WhatsApp');
            $un = unidade_contato($pdo, (int) $g['unidade_id']);
            porta_de_saida($pdo, $chat, "Pedido registrado ✅\nA equipe da {$un['nome']} vai ligar para o seu número cadastrado, no horário de atendimento.\n\n"
                . (!empty($un['telefone']) ? "Se quiser, você também pode ligar: *{$un['telefone']}*." : ''));
            return;
    }
}

// Texto digitado (quem prefere digitar 1 ou 2 também é atendida)
// Palavras que indicam possível sinal de alerta na gestação. Não é diagnóstico: só faz o robô
// parar o menu, orientar a buscar atendimento já e avisar a equipe.
const SINAIS_ALERTA = [
    'sangr', 'sangue', 'hemorrag', 'dor forte', 'muita dor', 'dores fortes', 'dor insuportavel', 'contracao', 'contracoes',
    'perdi liquido', 'perdendo liquido', 'saindo liquido', 'bolsa estourou', 'bolsa rompeu', 'rompeu a bolsa', 'estourou a bolsa',
    'nao sinto o bebe', 'bebe nao mexe', 'bebe parou de mexer', 'parou de mexer', 'nao mexe', 'febre', 'convuls', 'desmai',
    'visao embacada', 'visao turva', 'vista embacada', 'dor de cabeca forte', 'falta de ar', 'nao consigo respirar', 'inchaco', 'inchada',
    'socorro', 'emergencia', 'urgente', 'urgencia', 'passando mal', 'muito mal', 'tontura', 'tonta', 'vomit', 'pressao alta', 'pressao subiu',
    'mexendo menos', 'nao esta mexendo', 'nao ta mexendo',
];

// Pedido de ajuda ou de atendimento que o robô não sabe responder: oferece falar com a equipe
const PEDIDOS_AJUDA = [
    'medic', 'doutor', 'enfermeir', 'atendimento', 'atendente', 'ajuda', 'ajudar', 'duvida', 'pergunta', 'falar com alguem',
    'falar com uma pessoa', 'falar com a equipe', 'humano', 'pessoa de verdade', 'sintoma', 'dor', 'sentindo', 'remedio',
    'exame', 'resultado', 'vacina', 'preocupada', 'preocupado', 'medo',
];

function sem_acento(string $t): string {
    return strtr(mb_strtolower($t), ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','é'=>'e','ê'=>'e','í'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ú'=>'u','ç'=>'c']);
}

function e_sinal_de_alerta(string $texto): bool {
    $t = sem_acento($texto);
    foreach (SINAIS_ALERTA as $p) { if (strpos($t, $p) !== false) return true; }
    return false;
}

// Resposta a um possível sinal de alerta: 192 primeiro, aviso obrigatório e alerta para a equipe
function bot_alerta(PDO $pdo, array $g, string $texto): void {
    $un = unidade_contato($pdo, (int) $g['unidade_id']);
    $pdo->prepare("INSERT INTO pedidos_retorno (gestante_id, canal, tipo, texto) VALUES (?, 'whatsapp', 'alerta', ?)")
        ->execute([$g['id'], mb_substr($texto, 0, 300)]);
    registrar_acesso($pdo, (int) $g['usuario_id'], (int) $g['id'], 'relatou sinal de alerta pelo WhatsApp');
    $indigena = ($g['unidade_tipo'] ?? '') === 'DSEI';
    porta_de_saida($pdo, chat_de((int) $g['id']),
        "⚠️ *Isso pode ser um sinal de alerta.*\n\n"
        . "*Procure atendimento agora:* ligue *192 (SAMU)* ou vá à maternidade ou ao pronto-socorro mais próximo."
        . ($indigena ? "\nSe estiver na aldeia, chame o Agente Indígena de Saúde (AIS) ou a equipe do Polo Base." : '')
        . "\n\nEste canal é automático e *não substitui a avaliação de um profissional de saúde*."
        . "\n\nJá avisei a equipe da " . ($un['nome'] ?? 'sua unidade') . ", que vai entrar em contato com você."
        . (!empty($un['telefone']) ? "\nTelefone da unidade: " . $un['telefone'] : ''));
}

function e_pedido_de_ajuda(string $texto): bool {
    $t = sem_acento($texto);
    foreach (PEDIDOS_AJUDA as $p) { if (strpos($t, $p) !== false) return true; }
    return false;
}

// Quando a pessoa pede ajuda ou atendimento: o robô diz o que não pode fazer, oferece a equipe e lembra dos sinais de alerta
function bot_ajuda(PDO $pdo, array $g): void {
    $un = unidade_contato($pdo, (int) $g['unidade_id']);
    porta_de_saida($pdo, chat_de((int) $g['id']),
        "Entendi que você precisa de ajuda. 💛\n\n"
        . "Sou um assistente automático: não consigo responder dúvidas de saúde e *não substituo a avaliação de um profissional*.\n"
        . "Posso pedir para a equipe da " . ($un['nome'] ?? 'sua unidade') . " ligar para você, ou passar o contato da unidade.\n\n"
        . "⚠️ Se você está sentindo algo diferente, como dor forte, sangramento, febre, perda de líquido ou o bebê mexendo menos, "
        . "procure atendimento agora: ligue *192 (SAMU)* ou vá à maternidade.", null,
        [['id' => 'retorno', 'titulo' => '📲 Quero que me liguem'], BOTAO_CONTATO]);
}

function bot_texto(PDO $pdo, array $g, string $texto): void {
    if (e_sinal_de_alerta($texto)) { bot_alerta($pdo, $g, $texto); return; }
    $t = mb_strtolower(trim($texto));
    if (in_array($t, ['1', 'sim', 'vou', 'confirmo', 'confirmar'], true)) { bot_botao($pdo, $g, 'confirmar'); return; }
    if (in_array($t, ['2', 'reagendar', 'remarcar', 'não', 'nao', 'marcar'], true)) {
        bot_botao($pdo, $g, proxima_consulta($pdo, (int) $g['id']) ? 'reagendar' : 'marcar');
        return;
    }
    if (in_array($t, ['3', 'contato', 'telefone', 'ligar', 'endereço', 'endereco'], true)) { bot_botao($pdo, $g, 'contato'); return; }
    if (e_pedido_de_ajuda($texto)) { bot_ajuda($pdo, $g); return; }
    $saudacao = preg_match('/^(oi|ola|olá|bom dia|boa tarde|boa noite|e ai|opa)\b/u', $t);
    porta_de_saida($pdo, chat_de((int) $g['id']),
        ($saudacao ? "Oi! 💛 " : "Desculpe, não entendi a sua mensagem. ")
        . "Sou um assistente automático e consigo ajudar com a sua consulta:\n\n"
        . "*1* para confirmar presença\n*2* para reagendar\n*3* para ver o contato da unidade\n\n"
        . "Para falar com uma pessoa da equipe, toque em *Quero que me liguem*.\n"
        . "Em emergência, ligue *192 (SAMU)*. Este canal não substitui a avaliação de um profissional de saúde.", null,
        [['id' => 'retorno', 'titulo' => '📲 Quero que me liguem'], BOTAO_CONTATO]);
}

// Resposta da tela do Flow (motivo + novo horário)
function bot_flow(PDO $pdo, array $g, string $motivo, string $horario): ?string {
    $gid = (int) $g['id'];
    if (!in_array($horario, horarios_livres($pdo, (int) $g['unidade_id'], 12), true)) return 'Esse horário não está mais livre. Escolha outro.';
    $proxima = proxima_consulta($pdo, $gid);
    $erro = $proxima ? reagendar_consulta($pdo, $proxima, $motivo, $horario) : marcar_consulta($pdo, $gid, $motivo ?: null, $horario);
    if ($erro) return $erro;
    registrar_acesso($pdo, (int) $g['usuario_id'], $gid, ($proxima ? 'reagendou' : 'marcou') . ' consulta pelo WhatsApp');
    $chat = chat_de($gid);
    registrar_mensagem($pdo, $chat, 'entrada', '📅 Novo horário: ' . data_br($horario, true), null);
    porta_de_saida($pdo, $chat, "Pronto! ✅ Sua consulta ficou para *" . dia_semana($horario) . ', ' . data_br($horario, true)
        . "*, em {$g['unidade_nome']}.\nSua presença já está confirmada. Até lá! 💛");
    return null;
}
