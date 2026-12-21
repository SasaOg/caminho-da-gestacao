<?php
// Puerpério: os 42 dias depois do parto. O cuidado continua com a mesma equipe:
// visita domiciliar do agente na primeira semana e consulta do puerpério até 42 dias.
require_once __DIR__ . '/consultas.php';

const PUERPERIO_DIAS = 42;
const VISITA_ATE_DIAS = 7;

// Orientações para a pessoa no pós-parto (referência: Caderneta da Gestante e Caderneta da Criança, Ministério da Saúde)
const ORIENTACOES_PUERPERIO = [
    ['Consulta do puerpério', 'É para cuidar de você: recuperação do parto, pressão, pontos, amamentação e planejamento reprodutivo. Vá mesmo se estiver tudo bem.'],
    ['Primeira ida à unidade com o bebê', 'Entre o 3º e o 5º dia de vida, leve o bebê e a Caderneta da Criança à unidade de saúde. É quando se faz o teste do pezinho, e a equipe avalia você e o bebê.'],
    ['Vacinas do bebê', 'BCG e hepatite B logo depois do nascimento. As próximas ficam na Caderneta da Criança, que também aparece no app Meu SUS Digital.'],
    ['Amamentação', 'O leite materno é o único alimento de que o bebê precisa até os 6 meses. Se doer, rachar ou o bebê não pegar o peito, procure a unidade: a equipe ajuda.'],
];

// Documentos do bebê: o que a pessoa recebe na maternidade e o que precisa providenciar
// (fontes: Lei 6.015/1973, art. 50; cartilhas de registro civil do Ministério dos Direitos Humanos)
const DOCUMENTOS_BEBE = [
    ['Declaração de Nascido Vivo (DNV)', 'A maternidade entrega este papel. Guarde bem: é com ele que se faz o registro.'],
    ['Certidão de nascimento', 'Feita no cartório com a DNV e um documento seu. É gratuita. O prazo é de 15 dias depois do parto, ou 45 dias quando é a mãe quem registra (até 3 meses se o cartório ficar a mais de 30 km). Algumas maternidades têm cartório dentro.'],
    ['Caderneta da Criança', 'Também é entregue na maternidade. Leve em toda consulta e vacina do bebê. Ela aparece ainda no app Meu SUS Digital.'],
    ['Cartão do SUS do bebê', 'Peça na unidade de saúde levando a certidão de nascimento.'],
];

// O que levar na consulta do puerpério
const O_QUE_LEVAR_PUERPERIO = [
    'Caderneta da Gestante (a impressa ou a do app Meu SUS Digital)',
    'Cartão do SUS ou CPF',
    'Documento com foto',
    'Se o bebê for junto: a Caderneta da Criança',
];

const SINAIS_ALERTA_PUERPERIO = [
    'Febre',
    'Sangramento muito forte ou com cheiro ruim',
    'Dor forte na barriga ou nos pontos',
    'Mama vermelha, quente e dolorida, com febre',
    'Dor de cabeça forte ou falta de ar',
    'Tristeza ou desânimo que não passam',
];

// Pessoas no puerpério que o profissional acompanha (mesma regra de área do pré-natal)
function puerperas_visiveis(PDO $pdo, array $u): array {
    $sql = "SELECT g.*, us.nome, us.nome_social, us.email
            FROM gestantes g JOIN usuarios us ON us.id = g.usuario_id
            WHERE g.unidade_id = ? AND g.situacao = 'puerperio' AND g.data_parto >= CURDATE() - INTERVAL " . PUERPERIO_DIAS . " DAY";
    $params = [$u['unidade_id']];
    if ($u['perfil'] === 'agente') { $sql .= ' AND g.microarea = ?'; $params[] = $u['microarea']; }
    $st = $pdo->prepare($sql . ' ORDER BY g.data_parto DESC');
    $st->execute($params);
    return $st->fetchAll();
}

