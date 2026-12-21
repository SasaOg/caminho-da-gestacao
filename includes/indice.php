<?php
// Índice de atenção: soma de sinais, teto 5. Serve SÓ para oferecer contato e apoio, nunca para punir.
//   Faltou e ainda não voltou a ser atendida ... +3
//   Captação tardia (1ª consulta depois de 12 semanas) ... +2
//   Relatou dificuldade de transporte ... +2
//   Não respondeu aos lembretes ... +2
//   Adolescente (menos de 20 anos) ... +1
// Faixas: 0–2 normal · 3–4 atenção · 5 prioridade

const TEXTO_APOIO_SOCIAL = [
    'cras'     => 'Acompanhada pelo CRAS',
    'bvg'      => 'Pode ter direito ao Benefício Variável Gestante (BVG) — orientar a procurar o CRAS',
    'cras_bvg' => 'Acompanhada pelo CRAS · pode ter direito ao BVG',
];

const TEXTO_MOTIVO_CURTO = [
    'horario' => 'horário', 'transporte' => 'transporte', 'trabalho' => 'trabalho',
    'filhos' => 'filhos', 'outros' => 'outros',
];

function calcular_indice(PDO $pdo, array $g): array {
    $gid = (int) $g['id'];
    $pontos = 0;
    $motivos = [];

    // Faltou e não teve consulta realizada depois da falta
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM consultas f WHERE f.gestante_id = ? AND f.status = 'falta'
         AND NOT EXISTS (SELECT 1 FROM consultas r WHERE r.gestante_id = f.gestante_id
                         AND r.status = 'realizada' AND r.data_hora > f.data_hora)"
    );
    $st->execute([$gid]);
    if ($st->fetchColumn() > 0) { $pontos += 3; $motivos[] = 'Faltou à consulta'; }

    // Captação tardia
    if ($g['data_primeira_consulta']) {
        $sem_1a = intdiv((new DateTime($g['dum']))->diff(new DateTime($g['data_primeira_consulta']))->days, 7);
        if ($sem_1a > 12) { $pontos += 2; $motivos[] = "Começou o pré-natal com $sem_1a semanas"; }
    }

    // Transporte: informado pela gestante ao reagendar ou pela equipe na busca ativa
    $st = $pdo->prepare(
        "SELECT (SELECT COUNT(*) FROM consultas WHERE gestante_id = ? AND motivo_reagendamento = 'transporte')
              + (SELECT COUNT(*) FROM contatos_busca_ativa WHERE gestante_id = ? AND motivo_relatado = 'transporte')"
    );
    $st->execute([$gid, $gid]);
    if ($st->fetchColumn() > 0) { $pontos += 2; $motivos[] = 'Dificuldade de transporte'; }

    // Não respondeu: próxima consulta em até 7 dias ainda sem confirmação (já recebeu o lembrete de 7 dias)
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM consultas WHERE gestante_id = ? AND status = 'agendada'
         AND data_hora >= NOW() AND data_hora <= NOW() + INTERVAL 7 DAY"
    );
    $st->execute([$gid]);
    $nao_confirmou = $st->fetchColumn() > 0;
    if ($nao_confirmou) { $pontos += 2; $motivos[] = 'Não confirmou a próxima consulta'; }

    // Adolescente
    if (idade($g['data_nascimento']) < 20) { $pontos += 1; $motivos[] = 'Adolescente'; }

    // Tem consulta marcada daqui para frente?
    $st = $pdo->prepare(
        "SELECT MIN(data_hora) FROM consultas WHERE gestante_id = ? AND status IN ('agendada','confirmada') AND data_hora >= NOW()"
    );
    $st->execute([$gid]);
    $proxima = $st->fetchColumn() ?: null;

    $pontos = min($pontos, 5);
    $faixa = $pontos >= 5 ? 'prioridade' : ($pontos >= 3 ? 'atencao' : 'ok');

    return [
        'pontos'        => $pontos,
        'faixa'         => $faixa,
        'motivos'       => $motivos,
        'proxima'       => $proxima,
        'sem_consulta'  => !$proxima,
        'nao_confirmou' => $nao_confirmou,
        // Entra na busca ativa quem está sem consulta marcada ou não confirmou a próxima
        'busca_ativa'   => !$proxima || $nao_confirmou,
    ];
}

function rotulo_faixa(string $faixa): string {
    return ['prioridade' => 'Prioridade', 'atencao' => 'Atenção', 'ok' => 'Normal'][$faixa];
}

// Gestantes que o profissional pode ver: enfermagem → toda a unidade; agente → só a sua microárea
function gestantes_visiveis(PDO $pdo, array $u, ?int $so_id = null): array {
    $sql = "SELECT g.*, us.nome, us.nome_social, us.email,
                   (SELECT COUNT(*) FROM consultas c WHERE c.gestante_id = g.id AND c.status = 'realizada') AS feitas
            FROM gestantes g JOIN usuarios us ON us.id = g.usuario_id
            WHERE g.unidade_id = ?";
    $params = [$u['unidade_id']];
    if ($u['perfil'] === 'agente') { $sql .= ' AND g.microarea = ?'; $params[] = $u['microarea']; }
    if ($so_id !== null)          { $sql .= ' AND g.id = ?';        $params[] = $so_id; }
    $st = $pdo->prepare($sql . ' ORDER BY us.nome');
    $st->execute($params);
    return $st->fetchAll();
}

function nome_gestante(array $g): string {
    return $g['nome_social'] ?: $g['nome'];
}
