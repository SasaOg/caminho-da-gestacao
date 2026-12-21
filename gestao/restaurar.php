<?php
// Restaura os dados fictícios da demonstração (recria o banco a partir de database/schema.sql).
// Mantém o e-mail da demonstração configurado.
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/app.php';
$u = exigir_perfil(['gestao']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { header('Location: lembretes.php'); exit; }

$email_demo = config_ler($pdo, 'email_demo');
$sql = file_get_contents(__DIR__ . '/../database/schema.sql');
try {
    $pdo->exec($sql);
    if ($email_demo) config_gravar($pdo, 'email_demo', $email_demo);
    $ok = 1;
} catch (Throwable $t) {
    $ok = 0;
}
// O usuário da gestão é recriado com o mesmo id: a sessão continua valendo
header('Location: lembretes.php?restaurado=' . $ok);
exit;
