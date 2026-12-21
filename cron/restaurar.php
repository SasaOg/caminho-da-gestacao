<?php
// Tarefa Cron (roda todo dia às 3h na HostGator): recria a base da demonstração com as datas de hoje.
// Assim as consultas nunca "envelhecem" e o que visitantes mudarem na demo volta ao estado inicial.
// Mantém o e-mail da demonstração. Os links antigos de confirmação deixam de valer (o segredo é recriado),
// o que é o certo: as consultas também são recriadas.
// Comando no cPanel:  /usr/local/bin/php /home1/saraho66/public_html/cron/restaurar.php
if (php_sapi_name() !== 'cli') { http_response_code(403); exit('Somente pela Tarefa Cron.'); }
date_default_timezone_set('America/Sao_Paulo');
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/app.php';

$email_demo = config_ler($pdo, 'email_demo');
try {
    $pdo->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
    if ($email_demo) config_gravar($pdo, 'email_demo', $email_demo);
    config_gravar($pdo, 'ultima_restauracao', date('Y-m-d H:i:s'));
    echo date('Y-m-d H:i') . " · demonstração restaurada\n";
} catch (Throwable $t) {
    echo date('Y-m-d H:i') . ' · erro ao restaurar: ' . $t->getMessage() . "\n";
    exit(1);
}
