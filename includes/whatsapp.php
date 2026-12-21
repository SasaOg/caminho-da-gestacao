<?php
// WhatsApp — "porta de saída" das mensagens + bot de confirmação e reagendamento.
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

// Botões padrão
function botoes_lembrete(string $tipo): array {
    if ($tipo === 'd0') return [['id' => 'confirmar', 'titulo' => '👍 Estou indo'], ['id' => 'reagendar', 'titulo' => '📅 Não vou conseguir']];
    return [['id' => 'confirmar', 'titulo' => '✅ Vou comparecer'], ['id' => 'reagendar', 'titulo' => '📅 Preciso reagendar']];
}

// Texto do lembrete no formato WhatsApp (sem HTML)
function texto_whatsapp(array $m): string {
    $linhas = str_replace(' Confirme com um toque:', '', $m['linhas']);
    return implode("\n", $linhas);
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
    $nome = $g['nome_social'] ?: explode(' ', $g['nome'])[0];
    $proxima = proxima_consulta($pdo, (int) $g['id']);
    if ($proxima) {
        $dias = (int) (new DateTime('today'))->diff(new DateTime(substr($proxima['data_hora'], 0, 10)))->format('%a');
        $tipo = $dias === 0 ? 'd0' : ($dias <= 3 ? 'd3' : 'd7');
        if ($proxima['status'] === 'confirmada' && $tipo !== 'd0') $tipo = 'd7';
        $c = $proxima + ['consulta_id' => $proxima['id'], 'nome' => $g['nome'], 'nome_social' => $g['nome_social'], 'unidade_nome' => $g['unidade_nome']];
        $m = texto_lembrete($pdo, $tipo, $c);
        porta_de_saida($pdo, $chat, texto_whatsapp($m), (int) $proxima['id'], botoes_lembrete($tipo));
        return;
    }
    $falta = falta_sem_remarcar($pdo, (int) $g['id']);
    if ($falta) {
        porta_de_saida($pdo, $chat,
            "Oi, $nome! 💛 Sentimos sua falta na consulta de " . data_br($falta['data_hora'], true) . ".\n"
            . "Está tudo bem? O pré-natal é importante para você e para o bebê. Vamos marcar de novo?",
            (int) $falta['id'],
            [['id' => 'marcar', 'titulo' => '📅 Marcar nova consulta'], ['id' => 'equipe', 'titulo' => '📞 Falar com a equipe']]);
        return;
    }
    porta_de_saida($pdo, $chat, "Oi, $nome! Você ainda não tem a próxima consulta marcada. Vamos marcar?", null,
        [['id' => 'marcar', 'titulo' => '📅 Marcar consulta'], ['id' => 'equipe', 'titulo' => '📞 Falar com a equipe']]);
}

function bot_botao(PDO $pdo, array $g, string $id): void {
    $chat = chat_de((int) $g['id']);
    $proxima = proxima_consulta($pdo, (int) $g['id']);
    switch ($id) {
        case 'confirmar':
            if (!$proxima) { bot_enviar_lembrete($pdo, $g); return; }
            $pdo->prepare("UPDATE consultas SET status = 'confirmada' WHERE id = ? AND status = 'agendada'")->execute([$proxima['id']]);
            registrar_acesso($pdo, (int) $g['usuario_id'], (int) $g['id'], 'confirmou consulta pelo WhatsApp');
            porta_de_saida($pdo, $chat, "Presença confirmada ✅\nTe esperamos em *" . data_br($proxima['data_hora'], true) . "*, em {$g['unidade_nome']}.\n\nLeve a sua Caderneta da Gestante e um documento. 💛");
            return;
        case 'reagendar':
        case 'marcar':
            if ($proxima && vezes_reagendada($pdo, (int) $g['id'], (int) $proxima['numero']) >= LIMITE_REAGENDAMENTOS) {
                porta_de_saida($pdo, $chat, 'Esta consulta já foi reagendada ' . LIMITE_REAGENDAMENTOS . ' vezes. A sua equipe de saúde vai entrar em contato para combinar o melhor horário com você. 💛');
                return;
            }
            porta_de_saida($pdo, $chat, "Tudo bem! Toque no botão abaixo para escolher um novo horário.\nÉ rapidinho e você não precisa sair do WhatsApp.", null,
                [['id' => 'flow', 'titulo' => '📅 Escolher novo horário', 'flow' => true]]);
            return;
        case 'equipe':
            registrar_acesso($pdo, (int) $g['usuario_id'], (int) $g['id'], 'pediu contato da equipe pelo WhatsApp');
            porta_de_saida($pdo, $chat, "Combinado! A sua equipe de saúde vai entrar em contato com você. 💛\n\nEm caso de emergência, ligue *192* (SAMU).");
            return;
    }
}

// Texto digitado (quem prefere digitar 1 ou 2 também é atendida)
function bot_texto(PDO $pdo, array $g, string $texto): void {
    $t = mb_strtolower(trim($texto));
    if (in_array($t, ['1', 'sim', 'vou', 'confirmo', 'confirmar'], true)) { bot_botao($pdo, $g, 'confirmar'); return; }
    if (in_array($t, ['2', 'reagendar', 'remarcar', 'não', 'nao', 'marcar'], true)) {
        bot_botao($pdo, $g, proxima_consulta($pdo, (int) $g['id']) ? 'reagendar' : 'marcar');
        return;
    }
    porta_de_saida($pdo, chat_de((int) $g['id']),
        "Sou o assistente do *Caminho da Gestação* 🌱\nPosso confirmar ou reagendar a sua consulta. Toque em um botão ou responda *1* para confirmar e *2* para reagendar.\n\nPara dúvidas de saúde, fale com a sua equipe. Em emergência, ligue *192*.");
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
