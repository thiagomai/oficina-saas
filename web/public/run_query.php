<?php
define('DB_HOST', 'oficina_db');
define('DB_PORT', '5432');
define('DB_NAME', 'oficina_saas');
define('DB_USER', 'postgres');
define('DB_PASS', 'pg_oficina_secure_9238');

function getDB() {
    $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
}

try {
    $db = getDB();
    
    $q = $db->query("SELECT id, cod_ven, cliente_nome FROM vendas WHERE cod_ven >= 2000000000");
    $found = false;
    while ($r = $q->fetch()) {
        $found = true;
        echo "Found: ID: " . $r['id'] . " | cod_ven: " . $r['cod_ven'] . " | Cliente: " . $r['cliente_nome'] . "\n";
    }
    if (!$found) {
        echo "No records with cod_ven >= 2000000000 found.\n";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

