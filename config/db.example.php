<?php
// =====================================================================
// MODELO de configuração do banco. NÃO coloque senha real aqui.
// Como usar na HostGator:
//   1. Copie este arquivo e renomeie a cópia para  db.php  (na mesma pasta)
//   2. No db.php, troque os 3 valores abaixo pelos dados do banco que
//      você criou no cPanel (o db.php NUNCA vai para o GitHub)
// =====================================================================

$DB_HOST = 'localhost';
$DB_NAME = 'saraho66_gestacao';     // nome completo do banco (com o prefixo do cPanel)
$DB_USER = 'saraho66_app';          // usuário do banco (com o prefixo do cPanel)
$DB_PASS = 'COLOQUE_A_SENHA_AQUI';  // senha que você criou no cPanel

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    $pdo->exec("SET time_zone = '-03:00'");
} catch (PDOException $e) {
    http_response_code(500);
    exit('Não foi possível conectar ao banco de dados. Confira o arquivo config/db.php.');
}
