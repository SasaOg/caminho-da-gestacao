<?php
// Configurações gerais do site (nada secreto aqui: a senha do banco fica em config/db.php)

const APP_NOME = 'Caminho da Gestação';
const APP_URL  = 'https://sarahogbonna1796853982643.2090238.meusitehostgator.com.br';
const EMAIL_REMETENTE = 'nao-responda@sarahogbonna1796853982643.2090238.meusitehostgator.com.br';

// Ajustes guardados no banco (tabela configuracoes)
function config_ler(PDO $pdo, string $chave, ?string $padrao = null): ?string {
    $st = $pdo->prepare('SELECT valor FROM configuracoes WHERE chave = ?');
    $st->execute([$chave]);
    $v = $st->fetchColumn();
    return $v === false ? $padrao : $v;
}

function config_gravar(PDO $pdo, string $chave, string $valor): void {
    $pdo->prepare('INSERT INTO configuracoes (chave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)')
        ->execute([$chave, $valor]);
}

// Segredo usado para assinar os links de confirmação (criado sozinho na primeira vez)
function segredo_links(PDO $pdo): string {
    $s = config_ler($pdo, 'segredo_links');
    if (!$s) {
        $s = bin2hex(random_bytes(32));
        config_gravar($pdo, 'segredo_links', $s);
    }
    return $s;
}

function token_consulta(PDO $pdo, int $consulta_id): string {
    return substr(hash_hmac('sha256', 'consulta:' . $consulta_id, segredo_links($pdo)), 0, 32);
}

function link_confirmar(PDO $pdo, int $consulta_id): string {
    return APP_URL . '/confirmar.php?c=' . $consulta_id . '&t=' . token_consulta($pdo, $consulta_id);
}

// Mostra só o começo do e-mail (ex.: ca***@gmail.com) — para telas que outras pessoas podem ver
function mascarar_email(?string $email): string {
    if (!$email || strpos($email, '@') === false) return '—';
    [$nome, $dominio] = explode('@', $email, 2);
    return mb_substr($nome, 0, 2) . '***@' . $dominio;
}

// Mostra só os 4 últimos dígitos do telefone (ex.: (**) *****-1234)
function mascarar_telefone(?string $tel): string {
    $d = preg_replace('/\D/', '', (string) $tel);
    return strlen($d) >= 4 ? '(**) *****-' . substr($d, -4) : '—';
}
