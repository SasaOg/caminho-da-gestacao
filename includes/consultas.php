<?php
// Regras de agendamento usadas pela pessoa gestante (e, depois, pela equipe e pelo WhatsApp)

const MOTIVOS = [
    'horario'    => 'O dia ou o horário não dá para mim',
    'transporte' => 'Dificuldade para chegar (transporte ou custo)',
    'trabalho'   => 'Não consigo sair do trabalho',
    'filhos'     => 'Não tenho com quem deixar meus filhos',
    'outros'     => 'Outro motivo',
];

const LIMITE_REAGENDAMENTOS = 2;

// O que levar na consulta do pré-natal (lembrete do dia, WhatsApp e telas da pessoa gestante)
const O_QUE_LEVAR = [
    'Caderneta da Gestante (a impressa ou a do app Meu SUS Digital)',
    'Cartão do SUS ou CPF',
    'Documento com foto',
    'Resultados de exames, se tiver',
];
const O_QUE_LEVAR_TEXTO = 'a Caderneta da Gestante (a impressa ou a do app Meu SUS Digital), o Cartão do SUS ou CPF, um documento com foto e os resultados de exames, se tiver';

function card_o_que_levar(bool $hoje = false): string {
    $h = '<div class="cartao o-que-levar"><h2 style="margin-top:0">' . ($hoje ? 'Sua consulta é hoje. Não esqueça de levar' : 'O que levar na consulta') . '</h2><ul>';
    foreach (O_QUE_LEVAR as $item) $h .= '<li>' . e($item) . '</li>';
    return $h . '</ul><p class="rotulo">A Caderneta da Gestante é onde a equipe anota consultas, exames e vacinas da gestação. Você recebe a impressa na primeira consulta e também pode ver a versão digital no app Meu SUS Digital.</p></div>';
}   // no 3º, o caso vai para revisão humana da equipe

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
// No puerpério, a consulta nova é do puerpério; antes do parto, do pré-natal
function tipo_consulta_nova(PDO $pdo, int $gestante_id): string {
    $st = $pdo->prepare('SELECT situacao FROM gestantes WHERE id = ?');
    $st->execute([$gestante_id]);
    return $st->fetchColumn() === 'puerperio' ? 'puerperio' : 'prenatal';
}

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

// Horários livres na unidade (protótipo: dias úteis, das 8h às 10h e das 14h às 15h, nas próximas 3 semanas)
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
function apoio_itens(string $motivo, bool $indigena, array $un = []): ?array {
    $tel = !empty($un['telefone']) ? $un['telefone'] : null;
    $ligue = $tel ? "ligue para a sua unidade: $tel" : 'fale com a sua unidade';
    switch ($motivo) {
        case 'transporte':
            if ($indigena) {
                return ['🛶 Ajuda para chegar à consulta', [
                    'O transporte da aldeia até o atendimento é organizado pelo DSEI (Distrito Sanitário Especial Indígena). Avise o(a) Agente Indígena de Saúde (AIS) da sua aldeia com antecedência.',
                    'Se você precisar ficar na cidade, a CASAI (Casa de Apoio à Saúde Indígena) oferece hospedagem, alimentação e apoio durante o atendimento.',
                    'Para combinar, ' . ($tel ? "ligue para o Polo Base: $tel." : 'fale com o Polo Base.'),
                ]];
            }
            return ['🚌 Ajuda para chegar à consulta', [
                'Você sabia? Muitas cidades têm transporte sanitário: carro ou van do SUS que leva pacientes, sem custo, a consultas e exames agendados. Cada município organiza o seu.',
                'Se o atendimento for em outra cidade (em geral a mais de 50 km), existe o TFD (Tratamento Fora de Domicílio): o SUS pode pagar a passagem e uma ajuda para alimentação e hospedagem, para você e um acompanhante. É preciso pedido médico e autorização da Secretaria de Saúde.',
                'Para saber se você tem direito e se cadastrar, ' . $ligue . '. O(a) agente comunitário(a) de saúde também pode ajudar.',
            ]];
        case 'trabalho':
            return ['💼 Seus direitos no trabalho', [
                'Com carteira assinada, você pode sair do trabalho para pelo menos 6 consultas e exames do pré-natal, sem desconto no salário (CLT, art. 392). Peça na unidade a declaração de comparecimento.',
                'Você também não pode ser demitida sem justa causa desde a confirmação da gravidez até 5 meses depois do parto.',
                'É MEI, autônoma ou está sem emprego? Você pode ter direito ao salário-maternidade pelo INSS: peça pelo aplicativo Meu INSS ou pelo telefone 135.',
                !empty($un['horario']) ? 'Horário da sua unidade: ' . $un['horario'] . '. Escolha o que for melhor para você.' : 'Escolha o horário que for melhor para você.',
            ]];
        case 'filhos':
            return ['👶 Com quem deixar as crianças', [
                'Pergunte se você pode levar a criança junto na consulta: ' . $ligue . '.',
                'Se a criança vai à creche ou à escola, escolha um horário em que ela esteja lá.',
                'O(a) agente comunitário(a) de saúde pode ajudar a pensar em outra solução.',
            ]];
        case 'horario':
            return ['🕗 Um horário que caiba na sua rotina', [
                !empty($un['horario']) ? 'A sua unidade atende ' . mb_strtolower($un['horario']) . '.' : 'Veja abaixo os horários livres da sua unidade.',
                'Escolha o dia e o horário que forem melhores para você. Se nenhum servir, ' . $ligue . '.',
            ]];
    }
    return null;
}

