<?php
// Sessão, login e permissões — usado por todas as páginas.
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure'   => !empty($_SERVER['HTTPS']),
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Escapa texto para HTML (evita injeção de código nas telas)
function e($texto): string {
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// Token simples contra envio de formulário por sites de terceiros (CSRF)
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}
function csrf_ok(): bool {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

function usuario_logado(): ?array {
    return $_SESSION['usuario'] ?? null;
}

// Nome usado nas telas: sempre o nome social, se existir
function nome_exibicao(array $u): string {
    return $u['nome_social'] ?: explode(' ', $u['nome'])[0];
}

// Para onde cada perfil vai depois de entrar
function pagina_inicial(string $perfil): string {
    return [
        'gestante'   => 'gestante/index.php',
        'agente'     => 'equipe/index.php',
        'enfermagem' => 'equipe/index.php',
        'gestao'     => 'gestao/index.php',
    ][$perfil] ?? 'index.php';
}

// Bloqueia a página para quem não está logado ou não tem o perfil certo
function exigir_perfil(array $perfis): array {
    $u = usuario_logado();
    if (!$u) {
        header('Location: ../login.php');
        exit;
    }
    if (!in_array($u['perfil'], $perfis, true)) {
        http_response_code(403);
        exit('Você não tem acesso a esta página.');
    }
    return $u;
}

// LGPD: registra quem acessou dados de qual pessoa gestante
function registrar_acesso(PDO $pdo, int $usuario_id, ?int $gestante_id, string $acao): void {
    $st = $pdo->prepare('INSERT INTO acessos_log (usuario_id, gestante_id, acao) VALUES (?, ?, ?)');
    $st->execute([$usuario_id, $gestante_id, $acao]);
}

// Semanas de gestação a partir da DUM
function semanas_gestacao(string $dum): int {
    return intdiv((new DateTime($dum))->diff(new DateTime('today'))->days, 7);
}

function idade(string $nascimento): int {
    return (new DateTime($nascimento))->diff(new DateTime('today'))->y;
}

function data_br(?string $data, bool $com_hora = false): string {
    if (!$data) return '—';
    return (new DateTime($data))->format($com_hora ? 'd/m/Y \à\s H\hi' : 'd/m/Y');
}
