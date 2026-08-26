<?php
// Mock session and tenant to render renderOsDetail
$_SESSION = [
    'user_id' => 1,
    'tenant_id' => 1,
    'role' => 'manager'
];
$tenant = [
    'id' => 1,
    'subdomain' => 'clinjeep',
    'name' => 'ClinJeep Oficina'
];
$boxes = [];

// Include getDB and helper functions from index.php
require_once '/var/www/html/public/index.php';

// Now call renderOsDetail
ob_start();
renderOsDetail(10814, $tenant, $boxes);
$html = ob_get_clean();

file_put_contents('/var/www/html/public/dump.html', $html);
echo "DUMPED OK\n";