// Situação do puerpério: dias desde o parto, visita domiciliar e consulta do puerpério
function situacao_puerperio(PDO $pdo, array $g): array {
    $dias = (int) (new DateTime($g['data_parto']))->diff(new DateTime('today'))->days;
    $st = $pdo->prepare("SELECT MIN(criado_em) FROM contatos_busca_ativa WHERE gestante_id = ? AND tipo = 'visita' AND resultado <> 'nao_encontrada' AND criado_em >= ?");
    $st->execute([$g['id'], $g['data_parto']]);
    $visita = $st->fetchColumn() ?: null;
    $st = $pdo->prepare("SELECT * FROM consultas WHERE gestante_id = ? AND tipo = 'puerperio' AND status <> 'reagendada' ORDER BY data_hora DESC LIMIT 1");
    $st->execute([$g['id']]);
    $consulta = $st->fetch() ?: null;

    $pend = [];
    if (!$visita) $pend[] = $dias <= VISITA_ATE_DIAS ? 'Visita domiciliar da primeira semana' : 'Visita domiciliar atrasada (era na primeira semana)';
    if (!$consulta) $pend[] = 'Consulta do puerpério não marcada';
    elseif ($consulta['status'] === 'falta') $pend[] = 'Faltou à consulta do puerpério';
    elseif ($consulta['status'] === 'agendada') $pend[] = 'Consulta do puerpério sem confirmação';

    $txt_consulta = !$consulta ? 'Não marcada' : [
        'realizada' => 'Realizada em ' . date('d/m', strtotime($consulta['data_hora'])),
        'confirmada' => 'Confirmada para ' . date('d/m \à\s H\hi', strtotime($consulta['data_hora'])),
        'agendada' => 'Marcada para ' . date('d/m \à\s H\hi', strtotime($consulta['data_hora'])) . ', sem confirmação',
        'falta' => 'Faltou em ' . date('d/m', strtotime($consulta['data_hora'])),
        'cancelada' => 'Cancelada',
    ][$consulta['status']] ?? $consulta['status'];

    return [
        'dias'        => $dias,
        'visita'      => $visita,
        'consulta'    => $consulta,
        'txt_consulta'=> $txt_consulta,
        'pendencias'  => $pend,
        // Na rota do agente: visita ainda não feita ou falta na consulta do puerpério
        'na_rota'     => !$visita || ($consulta && $consulta['status'] === 'falta'),
    ];
}

// Marca a consulta do puerpério no primeiro horário livre a partir do 7º dia depois do parto
function marcar_consulta_puerperio(PDO $pdo, int $gestante_id, int $unidade_id, string $data_parto): ?string {
    $minimo = (new DateTime($data_parto))->modify('+7 days')->format('Y-m-d 00:00:00');
    foreach (horarios_livres($pdo, $unidade_id, 40) as $h) {
        if ($h >= $minimo) {
            $pdo->prepare("INSERT INTO consultas (gestante_id, numero, tipo, data_hora, status) VALUES (?, 1, 'puerperio', ?, 'agendada')")
                ->execute([$gestante_id, $h]);
            return $h;
        }
    }
    return null;
}

// Cartão de orientações para a pessoa no pós-parto
function card_orientacoes_puerperio(): string {
    $h = '<div class="cartao orientacoes"><h2 style="margin-top:0">Cuidados depois do parto</h2><ul>';
    foreach (ORIENTACOES_PUERPERIO as [$titulo, $texto]) $h .= '<li><strong>' . e($titulo) . '.</strong> ' . e($texto) . '</li>';
    $h .= '</ul><div class="alerta-suave"><strong>Fique de olho nestes sinais</strong><ul>';
    foreach (SINAIS_ALERTA_PUERPERIO as $sinal) $h .= '<li>' . e($sinal) . '</li>';
    $h .= '</ul>Se notar algum deles, procure a sua unidade de saúde ou a maternidade. Em emergência, ligue 192 (SAMU).</div>'
        . '<p class="rotulo" style="margin:10px 0 0">Estas orientações não substituem a avaliação da sua equipe de saúde.</p></div>';
    return $h;
}

// Cartão dos documentos do bebê
function card_documentos_bebe(): string {
    $h = '<div class="cartao orientacoes"><h2 style="margin-top:0">Documentos do bebê</h2><ul>';
    foreach (DOCUMENTOS_BEBE as [$titulo, $texto]) $h .= '<li><strong>' . e($titulo) . '.</strong> ' . e($texto) . '</li>';
    return $h . '</ul></div>';
}

// O que levar na consulta do puerpério
function card_o_que_levar_puerperio(bool $hoje = false): string {
    $h = '<div class="cartao o-que-levar"><h2 style="margin-top:0">' . ($hoje ? 'Sua consulta é hoje. Não esqueça de levar' : 'O que levar na consulta do puerpério') . '</h2><ul>';
    foreach (O_QUE_LEVAR_PUERPERIO as $item) $h .= '<li>' . e($item) . '</li>';
    return $h . '</ul></div>';
}
