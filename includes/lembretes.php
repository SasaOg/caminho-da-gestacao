<?php
// Régua de lembretes — a mesma para todos os canais (e-mail agora; WhatsApp na Etapa 7)
//   7 dias antes: pede confirmação (só se ainda não confirmou)
//   3 dias antes: só para quem ainda não confirmou
//   No dia:       "Oi, [nome]! Hoje você tem consulta às [hora] em [unidade]."
require_once __DIR__ . '/app.php';
require_once __DIR__ . '/consultas.php';
require_once __DIR__ . '/whatsapp.php';

const CANAIS_ATIVOS = ['email', 'whatsapp'];
const HORA_LEMBRETE_DO_DIA = 7;             // o lembrete do dia sai a partir das 7h

const NOMES_TIPO = ['d7' => '7 dias antes', 'd3' => '3 dias antes', 'd0' => 'No dia'];

// Texto da mensagem. Serve para e-mail e WhatsApp (só muda a formatação).
function texto_lembrete(PDO $pdo, string $tipo, array $l): array {
    $nome = $l['nome_social'] ?: explode(' ', $l['nome'])[0];
    $quando = new DateTime($l['data_hora']);
    $dia = dia_semana($l['data_hora']) . ', ' . $quando->format('d/m');
    $hora = $quando->format('H\hi');
    $onde = $l['unidade_nome'];
    $confirmar = link_confirmar($pdo, (int) $l['consulta_id']);
    $reagendar = APP_URL . '/login.php';

    switch ($tipo) {
        case 'd7':
            return [
                'assunto' => "Sua consulta do pré-natal é $dia",
                'linhas'  => [
                    "Oi, $nome!",
                    "A sua {$l['numero']}ª consulta do pré-natal está marcada para $dia, às $hora, em $onde.",
                    "Você vai? Confirme com um toque:",
                ],
                'botao'   => ['Vou comparecer', $confirmar],
                'rodape'  => "Se precisar mudar o dia, reagende aqui: $reagendar",
            ];
        case 'd3':
            return [
                'assunto' => "Falta pouco: consulta $dia",
                'linhas'  => [
                    "Oi, $nome!",
                    "A sua consulta é daqui a 3 dias: $dia, às $hora, em $onde.",
                    "Ainda não recebemos a sua confirmação. Você consegue ir?",
                ],
                'botao'   => ['Vou comparecer', $confirmar],
                'rodape'  => "Se não puder, reagende aqui: $reagendar. Se for difícil chegar até a unidade, também mostramos apoios que podem ajudar.",
            ];
        default: // d0
            return [
                'assunto' => "Hoje tem consulta às $hora",
                'linhas'  => [
                    "Oi, $nome! Hoje você tem consulta às $hora em $onde.",
                    "Leve a sua Caderneta da Gestante e um documento.",
                ],
                'botao'   => null,
                'rodape'  => "Se não puder ir, avise a sua unidade ou reagende aqui: $reagendar",
            ];
    }
}

function email_html(array $m): string {
    $h = '<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto;color:#3a2c2c">';
    $h .= '<p style="color:#8f3f5d;font-weight:bold">🌱 ' . APP_NOME . '</p>';
    foreach ($m['linhas'] as $l) { $h .= '<p style="font-size:16px">' . htmlspecialchars($l) . '</p>'; }
    if ($m['botao']) {
        $h .= '<p><a href="' . htmlspecialchars($m['botao'][1]) . '" style="background:#b5577a;color:#fff;padding:12px 22px;'
            . 'border-radius:10px;text-decoration:none;font-weight:bold;display:inline-block">' . htmlspecialchars($m['botao'][0]) . '</a></p>';
    }
    $h .= '<p style="font-size:14px;color:#8a7676">' . htmlspecialchars($m['rodape']) . '</p>';
    $h .= '<hr style="border:0;border-top:1px solid #eadfd8"><p style="font-size:12px;color:#8a7676">'
        . 'Mensagem automática de um protótipo com dados fictícios (Hackathon Tech Girls). '
        . 'Não substitui o acompanhamento da equipe de saúde.</p></div>';
    return $h;
}

// Envia um e-mail. Contas de teste (@demo.com) são desviadas para o e-mail da demonstração, se houver.
function enviar_email(PDO $pdo, string $para, array $m, string $nome_pessoa): array {
    $assunto = $m['assunto'];
    if (substr($para, -9) === '@demo.com') {
        $demo = config_ler($pdo, 'email_demo');
        if (!$demo) { return ['simulado', $para]; }     // sem e-mail de demo: só registra
        $assunto = "[Demo · $nome_pessoa] " . $assunto;
        $para = $demo;
    }
    // Se o Brevo estiver configurado (config/email.php), envia por ele; senão, tenta o mail() do servidor
    if (brevo_configurado()) {
        return [enviar_brevo($para, $assunto, email_html($m)) ? 'enviado' : 'falhou', $para];
    }
    $cabecalhos = implode("\r\n", [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . mb_encode_mimeheader(APP_NOME, 'UTF-8') . ' <' . EMAIL_REMETENTE . '>',
        'Reply-To: ' . EMAIL_REMETENTE,
    ]);
    $ok = @mail($para, mb_encode_mimeheader($assunto, 'UTF-8'), email_html($m), $cabecalhos, '-f' . EMAIL_REMETENTE);
    return [$ok ? 'enviado' : 'falhou', $para];
}

