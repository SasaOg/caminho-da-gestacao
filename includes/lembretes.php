<?php
// Régua de lembretes, a mesma para todos os canais (e-mail e WhatsApp)
//   7 dias antes: pede confirmação (só se ainda não confirmou)
//   3 dias antes: só para quem ainda não confirmou
//   No dia:       lembrete com horário e local
require_once __DIR__ . '/app.php';
require_once __DIR__ . '/consultas.php';
require_once __DIR__ . '/whatsapp.php';

const CANAIS_ATIVOS = ['email', 'whatsapp'];
const HORA_LEMBRETE_DO_DIA = 7;             // o lembrete do dia sai a partir das 7h

const NOMES_TIPO = ['d7' => '7 dias antes', 'd3' => '3 dias antes', 'd0' => 'No dia', 'falta' => 'Após falta'];
const DIAS_AVISO_FALTA = 10;                // mensagem de "sentimos sua falta" para faltas dos últimos 10 dias
const NOMES_CANAL = ['email' => 'E-mail', 'whatsapp' => 'WhatsApp', 'sms_simulado' => 'SMS'];

// Conteúdo do lembrete. $l precisa de: consulta_id, numero, data_hora, nome, nome_social, unidade_id.
// Devolve as partes do e-mail e o texto do WhatsApp.
function texto_lembrete(PDO $pdo, string $tipo, array $l): array {
    $nome = primeiro_nome($l['nome'], $l['nome_social']);
    $un = unidade_contato($pdo, (int) $l['unidade_id']);
    $quando = new DateTime($l['data_hora']);
    $dia = dia_semana($l['data_hora']) . ', ' . $quando->format('d/m');
    $hora = $quando->format('H\hi');
    $onde = $un['nome'] ?? '';
    $faltam = (int) (new DateTime('today'))->diff(new DateTime($quando->format('Y-m-d')))->format('%r%a');
    $em_quanto = $faltam === 1 ? 'amanhã' : "daqui a $faltam dias";

    $m = [
        'nome'      => $nome,
        'unidade'   => $un,
        'detalhes'  => ['Data' => ucfirst($dia) . '/' . $quando->format('Y'), 'Horário' => $hora, 'Local' => $onde . (!empty($un['endereco']) ? ' · ' . $un['endereco'] : '')],
        'botao'     => ['Confirmar presença', link_confirmar($pdo, (int) $l['consulta_id'])],
        'reagendar' => APP_URL . '/login.php',
    ];
    switch ($tipo) {
        case 'd7':
            $m['assunto']   = "Sua consulta do pré-natal: $dia, às $hora";
            $m['intro']     = "A sua {$l['numero']}ª consulta do pré-natal está marcada. Você vai? Confirme a sua presença com um toque.";
            $m['link_txt']  = ['Precisa mudar o dia?', 'Reagende pelo site'];
            $m['whatsapp']  = "Oi, $nome!\nA sua {$l['numero']}ª consulta do pré-natal está marcada para *$dia, às $hora*, em $onde.\n\nVocê vai?";
            break;
        case 'd3':
            $m['assunto']   = "Falta pouco: consulta $em_quanto, às $hora";
            $m['intro']     = "A sua consulta do pré-natal é $em_quanto e ainda não recebemos a sua confirmação. Você consegue ir?";
            $m['link_txt']  = ['Não vai conseguir?', 'Escolha outro horário pelo site'];
            $m['whatsapp']  = "Oi, $nome!\nA sua consulta do pré-natal é $em_quanto: *$dia, às $hora*, em $onde.\n\nAinda não recebemos a sua confirmação. Você consegue ir?";
            break;
        default: // d0
            $m['assunto']   = "Hoje tem consulta do pré-natal às $hora";
            $m['intro']     = 'Hoje é dia da sua consulta do pré-natal. Não esqueça de levar: ' . O_QUE_LEVAR_TEXTO . '.';
            $m['botao']     = null;
            $m['link_txt']  = ['Não vai conseguir ir?', 'Avise e reagende pelo site'];
            $m['whatsapp']  = "Oi, $nome! Hoje você tem consulta do pré-natal às *$hora*, em $onde.\n\nNão esqueça de levar:\n• " . implode("\n• ", O_QUE_LEVAR);
    }
    if (($l['tipo'] ?? 'prenatal') === 'puerperio') $m = texto_puerperio($m, (int) ($l['numero'] ?? 1));
    return $m;
}

