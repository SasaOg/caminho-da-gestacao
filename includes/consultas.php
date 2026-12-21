<?php
// Regras de agendamento usadas pela pessoa gestante (e, depois, pela equipe e pelo WhatsApp)

const MOTIVOS = [
    'horario'    => 'O dia ou o horário não dá para mim',
    'transporte' => 'Dificuldade para chegar (transporte ou custo)',
    'trabalho'   => 'Não consigo sair do trabalho',
    'filhos'     => 'Não tenho com quem deixar meus filhos',
    'outros'     => 'Outro motivo',
];

const LIMITE_REAGENDAMENTOS = 2;   // no 3º, o caso vai para revisão humana da equipe

// Próxima consulta marcada (agendada ou confirmada, no futuro)
function proxima_consulta(PDO $pdo, int $gestante_id): ?array {
    $st = $pdo->prepare(
        "SELECT * FROM consultas WHERE gestante_id = ? AND status IN ('agendada','confirmada')
         AND data_hora >= NOW() ORDER BY data_hora LIMIT 1"
    );
    $st->execute([$gestante_id]);
    return $st->fetch() ?: null;
}

// Quantas vezes esta consulta (pelo número: 4ª, 5ª...) já foi reagendada
function vezes_reagendada(PDO $pdo, int $gestante_id, int $numero): int {
    $st = $pdo->prepare("SELECT COUNT(*) FROM consultas WHERE gestante_id = ? AND numero = ? AND status = 'reagendada'");
    $st->execute([$gestante_id, $numero]);
    return (int) $st->fetchColumn();
}

// Número da próxima consulta a marcar = consultas realizadas + 1
function numero_proxima(PDO $pdo, int $gestante_id): int {
    $st = $pdo->prepare("SELECT COUNT(*) FROM consultas WHERE gestante_id = ? AND status = 'realizada'");
    $st->execute([$gestante_id]);
    return (int) $st->fetchColumn() + 1;
}

// Última falta ainda sem nova consulta marcada depois dela
function falta_sem_remarcar(PDO $pdo, int $gestante_id): ?array {
    $st = $pdo->prepare(
        "SELECT * FROM consultas c WHERE c.gestante_id = ? AND c.status = 'falta'
         AND NOT EXISTS (SELECT 1 FROM consultas d WHERE d.gestante_id = c.gestante_id
                         AND d.data_hora > c.data_hora AND d.status IN ('agendada','confirmada','realizada'))
         ORDER BY c.data_hora DESC LIMIT 1"
    );
    $st->execute([$gestante_id]);
    return $st->fetch() ?: null;
}

// Horários livres na unidade (protótipo: dias úteis, 8h–10h e 14h–15h, nas próximas 3 semanas)
function horarios_livres(PDO $pdo, int $unidade_id, int $quantos = 8): array {
    $st = $pdo->prepare(
        "SELECT c.data_hora FROM consultas c JOIN gestantes g ON g.id = c.gestante_id
         WHERE g.unidade_id = ? AND c.status IN ('agendada','confirmada') AND c.data_hora >= NOW()"
    );
    $st->execute([$unidade_id]);
    $ocupados = array_flip($st->fetchAll(PDO::FETCH_COLUMN));

    $feriados = ['12-24', '12-25', '12-31', '01-01'];   // sem atendimento de rotina
    $livres = [];
    $dia = new DateTime('tomorrow');
    for ($i = 0; $i < 21 && count($livres) < $quantos; $i++, $dia->modify('+1 day')) {
        if ($dia->format('N') >= 6 || in_array($dia->format('m-d'), $feriados, true)) continue;
        // Um horário de manhã e um à tarde por dia, para dar opções para quem trabalha
        foreach ([[8, 9, 10], [14, 15]] as $periodo) {
            foreach ($periodo as $h) {
                $quando = $dia->format('Y-m-d') . sprintf(' %02d:00:00', $h);
                if (!isset($ocupados[$quando])) { $livres[] = $quando; break; }
            }
        }
    }
    return array_slice($livres, 0, $quantos);
}

function dia_semana(string $data): string {
    $dias = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'];
    return $dias[(int) (new DateTime($data))->format('w')];
}

