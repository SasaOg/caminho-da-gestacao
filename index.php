<?php
// Página de teste da Etapa 1 — confirma que o site conversa com o banco.
// Nas próximas etapas, esta página vira a página inicial do Caminho da Gestação.
require __DIR__ . '/config/db.php';

$gestantes = (int) $pdo->query('SELECT COUNT(*) FROM gestantes')->fetchColumn();
$consultas = (int) $pdo->query('SELECT COUNT(*) FROM consultas')->fetchColumn();
$unidades  = (int) $pdo->query('SELECT COUNT(*) FROM unidades')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Caminho da Gestação — teste de conexão</title>
  <style>
    body { font-family: system-ui, sans-serif; background: #fdf6f0; color: #3b2a2a;
           display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 16px; }
    .card { background: #fff; border-radius: 16px; padding: 32px; max-width: 420px;
            box-shadow: 0 4px 20px rgba(0,0,0,.08); text-align: center; }
    h1 { font-size: 1.4rem; margin: 0 0 8px; }
    .ok { color: #2e7d4f; font-size: 1.2rem; font-weight: 600; }
    ul { list-style: none; padding: 0; }
    small { color: #8a7272; }
  </style>
</head>
<body>
  <div class="card">
    <h1>Caminho da Gestação</h1>
    <p class="ok">Conectado ao banco ✅</p>
    <ul>
      <li><?= $unidades ?> unidades de saúde</li>
      <li><?= $gestantes ?> pessoas gestantes</li>
      <li><?= $consultas ?> consultas</li>
    </ul>
    <small>Protótipo com dados fictícios. Não substitui o acompanhamento da equipe de saúde.</small>
  </div>
</body>
</html>