// Consulta do puerpério: o mesmo lembrete, com as palavras e o que levar do pós-parto
function texto_puerperio(array $m, int $numero = 1): array {
    $troca = [
        "A sua {$numero}ª consulta do pré-natal" => 'A sua consulta do puerpério (pós-parto)',
        'consulta do pré-natal' => 'consulta do puerpério',
        'Acompanhar a gestação é importante para você e para o bebê' => 'Cuidar de você depois do parto é importante',
        'O pré-natal é importante para você e para o bebê' => 'Cuidar de você depois do parto é importante',
        "\n• Resultados de exames, se tiver" => "\n• Resultados de exames, se tiver\n• Caderneta da Criança, se o bebê for junto",
        'e os resultados de exames, se tiver' => 'os resultados de exames, se tiver, e a Caderneta da Criança, se o bebê for junto',
    ];
    foreach (['assunto', 'intro', 'whatsapp'] as $k) { if (isset($m[$k])) $m[$k] = strtr($m[$k], $troca); }
    return $m;
}

// Mensagem depois de uma falta, convidando a marcar de novo. $l: consulta_id, data_hora, nome, nome_social, unidade_id.
function texto_falta(PDO $pdo, array $l): array {
    $nome = primeiro_nome($l['nome'], $l['nome_social']);
    $un = unidade_contato($pdo, (int) $l['unidade_id']);
    $quando = (new DateTime($l['data_hora']))->format('d/m/Y \à\s H\hi');   // sem data_br(): a Cron não carrega auth.php
    $m = [
        'nome'      => $nome,
        'unidade'   => $un,
        'assunto'   => 'Sentimos sua falta na consulta do pré-natal',
        'intro'     => 'Você não pôde ir à sua última consulta do pré-natal. Está tudo bem? Acompanhar a gestação é importante para você e para o bebê. Vamos marcar de novo?',
        'detalhes'  => ['Consulta' => $quando, 'Local' => $un['nome'] ?? ''],
        'botao'     => ['Marcar nova consulta', APP_URL . '/login.php'],
        'reagendar' => APP_URL . '/login.php',
        'link_txt'  => null,
        'whatsapp'  => "Oi, $nome! Sentimos sua falta na consulta de *$quando*.\nEstá tudo bem? O pré-natal é importante para você e para o bebê. Vamos marcar de novo?",
    ];
    return ($l['tipo'] ?? 'prenatal') === 'puerperio' ? texto_puerperio($m) : $m;
}

