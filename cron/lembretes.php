<?php
// Tarefa Cron (roda a cada hora na HostGator): envia os lembretes devidos.
// Comando no cPanel:  /usr/local/bin/php /home1/saraho66/public_html/cron/lembretes.php
if (php_sapi_name() !== 'cli') { http_response_code(403); exit('Somente pela Tarefa Cron.'); }
date_default_timezone_set('America/Sao_Paulo');
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/lembretes.php';

$enviados = processar_lembretes($pdo, new DateTime());
echo date('Y-m-d H:i') . ' — ' . count($enviados) . " lembrete(s)\n";
foreach ($enviados as $e) { echo "  {$e['tipo']} {$e['canal']} {$e['status']} ({$e['nome']})\n"; }