// $formal = true nas telas da equipe (sem emoji no título)
function card_apoio(string $motivo, bool $indigena, bool $formal = false, array $un = []): string {
    $a = apoio_itens($motivo, $indigena, $un);
    if (!$a) return '';
    $titulo = $formal ? preg_replace('/^\S+\s+/u', '', $a[0]) : $a[0];
    $html = '<div class="cartao apoio"><h2 style="margin-top:0">' . e($titulo) . '</h2><ul>';
    foreach ($a[1] as $i) { $html .= '<li>' . e($i) . '</li>'; }
    return $html . '</ul></div>';
}

function apoio_texto(string $motivo, bool $indigena, array $un = []): string {
    $a = apoio_itens($motivo, $indigena, $un);
    if (!$a) return '';
    return '*' . $a[0] . "*\n" . implode("\n", array_map(fn($i) => '• ' . $i, $a[1]));
}

// Reagenda uma consulta (usado pelo site e pelo WhatsApp). Devolve null se deu certo, ou a mensagem de erro.
function reagendar_consulta(PDO $pdo, array $consulta, string $motivo, string $horario): ?string {
    if (!isset(MOTIVOS[$motivo])) return 'Motivo inválido.';
    if (vezes_reagendada($pdo, (int) $consulta['gestante_id'], (int) $consulta['numero']) >= LIMITE_REAGENDAMENTOS) {
        return 'Esta consulta já foi reagendada ' . LIMITE_REAGENDAMENTOS . ' vezes. Para combinar um novo horário, fale diretamente com a sua unidade.';
    }
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE consultas SET status = 'reagendada', motivo_reagendamento = ? WHERE id = ?")->execute([$motivo, $consulta['id']]);
    $pdo->prepare("INSERT INTO consultas (gestante_id, numero, tipo, data_hora, status) VALUES (?, ?, ?, ?, 'confirmada')")
        ->execute([$consulta['gestante_id'], $consulta['numero'], $consulta['tipo'] ?? 'prenatal', $horario]);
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
    $tipo = tipo_consulta_nova($pdo, $gestante_id);
    $pdo->prepare("INSERT INTO consultas (gestante_id, numero, tipo, data_hora, status) VALUES (?, ?, ?, ?, 'confirmada')")
        ->execute([$gestante_id, $tipo === 'puerperio' ? 1 : numero_proxima($pdo, $gestante_id), $tipo, $horario]);
    $pdo->commit();
    return null;
}


// ---------------------------------------------------------------------------
// Contato da unidade (aparece no site, no e-mail e no WhatsApp)
// ---------------------------------------------------------------------------
function unidade_contato(PDO $pdo, int $unidade_id): array {
    $st = $pdo->prepare('SELECT * FROM unidades WHERE id = ?');
    $st->execute([$unidade_id]);
    return $st->fetch() ?: [];
}

// Para o WhatsApp
function contato_unidade_texto(array $un): string {
    $t = '*' . $un['nome'] . "*\n";
    if (!empty($un['telefone'])) $t .= '📞 Telefone: ' . $un['telefone'] . "\n";
    if (!empty($un['whatsapp'])) $t .= '💬 WhatsApp: ' . $un['whatsapp'] . "\n";
    if (!empty($un['horario']))  $t .= '🕗 ' . $un['horario'] . "\n";
    if (!empty($un['endereco'])) $t .= '📍 ' . $un['endereco'] . "\n";
    return rtrim($t);
}

// Para o site
function card_contato_unidade(array $un): string {
    if (!$un) return '';
    $h = '<div class="cartao contato-unidade"><h2 style="margin-top:0">Contato da sua unidade</h2>';
    $h .= '<p><strong>' . e($un['nome']) . '</strong></p>';
    if (!empty($un['telefone'])) $h .= '<p>Telefone: <a href="tel:' . e(preg_replace('/\D/', '', $un['telefone'])) . '">' . e($un['telefone']) . '</a></p>';
    if (!empty($un['whatsapp'])) $h .= '<p>WhatsApp: ' . e($un['whatsapp']) . '</p>';
    if (!empty($un['horario']))  $h .= '<p class="rotulo">' . e($un['horario']) . '</p>';
    if (!empty($un['endereco'])) $h .= '<p class="rotulo">' . e($un['endereco']) . '</p>';
    return $h . '</div>';
}
