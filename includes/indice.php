<?php
// Índice de atenção: soma de sinais, teto 5. Serve SÓ para ordenar o contato da equipe e lembrar dos apoios,
// nunca para punir e nunca como critério clínico. Pesa mais o que a equipe ainda pode mudar agora.
//   Relatou sinal de alerta no WhatsApp (sangramento, dor forte...) ... +5
//   Sem consulta marcada ............................................. +3
//   Faltou e ainda não remarcou ...................................... +2
//   Pediu que a equipe ligue ......................................... +2
//   Não confirmou a próxima consulta (em até 7 dias) ................. +2
//   Fora do ritmo das 7 consultas para a semana de gestação .......... +1
//   Faltou antes, mas já remarcou .................................... +1
//   Relatou dificuldade de transporte ................................ +1
//   Começou o pré-natal depois de 12 semanas ......................... +1
//   Adolescente (menos de 20 anos) ................................... +1
// Faixas: 0 a 2 normal · 3 e 4 atenção · 5 prioridade.
// Entram na busca ativa: quem está sem consulta, não confirmou, pediu ligação, relatou alerta ou tem índice 4 ou 5.

// Ritmo das 7 consultas: referência simplificada a partir do calendário do Ministério da Saúde
// (1ª consulta até 12 semanas; mensais até 28, quinzenais até 36 e semanais depois).
function consultas_esperadas(int $semanas): int {
    if ($semanas < 12) return 0;
    if ($semanas < 14) return 1;
    if ($semanas < 20) return 2;
    if ($semanas < 26) return 3;
    if ($semanas < 30) return 4;
    if ($semanas < 34) return 5;
    if ($semanas < 37) return 6;
    return 7;
}

const TEXTO_MOTIVO_CURTO = [
    'horario' => 'horário', 'transporte' => 'transporte', 'trabalho' => 'trabalho',
    'filhos' => 'filhos', 'outros' => 'outros',
];

function calcular_indice(PDO $pdo, array $g): array {
    $gid = (int) $g['id'];
    $conta = [];   // [texto, pontos]: a conta fica visível para a equipe

    // Próxima consulta marcada
    $st = $pdo->prepare("SELECT MIN(data_hora) FROM consultas WHERE gestante_id = ? AND status IN ('agendada','confirmada') AND data_hora >= NOW()");
    $st->execute([$gid]);
    $proxima = $st->fetchColumn() ?: null;

    // Sinal de alerta relatado pelo WhatsApp e ainda sem contato da equipe
    $st = $pdo->prepare("SELECT MIN(criado_em) FROM pedidos_retorno WHERE gestante_id = ? AND atendido = FALSE AND tipo = 'alerta'");
    $st->execute([$gid]);
    $alerta = $st->fetchColumn() ?: null;
    if ($alerta) $conta[] = ['Relatou sinal de alerta no WhatsApp', 5];

    if (!$proxima) $conta[] = ['Sem consulta marcada', 3];

    // Faltas sem consulta realizada depois
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM consultas f WHERE f.gestante_id = ? AND f.status = 'falta'
         AND NOT EXISTS (SELECT 1 FROM consultas r WHERE r.gestante_id = f.gestante_id
                         AND r.status = 'realizada' AND r.data_hora > f.data_hora)"
    );
    $st->execute([$gid]);
    if ($st->fetchColumn() > 0) $conta[] = $proxima ? ['Faltou antes, mas já remarcou', 1] : ['Faltou e ainda não remarcou', 2];

    $st = $pdo->prepare("SELECT MIN(criado_em) FROM pedidos_retorno WHERE gestante_id = ? AND atendido = FALSE AND tipo = 'retorno'");
    $st->execute([$gid]);
    $pediu_retorno = $st->fetchColumn() ?: null;
    if ($pediu_retorno) $conta[] = ['Pediu que a equipe ligue', 2];

    $st = $pdo->prepare("SELECT COUNT(*) FROM consultas WHERE gestante_id = ? AND status = 'agendada' AND data_hora >= NOW() AND data_hora <= NOW() + INTERVAL 7 DAY");
    $st->execute([$gid]);
    $nao_confirmou = $st->fetchColumn() > 0;
    if ($nao_confirmou) $conta[] = ['Não confirmou a próxima consulta', 2];

    $semanas = semanas_gestacao($g['dum']);
    $st = $pdo->prepare("SELECT COUNT(*) FROM consultas WHERE gestante_id = ? AND status = 'realizada'");
    $st->execute([$gid]);
    $feitas = (int) $st->fetchColumn();
    $esperadas = consultas_esperadas($semanas);
    $no_ritmo = $feitas >= $esperadas;
    if (!$no_ritmo) $conta[] = ["Fora do ritmo das 7 consultas ($feitas de $esperadas esperadas para $semanas semanas)", 1];

    $st = $pdo->prepare(
        "SELECT (SELECT COUNT(*) FROM consultas WHERE gestante_id = ? AND motivo_reagendamento = 'transporte')
              + (SELECT COUNT(*) FROM contatos_busca_ativa WHERE gestante_id = ? AND motivo_relatado = 'transporte')"
    );
    $st->execute([$gid, $gid]);
    if ($st->fetchColumn() > 0) $conta[] = ['Dificuldade de transporte', 1];

    if ($g['data_primeira_consulta']) {
        $sem_1a = intdiv((new DateTime($g['dum']))->diff(new DateTime($g['data_primeira_consulta']))->days, 7);
        if ($sem_1a > 12) $conta[] = ["Começou o pré-natal com $sem_1a semanas", 1];
    }

    if (idade($g['data_nascimento']) < 20) $conta[] = ['Adolescente', 1];

    $soma = array_sum(array_column($conta, 1));
    $pontos = min($soma, 5);
    $faixa = $pontos >= 5 ? 'prioridade' : ($pontos >= 3 ? 'atencao' : 'ok');
    // Chips: tudo menos "Sem consulta marcada" (que já aparece como situação)
    $motivos = array_values(array_filter(array_column($conta, 0), fn($t) => $t !== 'Sem consulta marcada'));

    return [
        'pontos'        => $pontos,
        'soma'          => $soma,
        'faixa'         => $faixa,
        'conta'         => $conta,
        'motivos'       => $motivos,
        'proxima'       => $proxima,
        'sem_consulta'  => !$proxima,
        'nao_confirmou' => $nao_confirmou,
        'pediu_retorno' => $pediu_retorno,
        'alerta'        => $alerta,
        'no_ritmo'      => $no_ritmo,
        'esperadas'     => $esperadas,
        'busca_ativa'   => !$proxima || $nao_confirmou || $pediu_retorno || $alerta || $pontos >= 4,
    ];
}

function rotulo_faixa(string $faixa): string {
    return ['prioridade' => 'Prioridade', 'atencao' => 'Atenção', 'ok' => 'Normal'][$faixa];
}

// Gestantes que o profissional pode ver: enfermagem vê toda a unidade; agente, só a sua microárea
function gestantes_visiveis(PDO $pdo, array $u, ?int $so_id = null): array {
    $sql = "SELECT g.*, us.nome, us.nome_social, us.email,
                   (SELECT COUNT(*) FROM consultas c WHERE c.gestante_id = g.id AND c.status = 'realizada') AS feitas
            FROM gestantes g JOIN usuarios us ON us.id = g.usuario_id
            WHERE g.unidade_id = ?" . ($so_id === null ? " AND g.situacao = 'acompanhamento'" : '');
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
