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
function card_apoio(string $motivo, bool $indigena): string {
    $titulo = '';
    $itens = [];
    switch ($motivo) {
        case 'transporte':
            $titulo = '🚌 Apoios para chegar à sua consulta';
            if ($indigena) {
                $itens[] = 'Fale com a equipe do seu Polo Base ou com o(a) Agente Indígena de Saúde (AIS). O Distrito Sanitário Especial Indígena (DSEI) organiza o transporte para o atendimento.';
                $itens[] = 'Se precisar ir para a cidade, a CASAI (Casa de Saúde Indígena) oferece apoio e hospedagem durante o atendimento.';
            } else {
                $itens[] = 'Pergunte na sua unidade se o seu município tem transporte sanitário para consultas do pré-natal.';
                $itens[] = 'Se o atendimento for em outra cidade, o TFD (Tratamento Fora de Domicílio) pode ajudar com o transporte. Peça informações na sua unidade.';
                $itens[] = 'O(a) agente comunitário(a) de saúde da sua área pode ajudar a encontrar uma solução.';
            }
            break;
        case 'trabalho':
            $titulo = '💼 Seu direito no trabalho';
            $itens[] = 'Quem tem carteira assinada pode sair do trabalho para pelo menos 6 consultas e exames do pré-natal, sem desconto no salário (CLT, art. 392). Peça a declaração de comparecimento na unidade.';
            $itens[] = 'Se preferir, escolha um horário no começo da manhã ou no fim da tarde.';
            break;
        case 'filhos':
            $titulo = '👶 Sobre os seus filhos';
            $itens[] = 'Pergunte na sua unidade se você pode levar a criança à consulta.';
            $itens[] = 'O(a) agente comunitário(a) de saúde pode ajudar a pensar em uma solução.';
            break;
        default:
            return '';
    }
    $html = '<div class="cartao apoio"><h2 style="margin-top:0">' . e($titulo) . '</h2><ul>';
    foreach ($itens as $i) { $html .= '<li>' . e($i) . '</li>'; }
    return $html . '</ul></div>';
}