// Card de apoio conforme o motivo informado. $indigena = unidade do tipo DSEI.
// Conteúdo dos apoios por motivo (serve para o site e para o WhatsApp)
function apoio_itens(string $motivo, bool $indigena): ?array {
    switch ($motivo) {
        case 'transporte':
            if ($indigena) {
                return ['🚌 Apoios para chegar à sua consulta', [
                    'Fale com a equipe do seu Polo Base ou com o(a) Agente Indígena de Saúde (AIS). O Distrito Sanitário Especial Indígena (DSEI) organiza o transporte para o atendimento.',
                    'Se precisar ir para a cidade, a CASAI (Casa de Saúde Indígena) oferece apoio e hospedagem durante o atendimento.',
                ]];
            }
            return ['🚌 Apoios para chegar à sua consulta', [
                'Pergunte na sua unidade se o seu município tem transporte sanitário para consultas do pré-natal.',
                'Se o atendimento for em outra cidade, o TFD (Tratamento Fora de Domicílio) pode ajudar com o transporte. Peça informações na sua unidade.',
                'O(a) agente comunitário(a) de saúde da sua área pode ajudar a encontrar uma solução.',
            ]];
        case 'trabalho':
            return ['💼 Seu direito no trabalho', [
                'Quem tem carteira assinada pode sair do trabalho para pelo menos 6 consultas e exames do pré-natal, sem desconto no salário (CLT, art. 392). Peça a declaração de comparecimento na unidade.',
                'Se preferir, escolha um horário no começo da manhã ou no fim da tarde.',
            ]];
        case 'filhos':
            return ['👶 Sobre os seus filhos', [
                'Pergunte na sua unidade se você pode levar a criança à consulta.',
                'O(a) agente comunitário(a) de saúde pode ajudar a pensar em uma solução.',
            ]];
    }
    return null;
}

function card_apoio(string $motivo, bool $indigena): string {
    $a = apoio_itens($motivo, $indigena);
    if (!$a) return '';
    $html = '<div class="cartao apoio"><h2 style="margin-top:0">' . e($a[0]) . '</h2><ul>';
    foreach ($a[1] as $i) { $html .= '<li>' . e($i) . '</li>'; }
    return $html . '</ul></div>';
}

function apoio_texto(string $motivo, bool $indigena): string {
    $a = apoio_itens($motivo, $indigena);
    if (!$a) return '';
    return '*' . $a[0] . "*\n" . implode("\n", array_map(fn($i) => '• ' . $i, $a[1]));
}

// Reagenda uma consulta (usado pelo site e pelo WhatsApp). Devolve null se deu certo, ou a mensagem de erro.
function reagendar_consulta(PDO $pdo, array $consulta, string $motivo, string $horario): ?string {
    if (!isset(MOTIVOS[$motivo])) return 'Motivo inválido.';
    if (vezes_reagendada($pdo, (int) $consulta['gestante_id'], (int) $consulta['numero']) >= LIMITE_REAGENDAMENTOS) {
        return 'Esta consulta já foi reagendada ' . LIMITE_REAGENDAMENTOS . ' vezes. A sua equipe vai entrar em contato para combinar o melhor horário.';
    }
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE consultas SET status = 'reagendada', motivo_reagendamento = ? WHERE id = ?")->execute([$motivo, $consulta['id']]);
    $pdo->prepare("INSERT INTO consultas (gestante_id, numero, data_hora, status) VALUES (?, ?, ?, 'confirmada')")
        ->execute([$consulta['gestante_id'], $consulta['numero'], $horario]);
    $pdo->commit();
    return null;
}

// Marca uma nova consulta (sem consulta futura). Se houve falta sem remarcar, guarda o motivo nela.
function marcar_consulta(PDO $pdo, int $gestante_id, ?string $motivo, string $horario): ?string {
    $falta = falta_sem_remarcar($pdo, $gestante_id);
    if ($falta && !isset(MOTIVOS[$motivo])) return 'Motivo inválido.';
    $pdo->beginTransaction();
    if ($falta) {
        $pdo->prepare('UPDATE consultas SET motivo_reagendamento = ? WHERE id = ?')->execute([$motivo, $falta['id']]);
    }
    $pdo->prepare("INSERT INTO consultas (gestante_id, numero, data_hora, status) VALUES (?, ?, ?, 'confirmada')")
        ->execute([$gestante_id, numero_proxima($pdo, $gestante_id), $horario]);
    $pdo->commit();
    return null;
}