// E-mail no formato dos e-mails de relacionamento: centralizado, 600px, tabelas e estilos em linha
// (é o que funciona no Gmail, Outlook e celulares).
function email_html(array $m): string {
    $x = fn($t) => htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8');
    $un = $m['unidade'] ?? [];
    $roxo = '#5a3d8a'; $escuro = '#3b2560';
    $discreta = !empty($m['discreta']);

    $detalhes = '';
    foreach ($m['detalhes'] as $rotulo => $valor) {
        $detalhes .= '<tr><td style="padding:8px 0;font-size:14px;color:#665c75;width:90px;vertical-align:top">' . $x($rotulo) . '</td>'
                   . '<td style="padding:8px 0;font-size:16px;color:#231c2e;font-weight:bold">' . $x($valor) . '</td></tr>';
    }
    $botao = '';
    if ($m['botao']) {
        $botao = '<tr><td align="center" style="padding:8px 40px 6px">'
               . '<a href="' . $x($m['botao'][1]) . '" style="display:inline-block;background:' . $roxo . ';color:#ffffff;font-size:18px;'
               . 'font-weight:bold;text-decoration:none;padding:16px 44px;border-radius:10px">' . $x($m['botao'][0]) . '</a></td></tr>';
    }
    $contato = [];
    if (!empty($un['telefone'])) $contato[] = 'pelo telefone <a href="tel:' . preg_replace('/\D/', '', $un['telefone']) . '" style="color:' . $roxo . ';font-weight:bold">' . $x($un['telefone']) . '</a>';
    if (!empty($un['whatsapp'])) $contato[] = 'pelo WhatsApp <strong>' . $x($un['whatsapp']) . '</strong>';

    return '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
     . '<body style="margin:0;padding:0;background:#f3eff8">'
     . '<div style="display:none;max-height:0;overflow:hidden">' . $x($m['intro']) . '</div>'
     . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3eff8"><tr><td align="center" style="padding:28px 12px">'
     . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;color:#231c2e">'
     // Cabeçalho
     . '<tr><td align="center" style="background:' . $escuro . ';padding:30px 24px">'
     . '<div style="font-size:28px;font-weight:bold;color:#ffffff;letter-spacing:.3px">' . $x($discreta ? ($un['nome'] ?? 'Sua unidade de saúde') : 'Caminho da Gestação') . '</div>'
     . '<div style="font-size:15px;color:#d8c9ec;margin-top:6px">' . ($discreta ? 'Lembrete de consulta' : 'Acompanhamento do pré-natal') . '</div></td></tr>'
     // Mensagem
     . '<tr><td style="padding:34px 40px 6px">'
     . '<h1 style="font-size:24px;line-height:1.3;margin:0 0 12px;color:' . $escuro . '">Oi, ' . $x($m['nome']) . '!</h1>'
     . '<p style="font-size:17px;line-height:1.6;margin:0 0 22px">' . $x($m['intro']) . '</p>'
     . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#efe9f6;border-radius:10px">'
     . '<tr><td style="padding:14px 20px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $detalhes . '</table></td></tr></table>'
     . '</td></tr>'
     . '<tr><td style="height:22px"></td></tr>'
     . $botao
     . (!empty($m['link_txt']) ? '<tr><td align="center" style="padding:14px 40px 30px;font-size:15px;color:#665c75">' . $x($m['link_txt'][0])
        . ' <a href="' . $x($m['reagendar']) . '" style="color:' . $roxo . ';font-weight:bold">' . $x($m['link_txt'][1]) . '</a></td></tr>'
        : '<tr><td style="height:26px"></td></tr>')
     // Contato da unidade
     . ($un ? '<tr><td style="padding:22px 40px;background:#f8f6fb;border-top:1px solid #e8e1f0;font-size:15px;line-height:1.6;color:#3f3550">'
        . '<strong style="color:' . $escuro . '">Precisa de outras informações?</strong><br>'
        . 'Fale com a ' . $x($un['nome']) . ($contato ? ' ' . implode(' ou ', $contato) : '') . '.'
        . (!empty($un['horario']) ? '<br><span style="color:#665c75;font-size:14px">' . $x($un['horario']) . '</span>' : '')
        . '</td></tr>' : '')
     // Rodapé
     . '<tr><td align="center" style="padding:20px 40px 26px;font-size:12px;line-height:1.6;color:#958aa3">'
     . ($discreta ? '' : 'Caminho da Gestação · Acompanhamento do pré-natal na Atenção Primária à Saúde<br>')
     . 'Mensagem automática de um protótipo com dados fictícios (Hackathon Tech Girls).<br>'
     . 'Não substitui o acompanhamento da equipe de saúde. Em emergência, ligue 192 (SAMU).</td></tr>'
     . '</table></td></tr></table></body></html>';
}