function brevo_configurado(): bool {
    $arq = __DIR__ . '/../config/email.php';
    if (!defined('BREVO_API_KEY') && is_file($arq)) { require_once $arq; }
    return defined('BREVO_API_KEY') && BREVO_API_KEY !== '' && strpos(BREVO_API_KEY, 'COLE_') !== 0;
}

// API do Brevo (https). Guarda o último erro em configuracoes, para aparecer na página de lembretes.
function enviar_brevo(string $para, string $assunto, string $html): bool {
    global $pdo;
    $corpo = json_encode([
        'sender'      => ['name' => APP_NOME, 'email' => BREVO_REMETENTE],
        'to'          => [['email' => $para]],
        'subject'     => $assunto,
        'htmlContent' => $html,
    ], JSON_UNESCAPED_UNICODE);
    $ch = curl_init('https://api.brevo.com/v3/smtp/email');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $corpo,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => ['accept: application/json', 'content-type: application/json', 'api-key: ' . BREVO_API_KEY],
    ]);
    $resposta = curl_exec($ch);
    $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $erro = curl_error($ch);
    curl_close($ch);
    if ($codigo >= 200 && $codigo < 300) {
        if ($pdo instanceof PDO) { $pdo->exec("DELETE FROM configuracoes WHERE chave = 'ultimo_erro_email'"); }
        return true;
    }
    if ($pdo instanceof PDO) {
        config_gravar($pdo, 'ultimo_erro_email', mb_substr("HTTP $codigo " . ($erro ?: (string) $resposta), 0, 250));
    }
    return false;
}

// Qual lembrete (se algum) cabe a esta consulta no momento $agora
function tipo_devido(array $c, DateTime $agora): ?string {
    $dias = (int) (new DateTime($agora->format('Y-m-d')))->diff(new DateTime(substr($c['data_hora'], 0, 10)))->format('%r%a');
    if ($dias === 0) {
        return (int) $agora->format('G') >= HORA_LEMBRETE_DO_DIA ? 'd0' : null;
    }
    if ($c['status'] !== 'agendada') return null;          // quem já confirmou só recebe o do dia
    if ($dias >= 1 && $dias <= 3) return 'd3';
    if ($dias >= 4 && $dias <= 7) return 'd7';
    return null;
}

// Percorre as consultas e envia o que estiver devido. $agora pode ser uma data simulada (demo).
function processar_lembretes(PDO $pdo, DateTime $agora): array {
    $st = $pdo->prepare(
        "SELECT c.id AS consulta_id, c.numero, c.data_hora, c.status,
                g.id AS gestante_id, us.nome, us.nome_social, us.email, g.telefone, g.aceita_contato, un.nome AS unidade_nome
         FROM consultas c
         JOIN gestantes g ON g.id = c.gestante_id
         JOIN usuarios us ON us.id = g.usuario_id
         JOIN unidades un ON un.id = g.unidade_id
         WHERE c.status IN ('agendada','confirmada')
           AND c.data_hora > ? AND c.data_hora <= ? + INTERVAL 8 DAY
         ORDER BY c.data_hora"
    );
    $agora_sql = $agora->format('Y-m-d H:i:s');
    $st->execute([$agora_sql, $agora_sql]);

    // Só conta como "já enviado" o que saiu de verdade; simulados e falhas podem ser tentados de novo
    // (no WhatsApp simulado, "simulado" também conta, para não repetir a mensagem a cada rodada da Cron)
    $ja = $pdo->prepare("SELECT 1 FROM lembretes WHERE consulta_id = ? AND tipo = ? AND canal = ?
                         AND (status = 'enviado' OR (canal = 'whatsapp' AND status = 'simulado'))");
    $grava = $pdo->prepare(
        'INSERT INTO lembretes (consulta_id, tipo, canal, enviado_em, status, destino) VALUES (?, ?, ?, NOW(), ?, ?)
         ON DUPLICATE KEY UPDATE enviado_em = NOW(), status = VALUES(status), destino = VALUES(destino)'
    );
    $resumo = [];

    foreach ($st->fetchAll() as $c) {
        if (isset($c['aceita_contato']) && (int) $c['aceita_contato'] === 0) continue;   // respeita quem não quer contato
        $tipo = tipo_devido($c, $agora);
        if (!$tipo) continue;
        $m = texto_lembrete($pdo, $tipo, $c);
        $nome = $c['nome_social'] ?: explode(' ', $c['nome'])[0];

        foreach (CANAIS_ATIVOS as $canal) {
            $ja->execute([$c['consulta_id'], $tipo, $canal]);
            if ($ja->fetchColumn()) continue;
            $r = $canal === 'email'
                ? enviar_email($pdo, $c['email'], $m, $nome)
                : enviar_lembrete_whatsapp($pdo, $c['telefone'], $tipo, $m, $nome, (int) $c['consulta_id'], (int) $c['gestante_id']);
            if ($r === null) continue;
            $grava->execute([$c['consulta_id'], $tipo, $canal, $r[0], $r[1]]);
            $resumo[] = ['nome' => $nome, 'tipo' => $tipo, 'canal' => $canal, 'status' => $r[0]];
        }
    }
    return $resumo;
}
