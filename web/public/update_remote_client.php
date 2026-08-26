<?php
define('DB_HOST', 'oficina_db');
define('DB_PORT', '5432');
define('DB_NAME', 'oficina_saas');
define('DB_USER', 'postgres');
define('DB_PASS', 'pg_oficina_secure_9238');

try {
    $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
    $db = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // 1. Update client
    $stmtC = $db->prepare("
        UPDATE clientes 
        SET cidade = 'SAO PAULO', estado = 'SP', bairro = 'CENTRO TESTE', cep = '01001000', endereco = 'PRACA DA SE', numero = '1'
        WHERE name = 'CLIENTE TESTE SYNC' AND tenant_id = 1
    ");
    $stmtC->execute();
    echo "Mock client updated successfully.\n";

    // 2. Set OS to pending
    $stmtV = $db->prepare("
        UPDATE vendas 
        SET synced_to_local = FALSE 
        WHERE cod_ven = 999999 AND tenant_id = 1
    ");
    $stmtV->execute();
    echo "Mock OS set to pending successfully.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