// Envia um e-mail. Contas de teste (@demo.com):
//   - as personagens da apresentação (recebe_email_demo) vão para o e-mail da demonstração;
//   - as demais ficam só registradas no histórico, sem envio.
// Devolve [status, destino] ou null (ainda não dá para enviar: falta o e-mail da demonstração).
function enviar_email(PDO $pdo, string $para, array $m, string $nome_pessoa, bool $recebe_demo = false): ?array {
    $assunto = $m['assunto'];
    if (substr($para, -9) === '@demo.com') {
        if (!$recebe_demo) { return ['simulado', $para]; }
        $demo = config_ler($pdo, 'email_demo');
        if (!$demo) { return null; }
        $assunto = "[Demo · $nome_pessoa] " . $assunto;
        $para = $demo;
    }
    // Se o Brevo estiver configurado (config/email.php), envia por ele; senão, tenta o mail() do servidor
    if (brevo_configurado()) {
        $remetente = !empty($m['discreta']) ? ($m['unidade']['nome'] ?? 'Sua unidade de saúde') : APP_NOME;
        return [enviar_brevo($para, $assunto, email_html($m), $remetente) ? 'enviado' : 'falhou', $para];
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
function enviar_brevo(string $para, string $assunto, string $html, string $remetente = APP_NOME): bool {
    global $pdo;
    $corpo = json_encode([
        'sender'      => ['name' => $remetente, 'email' => BREVO_REMETENTE],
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

// Canais que a própria pessoa escolheu (consentimento por canal)
function canais_da_pessoa(array $c): array {
    $pref = $c['canal_lembrete'] ?? 'ambos';
    if ($pref === 'nenhum') return [];
    return array_values(array_filter(CANAIS_ATIVOS, fn($canal) => $pref === 'ambos' || $pref === $canal));
}

// Mensagem discreta: o aviso não revela a gestação em quem olhar a tela do celular ou a caixa de entrada
function mensagem_discreta(array $m): array {
    $troca = [
        'consulta do pré-natal' => 'consulta', 'Consulta do pré-natal' => 'Consulta', 'do pré-natal' => '', 'pré-natal' => 'consulta',
        'Caderneta da Gestante (a impressa ou a do app Meu SUS Digital)' => 'Caderneta (a impressa ou a do app)',
        "\n• Caderneta da Criança, se o bebê for junto" => '', ', e a Caderneta da Criança, se o bebê for junto' => '',
        'A sua consulta do puerpério (pós-parto)' => 'A sua consulta', 'consulta do puerpério' => 'consulta',
        'Cuidar de você depois do parto é importante' => 'Cuidar de você é importante',
        'a Caderneta da Gestante (a impressa ou a do app Meu SUS Digital)' => 'a sua caderneta (a impressa ou a do app)',
        'Caderneta da Gestante' => 'caderneta', 'gestação' => 'acompanhamento',
        'Acompanhar a gestação é importante para você e para o bebê' => 'Fazer o acompanhamento é importante para você',
        'O pré-natal é importante para você e para o bebê' => 'O acompanhamento é importante para você',
        'para você e para o bebê' => 'para você', 'o bebê' => 'você', 'gestante' => 'paciente',
    ];
    foreach (['assunto', 'intro', 'whatsapp'] as $k) {
        if (isset($m[$k])) $m[$k] = preg_replace('/ {2,}/', ' ', strtr($m[$k], $troca));
    }
    $m['discreta'] = true;   // o e-mail sai com o nome da unidade, sem "Caminho da Gestação" no remetente e no topo
    return $m;
}

// Percorre as consultas e envia o que estiver devido. $agora pode ser uma data simulada (demonstração).
function processar_lembretes(PDO $pdo, DateTime $agora): array {
    $st = $pdo->prepare(
        "SELECT c.id AS consulta_id, c.numero, c.data_hora, c.status,
                g.id AS gestante_id, g.unidade_id, g.recebe_email_demo, us.nome, us.nome_social, us.email, g.telefone, g.aceita_contato, un.nome AS unidade_nome,
                g.canal_lembrete, g.mensagem_discreta, c.tipo
         FROM consultas c
         JOIN gestantes g ON g.id = c.gestante_id
         JOIN usuarios us ON us.id = g.usuario_id
         JOIN unidades un ON un.id = g.unidade_id
         WHERE c.status IN ('agendada','confirmada') AND g.situacao IN ('acompanhamento','puerperio')
           AND c.data_hora > ? AND c.data_hora <= ? + INTERVAL 8 DAY
         ORDER BY c.data_hora"
    );
    $agora_sql = $agora->format('Y-m-d H:i:s');
    $st->execute([$agora_sql, $agora_sql]);

    // Conta como "já enviado" o que saiu ou foi registrado; só as falhas são tentadas de novo
    $ja = $pdo->prepare("SELECT 1 FROM lembretes WHERE consulta_id = ? AND tipo = ? AND canal = ? AND status IN ('enviado','simulado')");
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
        if (!empty($c['mensagem_discreta'])) $m = mensagem_discreta($m);
        $nome = primeiro_nome($c['nome'], $c['nome_social']);

        foreach (canais_da_pessoa($c) as $canal) {
            $ja->execute([$c['consulta_id'], $tipo, $canal]);
            if ($ja->fetchColumn()) continue;
            $r = $canal === 'email'
                ? enviar_email($pdo, $c['email'], $m, $nome, (bool) $c['recebe_email_demo'])
                : enviar_lembrete_whatsapp($pdo, $c['telefone'], $tipo, $m, $nome, (int) $c['consulta_id'], (int) $c['gestante_id']);
            if ($r === null) continue;
            $grava->execute([$c['consulta_id'], $tipo, $canal, $r[0], $r[1]]);
            $resumo[] = ['nome' => $nome, 'tipo' => $tipo, 'canal' => $canal, 'status' => $r[0]];
        }
    }
    // Depois de uma falta (sem nova consulta marcada): convite para marcar de novo, uma vez por falta
    $st = $pdo->prepare(
        "SELECT c.id AS consulta_id, c.data_hora, g.id AS gestante_id, g.unidade_id, g.recebe_email_demo,
                us.nome, us.nome_social, us.email, g.telefone, g.aceita_contato, g.canal_lembrete, g.mensagem_discreta, c.tipo
         FROM consultas c JOIN gestantes g ON g.id = c.gestante_id JOIN usuarios us ON us.id = g.usuario_id
         WHERE c.status = 'falta' AND g.situacao IN ('acompanhamento','puerperio') AND c.data_hora <= ? AND c.data_hora >= ? - INTERVAL " . DIAS_AVISO_FALTA . " DAY
           AND NOT EXISTS (SELECT 1 FROM consultas d WHERE d.gestante_id = c.gestante_id AND d.data_hora > c.data_hora
                           AND d.status IN ('agendada','confirmada','realizada'))"
    );
    $st->execute([$agora_sql, $agora_sql]);
    foreach ($st->fetchAll() as $c) {
        if ((int) $c['aceita_contato'] === 0) continue;
        $m = texto_falta($pdo, $c);
        if (!empty($c['mensagem_discreta'])) $m = mensagem_discreta($m);
        foreach (canais_da_pessoa($c) as $canal) {
            $ja->execute([$c['consulta_id'], 'falta', $canal]);
            if ($ja->fetchColumn()) continue;
            $r = $canal === 'email'
                ? enviar_email($pdo, $c['email'], $m, $m['nome'], (bool) $c['recebe_email_demo'])
                : enviar_lembrete_whatsapp($pdo, $c['telefone'], 'falta', $m, $m['nome'], (int) $c['consulta_id'], (int) $c['gestante_id']);
            if ($r === null) continue;
            $grava->execute([$c['consulta_id'], 'falta', $canal, $r[0], $r[1]]);
            $resumo[] = ['nome' => $m['nome'], 'tipo' => 'falta', 'canal' => $canal, 'status' => $r[0]];
        }
    }
    return $resumo;
}
