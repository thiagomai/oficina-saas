<?php
/**
 * Oficina SaaS - ClinJeep Dashboard
 * Full-stack single-file PHP application
 * Dark mode · Chart.js · Multi-tenant · Client portal · Rankings · Boxes
 */

if (isset($_COOKIE['remember_email'])) {
    ini_set('session.cookie_lifetime', 86400 * 30);
    ini_set('session.gc_maxlifetime', 86400 * 30);
}
session_start();
date_default_timezone_set('America/Sao_Paulo');

// ============================================================
// 1. DATABASE CONFIG
// ============================================================
define('DB_HOST', 'oficina_db');
define('DB_PORT', '5432');
define('DB_NAME', 'oficina_saas');
define('DB_USER', 'postgres');
define('DB_PASS', 'pg_oficina_secure_9238');
$tenantId = null;

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'DB Connection Failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

$GLOBALS['dashLights'] = [
    ['key' => 'Injeção Motor', 'icon' => '<svg viewBox="0 0 24 24" fill="currentColor" class="dash-light-icon"><path d="M19 8h-1V7c0-.55-.45-1-1-1h-3V5c0-.55-.45-1-1-1h-2c-.55 0-1 .45-1 1v1H9c-.55 0-1 .45-1 1v1H7c-.55 0-1 .45-1 1v1H4v-1c0-.55-.45-1-1-1s-1 .45-1 1v4c0 .55.45 1 1 1s1-.45 1-1v-1h2v3c0 .55.45 1 1 1h1v1c0 .55.45 1 1 1h2c.55 0 1-.45 1-1v-1h5c.55 0 1-.45 1-1v-1h1c.55 0 1-.45 1-1v-4c0-.55-.45-1-1-1zm-1 5h-1v-3h1v3z"/></svg>', 'class' => 'engine', 'label' => 'Injeção'],
    ['key' => 'Airbag', 'icon' => '<svg viewBox="0 0 24 24" fill="currentColor" class="dash-light-icon"><circle cx="16" cy="6" r="2.5" /><path d="M17.5 10.5c-.8 0-1.5.5-1.8 1.2l-2 4.5c-.3.7-1 1.1-1.7 1.1H9v2h3.5c1.4 0 2.7-.8 3.3-2.1l1.8-4.1c.1-.2.4-.4.7-.4h1v-2.2h-1.8z" /><path d="M19 19H8v2h12a1 1 0 001-1v-5h-2v4z" /><circle cx="7" cy="12" r="3.5" /><path d="M3.5 16.5l3-3 1.4 1.4-3 3z" /></svg>', 'class' => 'airbag', 'label' => 'Airbag'],
    ['key' => 'Controle de Tração', 'icon' => '<svg viewBox="0 0 24 24" fill="currentColor" class="dash-light-icon"><path d="M17 5H7c-1.1 0-2 .9-2 2v5c0 .55.45 1 1 1h12c.55 0 1-.45 1-1V7c0-1.1-.9-2-2-2z" /><rect x="6" y="13" width="3" height="4" rx="0.5" /><rect x="15" y="13" width="3" height="4" rx="0.5" /><path d="M8.5 17c-.5.8-1.2 1.5-2.2 1.8L5 20h2.5l.8-.8c.7-.7 1.2-1.5 1.5-2.2h-1.3z M14.5 17c-.5.8-1.2 1.5-2.2 1.8l-1.3 1.2H13.5l.8-.8c.7-.7 1.2-1.5 1.5-2.2H14.5z" /></svg>', 'class' => 'tracao', 'label' => 'Tração'],
    ['key' => 'Bateria', 'icon' => '<svg viewBox="0 0 24 24" fill="currentColor" class="dash-light-icon"><path d="M3 8v11c0 .55.45 1 1 1h16c.55 0 1-.45 1-1V8c0-.55-.45-1-1-1H4c-.55 0-1 .45-1 1zm4-3h2v2H7V5zm8 0h2v2h-2V5zM7 11.5h4v1H7v-1zm7 0.5h1.5v-1.5h1V12H19v1h-1.5v1.5h-1V13H14v-1z"/></svg>', 'class' => 'bateria', 'label' => 'Bateria'],
    ['key' => 'Vela Aquecedora', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="dash-light-icon"><path d="M3 13c1.5-4 4.5-4 5 0c.5 4-2.5 4-3.5 0c1-4 4-4 4.5 0c.5 4-2.5 4-3.5 0c1-4 4-4 4.5 0c.5 4-1.5 4-2 0" /></svg>', 'class' => 'vela', 'label' => 'Vela'],
    ['key' => 'Pressão do Óleo', 'icon' => '<svg viewBox="0 0 24 24" fill="currentColor" class="dash-light-icon"><path d="M2 13.5C2 12 3.2 11 5 11h9v5H5c-1.8 0-3-1-3-2.5z" /><path d="M5 11.5c0-1.5-1-2.5-2.5-2.5v5c1.5 0 2.5-1 2.5-2.5z" /><path d="M14 12.5h2l4-2.5v-1h-1l-5 3.5z" /><path d="M21 14.5c0 .8-.7 1.5-1.5 1.5S18 15.3 18 14.5c0-1 1.5-3 1.5-3s1.5 2 1.5 3z" /></svg>', 'class' => 'oleo', 'label' => 'Óleo'],
    ['key' => 'Temperatura', 'icon' => '<svg viewBox="0 0 24 24" fill="currentColor" class="dash-light-icon"><path d="M13 5c0-.55-.45-1-1-1s-1 .45-1 1v7.27a3 3 0 102 0V5z" /><rect x="15" y="5" width="3" height="1.5" rx="0.5" /><rect x="15" y="8" width="3" height="1.5" rx="0.5" /><rect x="15" y="11" width="3" height="1.5" rx="0.5" /><path d="M4 18.5c2-1 3 1 5 0s3-1 5 0 3-1 5 0v2c-2-1-3 1-5 0s-3-1-5 0v-2z" /></svg>', 'class' => 'temp', 'label' => 'Temp.'],
    ['key' => 'ABS', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="dash-light-icon"><circle cx="12" cy="12" r="6" /><path d="M4.5 7.5a8.5 8.5 0 000 9" /><path d="M19.5 7.5a8.5 8.5 0 000 9" /><text x="12" y="14" font-size="5" font-family="sans-serif" font-weight="900" text-anchor="middle" fill="currentColor" stroke="none">ABS</text></svg>', 'class' => 'abs', 'label' => 'ABS'],
    ['key' => 'Pressão Pneus', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="dash-light-icon"><path d="M6 7c-1 3-1 8 6 8s7-5 6-8" stroke-width="3" /><path d="M6 7a1.5 1.5 0 011.5-1.5M18 7a1.5 1.5 0 00-1.5-1.5" stroke-width="2" /><line x1="8" y1="15" x2="7.5" y2="17.5" stroke-width="2" /><line x1="10" y1="15" x2="10" y2="17.5" stroke-width="2" /><line x1="14" y1="15" x2="14" y2="17.5" stroke-width="2" /><line x1="16" y1="15" x2="16.5" y2="17.5" stroke-width="2" /><line x1="12" y1="7.5" x2="12" y2="10.5" stroke-width="3" /><circle cx="12" cy="12.5" r="0.75" fill="currentColor" stroke="none" /></svg>', 'class' => 'tpms', 'label' => 'Pneus'],
    ['key' => 'Freio', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="dash-light-icon"><circle cx="12" cy="12" r="5" stroke-width="2" /><path d="M4.5 7.5a8.5 8.5 0 000 9" /><path d="M19.5 7.5a8.5 8.5 0 000 9" /><line x1="12" y1="9" x2="12" y2="12" stroke-width="3" /><circle cx="12" cy="14.5" r="0.75" fill="currentColor" stroke="none" /></svg>', 'class' => 'freio', 'label' => 'Freio'],
];

function formatVehicleName($make, $model) {
    $make = trim($make ?? '');
    $model = trim($model ?? '');
    if (empty($make) && empty($model)) return 'Sem veículo';
    if (empty($make)) return $model;
    if (empty($model)) return $make;
    if (strcasecmp($make, $model) === 0) {
        return $make;
    }
    if (stripos($model, $make) !== false) {
        return $model;
    }
    if (stripos($make, $model) !== false) {
        return $make;
    }
    return $make . ' ' . $model;
}

// Ensure boxes table exists
function ensureBoxesTable() {
    $db = getDB();
    $db->exec("
        CREATE TABLE IF NOT EXISTS boxes (
            id SERIAL PRIMARY KEY,
            tenant_id INTEGER NOT NULL,
            name VARCHAR(50) NOT NULL,
            status VARCHAR(30) DEFAULT 'free',
            current_os_id INTEGER DEFAULT NULL,
            last_active_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    // Prismas table (triage/reception spots)
    $db->exec("
        CREATE TABLE IF NOT EXISTS prismas (
            id SERIAL PRIMARY KEY,
            tenant_id INTEGER NOT NULL,
            name VARCHAR(50) NOT NULL,
            status VARCHAR(30) DEFAULT 'free',
            current_os_id INTEGER DEFAULT NULL,
            last_active_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    // Add num_prismas column
    try { $db->exec("ALTER TABLE tenant_settings ADD COLUMN IF NOT EXISTS num_prismas INTEGER DEFAULT 0"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE tenant_settings ADD COLUMN IF NOT EXISTS local_server_url VARCHAR(255) DEFAULT ''"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE tenant_settings ADD COLUMN IF NOT EXISTS local_server_ips VARCHAR(500) DEFAULT ''"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE tenant_settings ADD COLUMN IF NOT EXISTS local_server_host VARCHAR(255) DEFAULT ''"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE vendas ADD COLUMN IF NOT EXISTS prisma_id INTEGER DEFAULT NULL"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE vendas ADD COLUMN IF NOT EXISTS motor VARCHAR(100) DEFAULT NULL"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE vendas ADD COLUMN IF NOT EXISTS chassi VARCHAR(100) DEFAULT NULL"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS cod_vend INTEGER DEFAULT NULL"); } catch(Exception $e) {}
}

// Ensure historico table exists
function ensureHistoricoTable() {
    $db = getDB();
    $db->exec("
        CREATE TABLE IF NOT EXISTS os_historico (
            id SERIAL PRIMARY KEY,
            tenant_id INTEGER NOT NULL,
            cod_ven INTEGER NOT NULL,
            usuario VARCHAR(100) NOT NULL,
            acao VARCHAR(50) NOT NULL,
            detalhes TEXT,
            estado_anterior JSONB,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
}

// Ensure wpp automations table exists
function ensureWppAutomationsTable() {
    $db = getDB();
    $db->exec("
        CREATE TABLE IF NOT EXISTS wpp_automations (
            id SERIAL PRIMARY KEY,
            tenant_id INTEGER NOT NULL,
            trigger_event VARCHAR(50) NOT NULL,
            is_active BOOLEAN DEFAULT false,
            message_template TEXT,
            trigger_days INTEGER DEFAULT 1,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(tenant_id, trigger_event)
        )
    ");
    try {
        $db->exec("ALTER TABLE wpp_automations ADD COLUMN IF NOT EXISTS trigger_days INTEGER DEFAULT 1;");
    } catch(Exception $e) {}
}

function ensureMessagesColumns() {
    $db = getDB();
    try {
        $db->exec("ALTER TABLE os_messages ADD COLUMN IF NOT EXISTS read_oficina BOOLEAN DEFAULT false;");
        $db->exec("ALTER TABLE os_messages ADD COLUMN IF NOT EXISTS read_cliente BOOLEAN DEFAULT false;");
    } catch(Exception $e) {}
}

function ensureInspecaoTables() {
    $db = getDB();
    $db->exec("
        CREATE TABLE IF NOT EXISTS inspecao_itens_padrao (
            id SERIAL PRIMARY KEY,
            tenant_id INTEGER NOT NULL,
            categoria VARCHAR(100) NOT NULL,
            item VARCHAR(200) NOT NULL,
            ordem INTEGER DEFAULT 0,
            ativo BOOLEAN DEFAULT true,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    $db->exec("
        CREATE TABLE IF NOT EXISTS os_inspecao (
            id SERIAL PRIMARY KEY,
            tenant_id INTEGER NOT NULL,
            cod_ven INTEGER NOT NULL,
            categoria VARCHAR(100) NOT NULL,
            item VARCHAR(200) NOT NULL,
            status VARCHAR(20) DEFAULT 'ok',
            obs TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(tenant_id, cod_ven, categoria, item)
        )
    ");
}

function seedDefaultInspecaoItems($tenantId) {
    $db = getDB();
    $count = $db->prepare("SELECT COUNT(*) FROM inspecao_itens_padrao WHERE tenant_id=?");
    $count->execute([$tenantId]);
    if ($count->fetchColumn() > 0) return;
    
    $defaults = [
        'Internos' => ['Limpador e lavador de parabrisa','Extintor','Buzina','Cinto de segurança','Freio de estacionamento','Volante e coluna','Painel de instrumentos','Retrovisores internos','Pedais','Bancos e apoios'],
        'Externos' => ['Faróis dianteiros','Lanternas traseiras','Setas/pisca','Pneus dianteiros','Pneus traseiros','Rodas e calotas','Retrovisores externos','Para-choques dianteiro','Para-choques traseiro','Vidros e janelas'],
        'Motor e Componentes' => ['Nível de óleo','Fluido de freio','Fluido de arrefecimento','Correias','Bateria','Filtro de ar','Filtro de óleo','Mangueiras'],
        'Suspensão e Direção' => ['Amortecedores dianteiros','Amortecedores traseiros','Molas','Terminais de direção','Caixa de direção','Buchas','Pivôs','Barras estabilizadoras'],
        'Freios' => ['Pastilhas dianteiras','Pastilhas traseiras','Discos dianteiros','Discos traseiros','Flexíveis de freio','Fluido de freio'],
    ];
    $ord = 0;
    $stmt = $db->prepare("INSERT INTO inspecao_itens_padrao (tenant_id, categoria, item, ordem) VALUES (?, ?, ?, ?)");
    foreach ($defaults as $cat => $items) {
        foreach ($items as $item) {
            $stmt->execute([$tenantId, $cat, $item, $ord++]);
        }
    }
}

function ensureMotivosTable() {
    $db = getDB();
    $db->exec("
        CREATE TABLE IF NOT EXISTS motivos_contato (
            id SERIAL PRIMARY KEY,
            tenant_id INTEGER NOT NULL,
            motivo VARCHAR(200) NOT NULL,
            ativo BOOLEAN DEFAULT true,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(tenant_id, motivo)
        )
    ");
}

function seedDefaultMotivos($tenantId) {
    $db = getDB();
    $count = $db->prepare("SELECT COUNT(*) FROM motivos_contato WHERE tenant_id=?");
    $count->execute([$tenantId]);
    if ($count->fetchColumn() > 0) return;
    
    $defaults = ['Retorno', 'Troca de óleo', 'Revisão', 'Orçamento', 'Garantia'];
    $stmt = $db->prepare("INSERT INTO motivos_contato (tenant_id, motivo) VALUES (?, ?)");
    foreach ($defaults as $motivo) {
        $stmt->execute([$tenantId, $motivo]);
    }
}

// ============================================================
// 2. MULTI-TENANT DETECTION
// ============================================================
$host = strtolower($_SERVER['HTTP_HOST'] ?? 'localhost');
$hostParts = explode('.', $host);

$subdomain = null;
if (is_numeric(str_replace('.', '', $host))) {
    $subdomain = $_GET['tenant'] ?? $_SESSION['tenant'] ?? 'clinjeep';
} elseif (count($hostParts) >= 3) {
    $subdomain = $hostParts[0];
} else {
    $subdomain = $_GET['tenant'] ?? $_SESSION['tenant'] ?? 'clinjeep';
}

$_SESSION['tenant'] = $subdomain;
$isMaster = ($subdomain === 'master' || $subdomain === 'oficina');

function getPublicBookingUrl($tenant) {
    if (!$tenant) return '';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https' : 'http';
    
    $hostParts = explode('.', $host);
    // If running on localhost or IP
    if (is_numeric(str_replace('.', '', $host)) || $host === 'localhost' || str_contains($host, 'localhost:')) {
        return "$protocol://$host/agendar?tenant=" . urlencode($tenant['subdomain']);
    } elseif (count($hostParts) >= 3) {
        return "$protocol://$host/agendar";
    } else {
        return "$protocol://$host/agendar?tenant=" . urlencode($tenant['subdomain']);
    }
}

$tenant = null;
if (!$isMaster) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM tenants WHERE subdomain = ? AND status = 'active'");
        $stmt->execute([$subdomain]);
        $tenant = $stmt->fetch();
        if (!$tenant) {
            http_response_code(404);
            die(renderError404($subdomain));
        }
        $tenantId = $tenant['id'];
        ensureMessagesColumns();
    } catch (Exception $e) {
        http_response_code(500);
        die("<h1>Erro de conexão com banco</h1><p>" . htmlspecialchars($e->getMessage()) . "</p>");
    }
}

// ============================================================
// 3. ROUTER
// ============================================================
$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// API: Update files (called by client ATUALIZAR_PAINEL.bat)
if ($requestUri === '/api/update/painel_server' && $requestMethod === 'GET') {
    header('Content-Type: application/javascript; charset=utf-8');
    $filePath = __DIR__ . '/updates/painel_server.js';
    if (file_exists($filePath)) {
        readfile($filePath);
    } else {
        http_response_code(404);
        echo "// File not found";
    }
    exit;
}
if ($requestUri === '/api/update/painel_local' && $requestMethod === 'GET') {
    header('Content-Type: text/html; charset=utf-8');
    $filePath = __DIR__ . '/updates/painel_local.html';
    if (file_exists($filePath)) {
        readfile($filePath);
    } else {
        http_response_code(404);
        echo "<!-- File not found -->";
    }
    exit;
}

// API Sync
if ($requestUri === '/api/sync' && $requestMethod === 'POST') {
    handleSyncApi(); exit;
}
if ($requestUri === '/api/sync/pending-web' && $requestMethod === 'GET') {
    handleSyncPendingWeb(); exit;
}
if ($requestUri === '/api/sync/vendedores' && $requestMethod === 'POST') {
    handleSyncVendedores(); exit;
}
if ($requestUri === '/api/sync/info' && $requestMethod === 'GET') {
    handleSyncInfo(); exit;
}
if ($requestUri === '/api/sync/confirm-web' && $requestMethod === 'POST') {
    handleSyncConfirmWeb(); exit;
}
if ($requestUri === '/api/vehicle/lookup' && $requestMethod === 'GET') {
    handleVehicleLookupApi(); exit;
}
if ($requestUri === '/api/clientes/update-phone' && $requestMethod === 'POST') {
    handleClientesUpdatePhone(); exit;
}
if ($requestUri === '/api/clientes/search' && $requestMethod === 'GET') {
    handleClientesSearchApi(); exit;
}
// WhatsApp QR
if ($requestUri === '/api/whatsapp-qr') {
    handleWhatsappQr(); exit;
}
if ($requestUri === '/api/whatsapp-status') {
    handleWhatsappStatus(); exit;
}
if ($requestUri === '/api/whatsapp-test-send' && $requestMethod === 'POST') {
    handleWhatsappTestSend(); exit;
}
if ($requestUri === '/api/whatsapp-test-template-send' && $requestMethod === 'POST') {
    handleWhatsappTestTemplateSend(); exit;
}
// API: Vehicle History
if ($requestUri === '/api/history-vehicle' && $requestMethod === 'GET') {
    handleHistoryVehicleApi(); exit;
}
// API: Client History
if ($requestUri === '/api/history-client' && $requestMethod === 'GET') {
    handleHistoryClientApi(); exit;
}
// API: OS Details History
if ($requestUri === '/api/history-os-details' && $requestMethod === 'GET') {
    handleHistoryOsDetailsApi(); exit;
}
// Logout
if ($requestUri === '/logout') {
    session_destroy();
    header("Location: /login"); exit;
}
// Login
if ($requestUri === '/login') {
    handleLogin(); exit;
}
// Public rating
if ($requestUri === '/avaliar') {
    handlePublicRating(); exit;
}
// Public booking
if ($requestUri === '/agendar') {
    handlePublicBooking(); exit;
}
// Public appointment confirmation portal
if ($requestUri === '/confirmar-agendamento') {
    handlePublicAppointmentConfirmation(); exit;
}
// API: public confirm appointment
if ($requestUri === '/api/public/agenda/confirm' && $requestMethod === 'POST') {
    handlePublicAgendaConfirmApi(); exit;
}
// API: public reschedule appointment
if ($requestUri === '/api/public/agenda/reschedule' && $requestMethod === 'POST') {
    handlePublicAgendaRescheduleApi(); exit;
}
// API: public slots
if ($requestUri === '/api/public/slots' && $requestMethod === 'GET') {
    header('Content-Type: application/json');
    global $tenant;
    if (!$tenant) { echo json_encode([]); exit; }
    $db = getDB();
    $date = $_GET['date'] ?? '';
    if (empty($date)) { echo json_encode([]); exit; }
    try {
        $st = $db->prepare("SELECT hora_inicio FROM agendamentos WHERE tenant_id=? AND data_agenda=? AND status != 'cancelado'");
        $st->execute([$tenant['id'], $date]);
        $slots = [];
        foreach ($st->fetchAll() as $row) {
            $slots[] = substr($row['hora_inicio'], 0, 5);
        }
        echo json_encode($slots);
    } catch(Exception $e) {
        echo json_encode([]);
    }
    exit;
}
// API: public book
if ($requestUri === '/api/public/book' && $requestMethod === 'POST') {
    header('Content-Type: application/json');
    global $tenant;
    if (!$tenant) { echo json_encode(['success'=>false, 'error'=>'Oficina inválida']); exit; }
    $db = getDB();
    $cliente = mb_strtoupper(trim($_POST['cliente_nome'] ?? ''), 'UTF-8');
    $telefone = trim($_POST['telefone'] ?? '');
    $veiculo = trim($_POST['veiculo'] ?? '');
    $placa = trim($_POST['placa'] ?? '');
    $servico = trim($_POST['servico'] ?? '');
    $data = trim($_POST['data_agenda'] ?? '');
    $hora = trim($_POST['hora_inicio'] ?? '');
    $obs = trim($_POST['obs'] ?? '');
    
    if (empty($cliente) || empty($data) || empty($hora)) {
        echo json_encode(['success'=>false, 'error'=>'Nome, data e horário são obrigatórios']);
        exit;
    }
    
    try {
        // Double check slot availability
        $chk = $db->prepare("SELECT COUNT(*) FROM agendamentos WHERE tenant_id=? AND data_agenda=? AND hora_inicio=? AND status != 'cancelado'");
        $chk->execute([$tenant['id'], $data, $hora]);
        if ($chk->fetchColumn() > 0) {
            echo json_encode(['success'=>false, 'error'=>'Este horário já foi preenchido. Por favor, escolha outro.']);
            exit;
        }
        
        $stmt = $db->prepare("INSERT INTO agendamentos (tenant_id, cliente_nome, telefone, veiculo, placa, servico, data_agenda, hora_inicio, status, obs) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'agendado', ?)");
        $stmt->execute([$tenant['id'], $cliente, $telefone, $veiculo, $placa, $servico, $data, $hora, $obs]);
        $newId = $db->lastInsertId();

        // Enviar confirmação via WhatsApp
        try {
            $dataBr = date('d/m/Y', strtotime($data));
            $token = md5($newId . 'agenda_salt_9981' . $tenant['id']);
            $host = strtolower($_SERVER['HTTP_HOST'] ?? 'localhost');
            $link = "https://$host/confirmar-agendamento?id=$newId&h=$token";

            sendWppMessage($tenant['id'], 'agendamento_confirmado', [
                'cliente' => $cliente,
                'data_agenda' => $dataBr,
                'hora' => substr($hora, 0, 5),
                'veiculo' => !empty($veiculo) ? $veiculo : 'Não informado',
                'placa' => !empty($placa) ? $placa : 'Não informada',
                'servico' => !empty($servico) ? $servico : 'Geral',
                'oficina' => $tenant['name'],
                'phone' => $telefone,
                'link' => $link
            ]);
        } catch(Exception $ex) {}

        echo json_encode(['success'=>true]);
    } catch(Exception $e) {
        echo json_encode(['success'=>false, 'error'=>$e->getMessage()]);
    }
    exit;
}
// Client area (public)
if ($requestUri === '/cliente') {
    handleClientPortal(); exit;
}
// OS Detail (treated inside handleWebPortal via $page)
if ($requestUri === '/os' || (str_starts_with($requestUri, '/') && isset($_GET['page']) && $_GET['page'] === 'os')) {
    // handled inside handleWebPortal via $page
}
// API: salvar dados web da OS
if ($requestUri === '/api/os/save' && $requestMethod === 'POST') {
    handleOsSave(); exit;
}
// API: upload de foto
if ($requestUri === '/api/os/foto' && $requestMethod === 'POST') {
    handleOsFotoUpload(); exit;
}
// API: deletar foto
if ($requestUri === '/api/os/foto/delete' && $requestMethod === 'POST') {
    handleOsFotoDelete(); exit;
}
// API: rollback
if ($requestUri === '/api/os/rollback' && $requestMethod === 'POST') {
    handleOsRollback(); exit;
}
// API: settings save
if ($requestUri === '/api/settings/save' && $requestMethod === 'POST') {
    handleSettingsSave(); exit;
}
// API: upload logo
if ($requestUri === '/api/settings/upload-logo' && $requestMethod === 'POST') {
    handleLogoUpload(); exit;
}
// API: prismas save
if ($requestUri === '/api/settings/prismas' && $requestMethod === 'POST') {
    handlePrismasSave(); exit;
}
// API: manage users
if ($requestUri === '/api/users/save' && $requestMethod === 'POST') {
    handleUserSave(); exit;
}
// API: motivos contato
if ($requestUri === '/api/settings/motivos/add' && $requestMethod === 'POST') {
    header('Content-Type: application/json');
    global $tenant;
    if (!$tenant) { echo json_encode(['success'=>false, 'error'=>'Tenant inválido']); exit; }
    $db = getDB();
    $motivo = trim($_POST['motivo'] ?? '');
    if (empty($motivo)) { echo json_encode(['success'=>false, 'error'=>'Motivo não pode ser vazio']); exit; }
    try {
        ensureMotivosTable();
        $stmt = $db->prepare("INSERT INTO motivos_contato (tenant_id, motivo) VALUES (?, ?) ON CONFLICT (tenant_id, motivo) DO UPDATE SET ativo=true");
        $stmt->execute([$tenant['id'], $motivo]);
        $newId = $db->lastInsertId();
        if (!$newId) {
            $sel = $db->prepare("SELECT id FROM motivos_contato WHERE tenant_id=? AND motivo=?");
            $sel->execute([$tenant['id'], $motivo]);
            $newId = $sel->fetchColumn();
        }
        echo json_encode(['success'=>true, 'id'=>$newId, 'motivo'=>$motivo]);
    } catch(Exception $e) {
        echo json_encode(['success'=>false, 'error'=>$e->getMessage()]);
    }
    exit;
}

if ($requestUri === '/api/settings/motivos/delete' && $requestMethod === 'POST') {
    header('Content-Type: application/json');
    global $tenant;
    if (!$tenant) { echo json_encode(['success'=>false, 'error'=>'Tenant inválido']); exit; }
    $db = getDB();
    $id = intval($_POST['id'] ?? 0);
    try {
        $stmt = $db->prepare("DELETE FROM motivos_contato WHERE id=? AND tenant_id=?");
        $stmt->execute([$id, $tenant['id']]);
        echo json_encode(['success'=>true]);
    } catch(Exception $e) {
        echo json_encode(['success'=>false, 'error'=>$e->getMessage()]);
    }
    exit;
}
if ($requestUri === '/api/users/delete' && $requestMethod === 'POST') {
    handleUserDelete(); exit;
}
// API: automations save
if ($requestUri === '/api/automations/save' && $requestMethod === 'POST') {
    handleAutomationsSave(); exit;
}
// API: Kanban move card
if ($requestUri === '/api/kanban/move' && $requestMethod === 'POST') {
    handleKanbanMove(); exit;
}
// API: Kanban change priority
if ($requestUri === '/api/kanban/priority' && $requestMethod === 'POST') {
    handleKanbanPriority(); exit;
}
// API: Agendamento CRUD
if ($requestUri === '/api/agenda/save' && $requestMethod === 'POST') {
    handleAgendaSave(); exit;
}
if ($requestUri === '/api/agenda/delete' && $requestMethod === 'POST') {
    handleAgendaDelete(); exit;
}
if ($requestUri === '/api/agenda/send-whatsapp' && $requestMethod === 'POST') {
    handleAgendaSendWhatsappApi(); exit;
}
// API: Quick Update OS (Box / Kanban)
if ($requestUri === '/api/os/quick-update' && $requestMethod === 'POST') {
    handleOsQuickUpdate(); exit;
}
if ($requestUri === '/api/os/message' && $requestMethod === 'POST') {
    header('Content-Type: application/json');
    global $tenantId;
    $db = getDB();
    $codVen = intval($_POST['cod_ven'] ?? 0);
    $message = trim($_POST['message'] ?? '');
    $senderType = $_POST['sender_type'] ?? 'oficina';
    $senderName = $_SESSION['user_name'] ?? 'Oficina';
    if (!$codVen || !$message) { echo json_encode(['success'=>false,'error'=>'Dados inválidos']); exit; }
    try {
        $db->prepare("INSERT INTO os_messages (tenant_id, cod_ven, sender_type, sender_name, message, read_cliente, read_oficina) VALUES (?, ?, ?, ?, ?, false, true)")
            ->execute([$tenantId, $codVen, $senderType, $senderName, $message]);
        echo json_encode(['success'=>true]);
    } catch(Exception $e) { echo json_encode(['success'=>false,'error'=>$e->getMessage()]); }
    exit;
}
if ($requestUri === '/api/agendamento/create' && $requestMethod === 'POST') {
    header('Content-Type: application/json');
    global $tenantId;
    $db = getDB();
    $data = $_POST['data_agenda'] ?? '';
    $hora = $_POST['hora_inicio'] ?? '';
    $servico = trim($_POST['servico'] ?? 'Retorno');
    $clienteNome = mb_strtoupper(trim($_POST['cliente_nome'] ?? ''), 'UTF-8');
    $placa = trim($_POST['placa'] ?? '');
    $codVen = intval($_POST['cod_ven'] ?? 0);
    if (!$data || !$hora) { echo json_encode(['success'=>false,'error'=>'Data e hora obrigatórios']); exit; }
    try {
        $db->prepare("INSERT INTO agendamentos (tenant_id, data_agenda, hora_inicio, cliente_nome, placa, servico, status, obs) VALUES (?, ?, ?, ?, ?, ?, 'pendente', ?)")
            ->execute([$tenantId, $data, $hora, $clienteNome, $placa, $servico, 'OS #'.$codVen]);
        echo json_encode(['success'=>true]);
    } catch(Exception $e) { echo json_encode(['success'=>false,'error'=>$e->getMessage()]); }
    exit;
}

// API: Save inspection item
if ($requestUri === '/api/inspecao/save' && $requestMethod === 'POST') {
    header('Content-Type: application/json');
    global $tenantId;
    ensureInspecaoTables();
    $db = getDB();
    $codVen = intval($_POST['cod_ven'] ?? 0);
    $categoria = trim($_POST['categoria'] ?? '');
    $item = trim($_POST['item'] ?? '');
    $status = $_POST['status'] ?? 'ok';
    $obs = trim($_POST['obs'] ?? '');
    if (!$codVen || !$categoria || !$item) { echo json_encode(['success'=>false]); exit; }
    try {
        $db->prepare("INSERT INTO os_inspecao (tenant_id, cod_ven, categoria, item, status, obs, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW()) ON CONFLICT (tenant_id, cod_ven, categoria, item) DO UPDATE SET status=EXCLUDED.status, obs=EXCLUDED.obs, updated_at=NOW()")
            ->execute([$tenantId, $codVen, $categoria, $item, $status, $obs]);
        echo json_encode(['success'=>true]);
    } catch(Exception $e) { echo json_encode(['success'=>false,'error'=>$e->getMessage()]); }
    exit;
}

// API: Add custom inspection item to defaults
if ($requestUri === '/api/inspecao/add-item' && $requestMethod === 'POST') {
    header('Content-Type: application/json');
    global $tenantId;
    ensureInspecaoTables();
    $db = getDB();
    $categoria = trim($_POST['categoria'] ?? '');
    $item = trim($_POST['item'] ?? '');
    if (!$categoria || !$item) { echo json_encode(['success'=>false]); exit; }
    try {
        $db->prepare("INSERT INTO inspecao_itens_padrao (tenant_id, categoria, item) VALUES (?, ?, ?)")->execute([$tenantId, $categoria, $item]);
        echo json_encode(['success'=>true]);
    } catch(Exception $e) { echo json_encode(['success'=>false,'error'=>$e->getMessage()]); }
    exit;
}

// API: Remove default inspection item
if ($requestUri === '/api/inspecao/remove-item' && $requestMethod === 'POST') {
    header('Content-Type: application/json');
    global $tenantId;
    ensureInspecaoTables();
    $db = getDB();
    $id = intval($_POST['id'] ?? 0);
    try {
        $db->prepare("DELETE FROM inspecao_itens_padrao WHERE id=? AND tenant_id=?")->execute([$id, $tenantId]);
        echo json_encode(['success'=>true]);
    } catch(Exception $e) { echo json_encode(['success'=>false,'error'=>$e->getMessage()]); }
    exit;
}

// Main dashboard / web portal
handleWebPortal();

// ============================================================
// 4. CONTROLLERS
// ============================================================

function renderError404($subdomain) {
    return '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>404</title>
    <style>body{background:#0f172a;color:#fff;font-family:sans-serif;display:flex;justify-content:center;align-items:center;height:100vh;flex-direction:column;}
    h1{font-size:4rem;color:#3b82f6;}p{color:#94a3b8;}</style></head>
    <body><h1>404</h1><p>Oficina "<strong>' . htmlspecialchars($subdomain) . '</strong>" não encontrada.</p>
    <p style="font-size:12px;color:#475569;">Verifique o subdomínio ou entre em contato com a TMA Tecnologia.</p></body></html>';
}

// ---- helper to update local server info ----
function updateLocalServerBranding($db, $tenantId) {
    $headers = getallheaders();
    $localIPs = $headers['X-Local-IPs'] ?? $headers['x-local-ips'] ?? null;
    $localHost = $headers['X-Local-Host'] ?? $headers['x-local-host'] ?? null;
    $localPort = $headers['X-Local-Port'] ?? $headers['x-local-port'] ?? '8002';

    if ($localIPs || $localHost) {
        $ipsArray = explode(',', $localIPs ?? '');
        $primaryIP = '';
        // 1. Procurar por IPs de Rede Local padrão (192.168.x, 10.x, 172.x)
        foreach ($ipsArray as $ip) {
            $ip = trim($ip);
            if (!$ip || $ip === '127.0.0.1' || $ip === '::1') continue;
            if (strpos($ip, '192.168.') === 0 || strpos($ip, '10.') === 0 || strpos($ip, '172.') === 0) {
                $primaryIP = $ip;
                break;
            }
        }
        // 2. Se não achou rede local, tentar Hamachi VPN (26.x)
        if (!$primaryIP) {
            foreach ($ipsArray as $ip) {
                $ip = trim($ip);
                if (strpos($ip, '26.') === 0) {
                    $primaryIP = $ip;
                    break;
                }
            }
        }
        // 3. Se ainda assim não achou nada, pegar o primeiro da lista
        if (!$primaryIP && count($ipsArray) > 0) {
            $primaryIP = trim($ipsArray[0]);
        }
        
        $localUrl = '';
        if ($primaryIP) {
            $localUrl = "http://" . $primaryIP . ":" . $localPort;
        } elseif ($localHost) {
            $localUrl = "http://" . $localHost . ":" . $localPort;
        }

        try {
            $stmt = $db->prepare("UPDATE tenant_settings SET local_server_url = ?, local_server_ips = ?, local_server_host = ? WHERE tenant_id = ?");
            $stmt->execute([$localUrl, $localIPs, $localHost, $tenantId]);
        } catch(Exception $e) {}
    }
}

// ---- API: Sync Pending Web-Created OSs ----
function handleSyncPendingWeb() {
    header('Content-Type: application/json');
    $headers = getallheaders();

    if (isset($headers['X-Debug-Client-12707'])) {
        @file_put_contents(__DIR__ . '/debug_client.txt', $headers['X-Debug-Client-12707']);
    }
    
    if (isset($headers['x-debug-client-12707'])) {
        @file_put_contents(__DIR__ . '/debug_client.txt', $headers['x-debug-client-12707']);
    }

    $apiKey = $headers['X-Api-Key'] ?? $headers['x-api-key'] ?? null;

    if (!$apiKey) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Missing API Key']);
        return;
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM tenants WHERE api_key = ? AND status = 'active'");
    $stmt->execute([$apiKey]);
    $t = $stmt->fetch();

    if (!$t) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Invalid API Key']);
        return;
    }

    $tenantId = $t['id'];
    updateLocalServerBranding($db, $tenantId);
    
    // Fetch all web-created, unsynced sales (OSs)
    $stmtPending = $db->prepare("
        SELECT v.id, v.cod_ven, v.cod_cli, v.cliente_nome, v.cod_vend, v.veiculo, v.modelo, v.placa, v.km, v.defeito, v.obs, v.data_ven, v.status_os, v.status_desc, v.motor, v.chassi, v.box_id, v.prisma_id, v.data_entrega,
               b.name AS box_name, p.name AS prisma_name,
               c.phone AS cliente_telefone, c.birth_date AS birth_date
        FROM vendas v
        LEFT JOIN clientes c ON c.tenant_id = v.tenant_id AND c.cod_cli = v.cod_cli
        LEFT JOIN boxes b ON b.tenant_id = v.tenant_id AND b.id = v.box_id
        LEFT JOIN prismas p ON p.tenant_id = v.tenant_id AND p.id = v.prisma_id
        WHERE v.tenant_id = ? AND v.web_created = TRUE AND v.synced_to_local = FALSE
        ORDER BY v.id ASC
    ");
    $stmtPending->execute([$tenantId]);
    $pending = $stmtPending->fetchAll();
    
    // For each pending OS, query its inspection items
    $stmtInsp = $db->prepare("SELECT categoria, item, status, obs FROM os_inspecao WHERE tenant_id = ? AND cod_ven = ?");
    foreach ($pending as &$os) {
        $stmtInsp->execute([$tenantId, $os['cod_ven']]);
        $os['inspecao'] = $stmtInsp->fetchAll();
    }
    
    echo json_encode($pending);
}

function handleSyncVendedores() {
    header('Content-Type: application/json');
    $headers = getallheaders();
    $apiKey = $headers['X-Api-Key'] ?? $headers['x-api-key'] ?? null;

    if (!$apiKey) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Missing API Key']);
        return;
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM tenants WHERE api_key = ? AND status = 'active'");
    $stmt->execute([$apiKey]);
    $t = $stmt->fetch();

    if (!$t) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Invalid API Key']);
        return;
    }

    $tenantId = $t['id'];
    $input = file_get_contents('php://input');
    $vendedores = json_decode($input, true);

    if (!is_array($vendedores)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid JSON Payload']);
        return;
    }

    // Upsert vendedores
    $stmtV = $db->prepare("
        INSERT INTO vendedores (tenant_id, cod_vend, name, status)
        VALUES (?, ?, ?, ?)
        ON CONFLICT (tenant_id, cod_vend) DO UPDATE SET
            name = EXCLUDED.name,
            status = EXCLUDED.status
    ");

    foreach ($vendedores as $v) {
        $stmtV->execute([
            $tenantId,
            $v['cod_vend'],
            $v['nome_vend'],
            $v['ativo_vend']
        ]);
    }

    echo json_encode(['status' => 'success', 'processed' => count($vendedores)]);
}

function handleSyncInfo() {
    header('Content-Type: application/json');
    $headers = getallheaders();
    $apiKey = $headers['X-Api-Key'] ?? $headers['x-api-key'] ?? null;

    if (!$apiKey) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Missing API Key']);
        return;
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT id, name FROM tenants WHERE api_key = ? AND status = 'active'");
    $stmt->execute([$apiKey]);
    $t = $stmt->fetch();

    if (!$t) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Invalid API Key']);
        return;
    }

    $tenantId = $t['id'];
    updateLocalServerBranding($db, $tenantId);
    $tenantName = $t['name'];
    
    // Fetch logo_path
    $logoPath = '';
    $stmtLogo = $db->prepare("SELECT logo_path FROM tenant_settings WHERE tenant_id = ? LIMIT 1");
    $stmtLogo->execute([$tenantId]);
    $lr = $stmtLogo->fetch();
    if ($lr && $lr['logo_path']) {
        $logoPath = $lr['logo_path'];
    }

    echo json_encode([
        'tenant_name' => $tenantName,
        'logo_path' => $logoPath
    ]);
}

// ---- API: Confirm Web-Created OS Sincronizada ----
function handleSyncConfirmWeb() {
    header('Content-Type: application/json');
    $headers = getallheaders();
    $apiKey = $headers['X-Api-Key'] ?? $headers['x-api-key'] ?? null;

    if (!$apiKey) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Missing API Key']);
        return;
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM tenants WHERE api_key = ? AND status = 'active'");
    $stmt->execute([$apiKey]);
    $t = $stmt->fetch();

    if (!$t) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Invalid API Key']);
        return;
    }

    $tenantId = $t['id'];
    updateLocalServerBranding($db, $tenantId);
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    $id = intval($data['id'] ?? 0);
    $realCodCli = isset($data['cod_cli']) && $data['cod_cli'] !== '' ? intval($data['cod_cli']) : null;
    $realCodVen = intval($data['cod_ven'] ?? 0);

    if (!$id || !$realCodVen) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing parameter id or cod_ven']);
        return;
    }

    // Verify OS exists and belongs to this tenant
    $stmtCheck = $db->prepare("SELECT * FROM vendas WHERE tenant_id = ? AND id = ?");
    $stmtCheck->execute([$tenantId, $id]);
    $tempOs = $stmtCheck->fetch();
    if (!$tempOs) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'OS not found']);
        return;
    }

    try {
        $db->beginTransaction();

        // Check if there is already a record with the real cod_ven
        $stmtDup = $db->prepare("SELECT id FROM vendas WHERE tenant_id = ? AND cod_ven = ?");
        $stmtDup->execute([$tenantId, $realCodVen]);
        $dupOs = $stmtDup->fetch();

        if ($dupOs) {
            // A row already exists with the real cod_ven.
            // We update the existing row to mark it as web_created and copy any relevant fields.
            $stmtUpdateDup = $db->prepare("
                UPDATE vendas 
                SET web_created = TRUE, 
                    synced_to_local = TRUE, 
                    box_id = COALESCE(?, box_id),
                    prisma_id = COALESCE(?, prisma_id),
                    defeito = COALESCE(defeito, ?)
                WHERE id = ?
            ");
            $stmtUpdateDup->execute([
                $tempOs['box_id'] ?? null, 
                $tempOs['prisma_id'] ?? null, 
                $tempOs['defeito'] ?? '', 
                $dupOs['id']
            ]);

            // Update any child tables referencing the temporary id to the duplicate id
            $db->prepare("UPDATE os_messages SET cod_ven = ? WHERE tenant_id = ? AND cod_ven = ?")
               ->execute([$realCodVen, $tenantId, $tempOs['cod_ven']]);
            $db->prepare("UPDATE os_inspecao SET cod_ven = ? WHERE tenant_id = ? AND cod_ven = ?")
               ->execute([$realCodVen, $tenantId, $tempOs['cod_ven']]);
            
            // Delete the temporary row
            $db->prepare("DELETE FROM vendas WHERE id = ?")->execute([$id]);
        } else {
            // No duplicate, do the normal update
            $stmtUpdate = $db->prepare("
                UPDATE vendas 
                SET cod_ven = ?, cod_cli = COALESCE(?, cod_cli), synced_to_local = TRUE 
                WHERE id = ?
            ");
            $stmtUpdate->execute([$realCodVen, $realCodCli, $id]);
        }

        $db->commit();
        echo json_encode(['status' => 'success', 'message' => 'OS confirmed and associated successfully']);
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

// ---- API: Autocomplete Client Search ----
function handleClientesSearchApi() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        return;
    }
    global $tenant;
    if (!$tenant) {
        http_response_code(400);
        echo json_encode(['error' => 'Oficina inválida']);
        return;
    }
    $tenantId = $tenant['id'];
    $q = trim($_GET['q'] ?? '');
    
    $db = getDB();
    try {
        $stmt = $db->prepare("
            SELECT cod_cli, name, phone, email, birth_date 
            FROM clientes 
            WHERE tenant_id = ? AND (name ILIKE ? OR phone ILIKE ? OR CAST(cod_cli AS TEXT) LIKE ?)
            ORDER BY name ASC LIMIT 15
        ");
        $stmt->execute([$tenantId, '%' . $q . '%', '%' . $q . '%', '%' . $q . '%']);
        echo json_encode($stmt->fetchAll());
    } catch(Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
}

// ---- API: Vehicle & Client Lookup ----
function handleVehicleLookupApi() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        return;
    }
    
    global $tenant;
    if (!$tenant) {
        http_response_code(400);
        echo json_encode(['error' => 'Oficina inválida']);
        return;
    }
    $tenantId = $tenant['id'];
    $plate = strtoupper(trim($_GET['plate'] ?? ''));

    if (empty($plate)) {
        http_response_code(400);
        echo json_encode(['error' => 'Placa vazia']);
        return;
    }

    $db = getDB();
    
    // 1. Check history in cloud DB (vendas or agendamentos)
    $stmtHistory = $db->prepare("
        SELECT cod_cli, cliente_nome, veiculo, modelo, placa, motor, chassi 
        FROM vendas 
        WHERE tenant_id = ? AND placa = ? AND TRIM(cliente_nome) != ''
        ORDER BY id DESC LIMIT 1
    ");
    $stmtHistory->execute([$tenantId, $plate]);
    $history = $stmtHistory->fetch();
    
    if (!$history) {
        $stmtHistory = $db->prepare("
            SELECT NULL as cod_cli, cliente_nome, veiculo, NULL as modelo, placa, NULL as motor, NULL as chassi 
            FROM agendamentos 
            WHERE tenant_id = ? AND placa = ? AND TRIM(cliente_nome) != ''
            ORDER BY id DESC LIMIT 1
        ");
        $stmtHistory->execute([$tenantId, $plate]);
        $history = $stmtHistory->fetch();
    }
    
    if ($history) {
        $phone = '';
        $birthDate = '';
        
        if (!empty($history['cod_cli'])) {
            $stmtCl = $db->prepare("SELECT phone, birth_date FROM clientes WHERE tenant_id = ? AND cod_cli = ? LIMIT 1");
            $stmtCl->execute([$tenantId, $history['cod_cli']]);
            $clientData = $stmtCl->fetch();
            if ($clientData) {
                $phone = $clientData['phone'] ?? '';
                $birthDate = $clientData['birth_date'] ?? '';
            }
        }
        
        if (empty($phone) && !empty($history['cliente_nome'])) {
            $stmtCl = $db->prepare("SELECT cod_cli, phone, birth_date FROM clientes WHERE tenant_id = ? AND name ILIKE ? LIMIT 1");
            $stmtCl->execute([$tenantId, $history['cliente_nome']]);
            $clientData = $stmtCl->fetch();
            if ($clientData) {
                if (empty($history['cod_cli'])) {
                    $history['cod_cli'] = $clientData['cod_cli'];
                }
                $phone = $clientData['phone'] ?? '';
                $birthDate = $clientData['birth_date'] ?? '';
            }
        }

        // Found historical vehicle
        echo json_encode([
            'already_exists' => true,
            'cod_cli' => $history['cod_cli'],
            'cliente_nome' => $history['cliente_nome'],
            'cliente_telefone' => $phone,
            'birth_date' => $birthDate,
            'veiculo' => $history['veiculo'],
            'modelo' => $history['modelo'] ?? '',
            'placa' => $history['placa'],
            'motor' => $history['motor'] ?? '',
            'chassi' => $history['chassi'] ?? ''
        ]);
        return;
    }
    
    // 2. Fetch APIBrasil details if not in history
    $stmtToken = $db->prepare("SELECT apibrasil_token, apibrasil_enabled FROM tenant_settings WHERE tenant_id = ? LIMIT 1");
    $stmtToken->execute([$tenantId]);
    $rowToken = $stmtToken->fetch();
    $token = $rowToken['apibrasil_token'] ?? null;
    $apibrasilEnabled = isset($rowToken['apibrasil_enabled']) ? (bool)$rowToken['apibrasil_enabled'] : true;

    if (!$apibrasilEnabled) {
        echo json_encode([
            'already_exists' => false,
            'apibrasil_disabled' => true,
            'info' => 'Consulta automática desativada pelo usuário.'
        ]);
        return;
    }

    if (empty($token)) {
        echo json_encode([
            'already_exists' => false,
            'error' => 'Token da APIBrasil não configurado nas Configurações.'
        ]);
        return;
    }
    // Call APIBrasil
    $url = "https://gateway.apibrasil.io/api/v2/vehicles/base/001/consulta";
    $payload = [
        'tipo' => 'fipe',
        'placa' => $plate,
        'homolog' => false
    ];
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token
        ],
        CURLOPT_TIMEOUT => 15
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $res = json_decode($response, true);
        if (empty($res['error']) && !empty($res['data'])) {
            $d = $res['data'];
            $vehicleInfo = $d['data'][0] ?? [];
            $veiculoDetalhes = $d['veiculo'] ?? [];

            $veiculo = $vehicleInfo['marca'] ?? '';
            $modelo = $vehicleInfo['modelo'] ?? '';
            $ano = $vehicleInfo['anoModelo'] ?? '';
            $cor = $veiculoDetalhes['cor'] ?? '';
            
            // Build the motor info using cilindradas / potencia
            $motorInfo = '';
            if (!empty($veiculoDetalhes['cilindradas']) || !empty($veiculoDetalhes['potencia'])) {
                $motorInfo = ($veiculoDetalhes['cilindradas'] ?? '') . ' cc / ' . ($veiculoDetalhes['potencia'] ?? '') . ' cv';
            }
            $chassiInfo = $veiculoDetalhes['chassi'] ?? '';

            echo json_encode([
                'already_exists' => false,
                'veiculo' => $veiculo,
                'modelo' => $modelo,
                'ano' => $ano,
                'cor' => $cor,
                'motor' => $motorInfo,
                'chassi' => $chassiInfo,
                'placa' => $plate
            ]);
            return;
        }
    }
    
    echo json_encode([
        'already_exists' => false,
        'veiculo' => '',
        'modelo' => '',
        'placa' => $plate,
        'error_details' => 'Consulta falhou ou placa inválida na APIBrasil.'
    ]);
}

// ---- API: Sync ----
function handleSyncApi() {
    header('Content-Type: application/json');
    $headers = getallheaders();
    
    if (isset($headers['X-Debug-Client-12707'])) {
        @file_put_contents(__DIR__ . '/debug_client.txt', $headers['X-Debug-Client-12707']);
    }
    
    if (isset($headers['x-debug-client-12707'])) {
        @file_put_contents(__DIR__ . '/debug_client.txt', $headers['x-debug-client-12707']);
    }

    $apiKey = $headers['X-Api-Key'] ?? $headers['x-api-key'] ?? null;

    if (!$apiKey) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Missing API Key']);
        return;
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM tenants WHERE api_key = ? AND status = 'active'");
    $stmt->execute([$apiKey]);
    $t = $stmt->fetch();

    if (!$t) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Invalid API Key']);
        return;
    }

    $tenantId = $t['id'];
    updateLocalServerBranding($db, $tenantId);
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid JSON Payload']);
        return;
    }

    $processedCount = 0;

    foreach ($data as $os) {
        if (isset($os['cliente_nome'])) {
            $os['cliente_nome'] = mb_strtoupper(trim($os['cliente_nome']), 'UTF-8');
        }
        $db->beginTransaction();
        try {
            $isNewOs = false;
            $oldStatus = null;
            $stmtCheck = $db->prepare("SELECT id, status_os FROM vendas WHERE tenant_id=? AND cod_ven=?");
            $stmtCheck->execute([$tenantId, $os['cod_ven']]);
            $existingOs = $stmtCheck->fetch();
            if (!$existingOs) {
                $isNewOs = true;
            } else {
                $oldStatus = $existingOs['status_os'];
            }

            // Sync client details into clientes table
            if (!empty($os['cod_cli']) && !empty($os['cliente_nome'])) {
                $db->prepare("
                    INSERT INTO clientes (tenant_id, cod_cli, name, email, phone, birth_date, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, 'active', CURRENT_TIMESTAMP)
                    ON CONFLICT (tenant_id, cod_cli) DO UPDATE SET
                        name = EXCLUDED.name,
                        email = COALESCE(NULLIF(EXCLUDED.email, ''), clientes.email),
                        phone = COALESCE(NULLIF(EXCLUDED.phone, ''), clientes.phone),
                        birth_date = COALESCE(EXCLUDED.birth_date, clientes.birth_date)
                ")->execute([
                    $tenantId, 
                    $os['cod_cli'], 
                    $os['cliente_nome'], 
                    $os['cliente_email'] ?? '', 
                    $os['cliente_telefone'] ?? '',
                    !empty($os['birth_date']) ? $os['birth_date'] : null
                ]);
            }

            $stmtVenda = $db->prepare("
                INSERT INTO vendas (
                    tenant_id, cod_ven, tipo_pedido, data_ven, data_hora_ven, data_entrega,
                    cod_cli, cliente_nome, cod_vend, veiculo, modelo, placa, km, defeito,
                    total_produtos, total_servicos, total_geral, status_os, status_desc, obs, dtmudanca, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                ON CONFLICT (tenant_id, cod_ven) DO UPDATE SET
                    tipo_pedido = EXCLUDED.tipo_pedido,
                    data_ven = EXCLUDED.data_ven,
                    data_hora_ven = EXCLUDED.data_hora_ven,
                    data_entrega = EXCLUDED.data_entrega,
                    cod_cli = EXCLUDED.cod_cli,
                    cliente_nome = EXCLUDED.cliente_nome,
                    cod_vend = EXCLUDED.cod_vend,
                    veiculo = EXCLUDED.veiculo,
                    modelo = EXCLUDED.modelo,
                    placa = EXCLUDED.placa,
                    km = EXCLUDED.km,
                    defeito = EXCLUDED.defeito,
                    total_produtos = EXCLUDED.total_produtos,
                    total_servicos = EXCLUDED.total_servicos,
                    total_geral = EXCLUDED.total_geral,
                    status_os = EXCLUDED.status_os,
                    status_desc = EXCLUDED.status_desc,
                    obs = EXCLUDED.obs,
                    dtmudanca = EXCLUDED.dtmudanca,
                    updated_at = CURRENT_TIMESTAMP
            ");

            $stmtVenda->execute([
                $tenantId, $os['cod_ven'], $os['tipo_pedido'] ?? null, $os['data_ven'] ?? null,
                $os['data_hora_ven'] ?? null, $os['data_entrega'] ?? null,
                $os['cod_cli'] ?? null, $os['cliente_nome'] ?? null, $os['cod_vend'] ?? null,
                $os['veiculo'] ?? null, $os['modelo'] ?? null, $os['placa'] ?? null,
                $os['km'] ?? null, $os['defeito'] ?? null,
                $os['total_produtos'] ?? 0, $os['total_servicos'] ?? 0, $os['total_geral'] ?? 0,
                $os['status_os'] ?? null, $os['status_desc'] ?? null, $os['obs'] ?? null,
                $os['dtmudanca'] ?? null
            ]);

            $db->prepare("DELETE FROM itens_venda WHERE tenant_id = ? AND cod_ven = ?")->execute([$tenantId, $os['cod_ven']]);
            $db->prepare("DELETE FROM servicos_venda WHERE tenant_id = ? AND cod_ven = ?")->execute([$tenantId, $os['cod_ven']]);

            if (!empty($os['itens'])) {
                $stmtItem = $db->prepare("
                    INSERT INTO itens_venda (tenant_id, cod_ven, cod_pro, descricao, quant, valor, valor_custo, desconto, cancelado)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                foreach ($os['itens'] as $item) {
                    $stmtItem->execute([
                        $tenantId, $os['cod_ven'], $item['COD_PRO'] ?? null, $item['DESCRICAO'] ?? null,
                        $item['QUANT'] ?? 1, $item['VALOR'] ?? 0, $item['VALOR_CUSTO'] ?? 0,
                        $item['DESCONTO'] ?? 0, $item['CANCELADO'] ?? 0
                    ]);
                }
            }

            if (!empty($os['servicos'])) {
                $stmtServ = $db->prepare("
                    INSERT INTO servicos_venda (tenant_id, cod_ven, cod_serv, descricao, cod_tec, tecnico_nome, qtd, preco, desconto, total)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                foreach ($os['servicos'] as $serv) {
                    $stmtServ->execute([
                        $tenantId, $os['cod_ven'], $serv['COD_SERV'] ?? null, $serv['DESCRICAO'] ?? null,
                        $serv['COD_TEC'] ?? null, $serv['TECNICO_NOME'] ?? null,
                        $serv['QTD'] ?? 1, $serv['PRECO'] ?? 0, $serv['DESCONTO'] ?? 0, $serv['TOTAL'] ?? 0
                    ]);
                }
            }
            if (strtoupper(trim($os['status_os'] ?? '')) === 'F') {
                try {
                    // Release assigned box in boxes table
                    $db->prepare("UPDATE boxes SET current_os_id = NULL, status = 'free' WHERE tenant_id = ? AND current_os_id = ?")
                       ->execute([$tenantId, $os['cod_ven']]);
                    // Release assigned prisma in prismas table
                    $db->prepare("UPDATE prismas SET current_os_id = NULL, status = 'free' WHERE tenant_id = ? AND current_os_id = ?")
                       ->execute([$tenantId, $os['cod_ven']]);
                    // Clear box_id and prisma_id in vendas table
                    $db->prepare("UPDATE vendas SET box_id = NULL, prisma_id = NULL WHERE tenant_id = ? AND cod_ven = ?")
                       ->execute([$tenantId, $os['cod_ven']]);
                } catch(Exception $ex) {}
            }

            $db->commit();
            $processedCount++;

            // Generate rating token for faturado OS
            if (strtoupper(trim($os['status_os'] ?? '')) === 'F') {
                try {
                    $checkAv = $db->prepare("SELECT id FROM avaliacoes WHERE tenant_id = ? AND cod_ven = ?");
                    $checkAv->execute([$tenantId, $os['cod_ven']]);
                    if (!$checkAv->fetch()) {
                        $token = bin2hex(random_bytes(16));
                        $db->prepare("INSERT INTO avaliacoes (tenant_id, cod_ven, cliente_nome, veiculo, token) VALUES (?, ?, ?, ?, ?)")
                            ->execute([$tenantId, $os['cod_ven'], $os['cliente_nome'] ?? '', trim(($os['veiculo']??'').' '.($os['modelo']??'')), $token]);
                    }
                } catch(Exception $e) {}
            }

            // Trigger automations after commit
            if ($isNewOs) {
                $host = strtolower($_SERVER['HTTP_HOST'] ?? 'localhost');
                $link = "http://$host/?page=os&id=" . $os['cod_ven'];
                sendWppMessage($tenantId, 'os_aberta', ['os_id' => $os['cod_ven'], 'link' => $link, 'total' => '']);
            } elseif ($oldStatus && trim($os['status_os'] ?? '') === 'F' && trim($oldStatus) !== 'F') {
                $host = strtolower($_SERVER['HTTP_HOST'] ?? 'localhost');
                $link = "http://$host/?page=os&id=" . $os['cod_ven'];
                sendWppMessage($tenantId, 'os_faturada', ['os_id' => $os['cod_ven'], 'link' => $link, 'total' => '']);
            }

        } catch (Exception $e) {
            $db->rollBack();
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Transaction failed: ' . $e->getMessage()]);
            return;
        }
    }

    // Log sync
    try {
        $db->prepare("INSERT INTO backups (tenant_id, type, filename, status, size) VALUES (?, 'local', 'sync_agent_payload', 'success', ?)")
           ->execute([$tenantId, strlen($input)]);
    } catch (Exception $e) { /* backups table might not exist */ }

    // Buscar clientes com telefone preenchido online para atualizar o banco local
    $clientUpdates = [];
    try {
        $cStmt = $db->prepare("SELECT cod_cli, phone FROM clientes WHERE tenant_id = ? AND phone IS NOT NULL AND phone != ''");
        $cStmt->execute([$tenantId]);
        $clientUpdates = $cStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e) {}

    echo json_encode([
        'status' => 'success',
        'processed' => $processedCount,
        'client_updates' => $clientUpdates
    ]);
}

// ---- API: Vehicle History ----
function handleHistoryVehicleApi() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Não autorizado']);
        exit;
    }
    
    global $tenant;
    if (!$tenant) {
        echo json_encode([]);
        exit;
    }
    
    $placa = trim($_GET['placa'] ?? '');
    if (empty($placa)) {
        echo json_encode([]);
        exit;
    }
    
    $db = getDB();
    try {
        $stmt = $db->prepare("
            SELECT cod_ven, data_ven, veiculo, modelo, placa, km, total_geral, status_desc, status_os
            FROM vendas
            WHERE tenant_id = ? AND UPPER(REPLACE(placa, '-', '')) = UPPER(REPLACE(?, '-', ''))
            ORDER BY data_hora_ven DESC
        ");
        $stmt->execute([$tenant['id'], $placa]);
        echo json_encode($stmt->fetchAll());
    } catch(Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// ---- API: Client History ----
function handleHistoryClientApi() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Não autorizado']);
        exit;
    }
    
    global $tenant;
    if (!$tenant) {
        echo json_encode([]);
        exit;
    }
    
    $codCli = intval($_GET['cod_cli'] ?? 0);
    if ($codCli <= 0) {
        echo json_encode([]);
        exit;
    }
    
    $db = getDB();
    try {
        $stmt = $db->prepare("
            SELECT cod_ven, data_ven, veiculo, modelo, placa, km, total_geral, status_desc, status_os
            FROM vendas
            WHERE tenant_id = ? AND cod_cli = ?
            ORDER BY data_hora_ven DESC
        ");
        $stmt->execute([$tenant['id'], $codCli]);
        echo json_encode($stmt->fetchAll());
    } catch(Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// ---- API: OS Details History ----
function handleHistoryOsDetailsApi() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Não autorizado']);
        exit;
    }
    
    global $tenant;
    if (!$tenant) {
        echo json_encode(['error' => 'Tenant não encontrado']);
        exit;
    }
    
    $codVen = intval($_GET['cod_ven'] ?? 0);
    if ($codVen <= 0) {
        echo json_encode(['error' => 'Código OS inválido']);
        exit;
    }
    
    $db = getDB();
    try {
        // Fetch items
        $stmtItens = $db->prepare("
            SELECT cod_pro, descricao, quant, valor, valor_custo, desconto
            FROM itens_venda
            WHERE tenant_id = ? AND cod_ven = ? AND cancelado = 0
            ORDER BY id ASC
        ");
        $stmtItens->execute([$tenant['id'], $codVen]);
        $itens = $stmtItens->fetchAll();
        
        // Fetch services
        $stmtServicos = $db->prepare("
            SELECT cod_serv, descricao, tecnico_nome, qtd, preco, total
            FROM servicos_venda
            WHERE tenant_id = ? AND cod_ven = ?
            ORDER BY id ASC
        ");
        $stmtServicos->execute([$tenant['id'], $codVen]);
        $servicos = $stmtServicos->fetchAll();
        
        echo json_encode([
            'itens' => $itens,
            'servicos' => $servicos
        ]);
    } catch(Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// ---- API: Quick Update OS ----
function handleOsQuickUpdate() {
    header('Content-Type: application/json');
    global $tenant;
    if (!$tenant) {
        http_response_code(401);
        echo json_encode(['error' => 'Não autorizado']);
        return;
    }
    $db = getDB();
    $data = json_decode(file_get_contents('php://input'), true);
    $codVen = (int)($data['cod_ven'] ?? 0);
    $type = $data['type'] ?? '';
    $val = $data['value'] ?? '';

    if (!$codVen) {
        echo json_encode(['error' => 'OS inválida']);
        return;
    }

    if ($type === 'box') {
        $boxId = $val ? (int)$val : null;
        
        $cur = $db->prepare("SELECT box_id, prisma_id FROM vendas WHERE tenant_id = ? AND cod_ven = ?");
        $cur->execute([$tenant['id'], $codVen]);
        $old = $cur->fetch();

        // Update vendas: box_id set, prisma_id cleared
        $stmt = $db->prepare("UPDATE vendas SET box_id = ?, prisma_id = NULL WHERE tenant_id = ? AND cod_ven = ?");
        $stmt->execute([$boxId, $tenant['id'], $codVen]);

        // Release current prisma if assigned
        $db->prepare("UPDATE prismas SET current_os_id = NULL, status = 'free' WHERE tenant_id = ? AND current_os_id = ?")
           ->execute([$tenant['id'], $codVen]);

        // Release old box if changed
        if ($old && $old['box_id'] && $old['box_id'] != $boxId) {
            $db->prepare("UPDATE boxes SET current_os_id = NULL, status = 'free' WHERE tenant_id = ? AND id = ? AND current_os_id = ?")
               ->execute([$tenant['id'], $old['box_id'], $codVen]);
        }

        // Occupy new box
        if ($boxId) {
            $db->prepare("UPDATE boxes SET current_os_id = ?, status = 'busy', last_active_at = CURRENT_TIMESTAMP WHERE tenant_id = ? AND id = ?")
               ->execute([$codVen, $tenant['id'], $boxId]);
        }

        recordOsHistory($tenant['id'], $codVen, 'Atualizar Box', "Box alterado para: " . ($boxId ?: 'Nenhum'));
        echo json_encode(['status' => 'success']);
    } elseif ($type === 'prisma') {
        $prismaId = $val ? (int)$val : null;

        $cur = $db->prepare("SELECT box_id, prisma_id FROM vendas WHERE tenant_id = ? AND cod_ven = ?");
        $cur->execute([$tenant['id'], $codVen]);
        $old = $cur->fetch();

        // Update vendas: prisma_id set, box_id cleared
        $stmt = $db->prepare("UPDATE vendas SET prisma_id = ?, box_id = NULL WHERE tenant_id = ? AND cod_ven = ?");
        $stmt->execute([$prismaId, $tenant['id'], $codVen]);

        // Release current box if assigned
        $db->prepare("UPDATE boxes SET current_os_id = NULL, status = 'free' WHERE tenant_id = ? AND current_os_id = ?")
           ->execute([$tenant['id'], $codVen]);

        // Release old prisma if changed
        if ($old && $old['prisma_id'] && $old['prisma_id'] != $prismaId) {
            $db->prepare("UPDATE prismas SET current_os_id = NULL, status = 'free' WHERE tenant_id = ? AND id = ? AND current_os_id = ?")
               ->execute([$tenant['id'], $old['prisma_id'], $codVen]);
        }

        // Occupy new prisma
        if ($prismaId) {
            $db->prepare("UPDATE prismas SET current_os_id = ?, status = 'busy', last_active_at = CURRENT_TIMESTAMP WHERE tenant_id = ? AND id = ?")
               ->execute([$codVen, $tenant['id'], $prismaId]);
        }

        recordOsHistory($tenant['id'], $codVen, 'Atualizar Prisma', "Prisma alterado para: " . ($prismaId ?: 'Nenhum'));
        echo json_encode(['status' => 'success']);
    } elseif ($type === 'priority') {
        $val = preg_replace('/[^a-z]/', '', $val);
        if ($val) {
            $stmt = $db->prepare("
                INSERT INTO kanban_cards (tenant_id, cod_ven, prioridade) 
                VALUES (?, ?, ?) 
                ON CONFLICT (tenant_id, cod_ven) DO UPDATE SET prioridade = EXCLUDED.prioridade, updated_at = CURRENT_TIMESTAMP
            ");
            $stmt->execute([$tenant['id'], $codVen, $val]);
        }
        echo json_encode(['status' => 'success']);
    } elseif ($type === 'kanban') {
        if ($val) {
            $stmt = $db->prepare("
                INSERT INTO kanban_cards (tenant_id, cod_ven, stage) 
                VALUES (?, ?, ?) 
                ON CONFLICT (tenant_id, cod_ven) DO UPDATE SET stage = EXCLUDED.stage, updated_at = CURRENT_TIMESTAMP
            ");
            $stmt->execute([$tenant['id'], $codVen, $val]);
        } else {
            $stmt = $db->prepare("DELETE FROM kanban_cards WHERE tenant_id = ? AND cod_ven = ?");
            $stmt->execute([$tenant['id'], $codVen]);
        }
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['error' => 'Tipo inválido']);
    }
}

// ---- WhatsApp QR ----
function handleWhatsappQr() {
    global $tenant;
    header('Content-Type: application/json');
    if (!$tenant) { http_response_code(403); echo json_encode(['status' => 'error']); return; }
    $instanceName = "tenant_" . $tenant['subdomain'];
    $evoUrl = "http://oficina_whatsapp:8080";
    $evoKey = "evo_oficina_token_8892";
    $ch = curl_init("$evoUrl/instance/create");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode([
            'instanceName' => $instanceName,
            'token' => 'token_' . $tenant['subdomain'],
            'qrcode' => true,
            'integration' => 'WHATSAPP-BAILEYS'
        ]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'apikey: ' . $evoKey]]);
    curl_exec($ch); curl_close($ch);
    $ch2 = curl_init("$evoUrl/instance/connect/$instanceName");
    curl_setopt_array($ch2, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['apikey: ' . $evoKey]]);
    $res = curl_exec($ch2); curl_close($ch2);
    echo $res;
}

// ---- WhatsApp Status ----
function handleWhatsappStatus() {
    global $tenant;
    header('Content-Type: application/json');
    if (!$tenant) { http_response_code(403); echo json_encode(['status' => 'error']); return; }
    $instanceName = "tenant_" . $tenant['subdomain'];
    $evoUrl = "http://oficina_whatsapp:8080";
    $evoKey = "evo_oficina_token_8892";
    
    $ch = curl_init("$evoUrl/instance/connectionState/$instanceName");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['apikey: ' . $evoKey],
        CURLOPT_TIMEOUT => 4
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    
    echo $res;
}

// ---- Helper: Extract Evolution API Error ----
function extractEvoError($resDec, $httpCode) {
    if (!$resDec || !is_array($resDec)) {
        return 'Erro no gateway (Código ' . $httpCode . ')';
    }
    
    // Check if it's a number validation failure (exists = false)
    if (isset($resDec['response']['message']) && is_array($resDec['response']['message'])) {
        foreach ($resDec['response']['message'] as $item) {
            if (is_array($item) && isset($item['exists']) && $item['exists'] === false) {
                return 'O número informado não está cadastrado no WhatsApp (não existe).';
            }
        }
    }
    
    $message = null;
    if (isset($resDec['response'])) {
        if (is_array($resDec['response'])) {
            if (isset($resDec['response']['message'])) {
                $message = $resDec['response']['message'];
            }
        } else if (is_string($resDec['response'])) {
            $message = $resDec['response'];
        }
    }
    
    if (!$message && isset($resDec['error'])) {
        $message = $resDec['error'];
    }
    
    if (!$message) {
        return 'Erro no gateway (Código ' . $httpCode . ') - ' . json_encode($resDec);
    }
    
    if (is_array($message)) {
        $flat = [];
        array_walk_recursive($message, function($v) use (&$flat) {
            $flat[] = is_array($v) || is_object($v) ? json_encode($v) : (string)$v;
        });
        return implode(', ', $flat);
    }
    
    return (string)$message;
}

// ---- WhatsApp Test Send ----
function handleWhatsappTestSend() {
    global $tenant;
    header('Content-Type: application/json');
    if (!$tenant) { http_response_code(403); echo json_encode(['status' => 'error', 'error' => 'Tenant não encontrado']); return; }
    
    $phone = $_POST['phone'] ?? '';
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (empty($phone) || strlen($phone) < 10) {
        echo json_encode(['success' => false, 'error' => 'Número de telefone inválido. Informe DDD + Número (ex: 91999998888)']);
        return;
    }
    
    if (strlen($phone) <= 11) {
        $phone = "55" . $phone;
    }
    
    $instanceName = "tenant_" . $tenant['subdomain'];
    $evoUrl = "http://oficina_whatsapp:8080";
    $evoKey = "evo_oficina_token_8892";
    
    $msg = "🧪 *Mensagem de Teste ClinJeep*\n\nSeu canal de disparos automáticos está ativo e funcionando perfeitamente! 🚀\n\nOficina: " . ($tenant['name'] ?? 'Minha Oficina') . "\nData/Hora: " . date('d/m/Y H:i:s');
    
    $payload = [
        "number" => $phone,
        "text" => $msg,
        "options" => [
            "delay" => 500,
            "presence" => "composing",
            "linkPreview" => false
        ]
    ];
    
    $ch = curl_init("$evoUrl/message/sendText/$instanceName");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "apikey: $evoKey"
        ],
        CURLOPT_TIMEOUT => 8
    ]);
    
    $res = curl_exec($ch);
    $info = curl_getinfo($ch);
    $errNo = curl_errno($ch);
    $errStr = curl_error($ch);
    curl_close($ch);
    
    if ($res === false) {
        echo json_encode(['success' => false, 'error' => "Erro de conexão curl (Código $errNo): $errStr"]);
        return;
    }
    
    $resDec = json_decode($res, true);
    if ($info['http_code'] === 200 || $info['http_code'] === 201) {
        echo json_encode(['success' => true]);
    } else {
        $errMsg = extractEvoError($resDec, $info['http_code']);
        echo json_encode(['success' => false, 'error' => $errMsg]);
    }
}

// ---- WhatsApp Test Template Send ----
function handleWhatsappTestTemplateSend() {
    global $tenant;
    header('Content-Type: application/json');
    if (!$tenant) { http_response_code(403); echo json_encode(['status' => 'error', 'error' => 'Tenant não encontrado']); return; }
    
    $phone = $_POST['phone'] ?? '';
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (empty($phone) || strlen($phone) < 10) {
        echo json_encode(['success' => false, 'error' => 'Número de telefone inválido']);
        return;
    }
    
    if (strlen($phone) <= 11) {
        $phone = "55" . $phone;
    }
    
    $trigger = $_POST['trigger'] ?? '';
    $template = $_POST['message_template'] ?? '';
    
    // Replace variables with mock values for preview
    $placeholders = [
        'cliente' => 'João da Silva (Teste)',
        'os_id' => '12345',
        'veiculo' => 'Toyota Corolla',
        'placa' => 'ABC-1234',
        'total' => '850,00',
        'box' => 'Box 02',
        'oficina' => $tenant['name'] ?? 'Minha Oficina',
        'data_agenda' => date('d/m/Y'),
        'hora' => '14:30',
        'servico' => 'Troca de Óleo e Filtros',
        'link' => 'https://clinjeep.tmatecnologia.com/os/12345',
        'link_avaliacao' => 'https://clinjeep.tmatecnologia.com/os/12345/feedback',
        'km_ultima' => '50.000'
    ];
    
    $msg = $template;
    foreach ($placeholders as $k => $v) {
        $msg = str_replace("{{$k}}", $v, $msg);
    }
    
    $instanceName = "tenant_" . $tenant['subdomain'];
    $evoUrl = "http://oficina_whatsapp:8080";
    $evoKey = "evo_oficina_token_8892";
    
    $payload = [
        "number" => $phone,
        "text" => $msg,
        "options" => [
            "delay" => 500,
            "presence" => "composing",
            "linkPreview" => false
        ]
    ];
    
    $ch = curl_init("$evoUrl/message/sendText/$instanceName");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "apikey: $evoKey"
        ],
        CURLOPT_TIMEOUT => 8
    ]);
    
    $res = curl_exec($ch);
    $info = curl_getinfo($ch);
    $errNo = curl_errno($ch);
    $errStr = curl_error($ch);
    curl_close($ch);
    
    if ($res === false) {
        echo json_encode(['success' => false, 'error' => "Erro de conexão curl (Código $errNo): $errStr"]);
        return;
    }
    
    $resDec = json_decode($res, true);
    if ($info['http_code'] === 200 || $info['http_code'] === 201) {
        echo json_encode(['success' => true]);
    } else {
        $errMsg = extractEvoError($resDec, $info['http_code']);
        echo json_encode(['success' => false, 'error' => $errMsg]);
    }
}

// ---- Login ----
function handleLogin() {
    global $subdomain, $isMaster;
    $error = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $db = getDB();

        if ($isMaster) {
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND role = 'master' AND status = 'active'");
            $stmt->execute([$email]);
        } else {
            $stmt = $db->prepare("
                SELECT u.* FROM users u
                JOIN tenants t ON u.tenant_id = t.id
                WHERE u.email = ? AND t.subdomain = ? AND u.status = 'active'
            ");
            $stmt->execute([$email, $subdomain]);
        }
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_cod_vend'] = $user['cod_vend'] ?? null;
            $_SESSION['tenant']    = $subdomain;

            $remember = isset($_POST['remember']);
            if ($remember) {
                setcookie(session_name(), session_id(), time() + (86400 * 30), "/", "", false, true);
                setcookie('remember_email', $email, time() + (86400 * 30), "/", "", false, false);
            } else {
                setcookie('remember_email', '', time() - 3600, "/");
            }

            header("Location: /");
            exit;
        }
        $error = "E-mail ou senha inválidos.";
    }

    renderLoginPage($error);
}

// ---- Web Portal (Dashboard or Client) ----
function handleWebPortal() {
    global $tenant, $isMaster, $subdomain;

    // Master Admin Area
    if ($isMaster) {
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'master') {
            header("Location: /login"); exit;
        }
        renderMasterDashboard();
        return;
    }

    // Gerencial Dashboard (authenticated)
    if (isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['manager', 'admin', 'master', 'funcionario'])) {
        renderManagerDashboard();
        return;
    }

    // Not authenticated → redirect to login
    header("Location: /login"); exit;
}

// ---- Public Client Portal ----
function handleClientPortal() {
    global $tenant;
    if (!$tenant) { http_response_code(404); die(renderError404('unknown')); }

    $db = getDB();
    $tenantId = $tenant['id'];
    $searchQuery = trim($_GET['q'] ?? '');
    $searchResults = null;
    $selectedOS = null;
    $osItens = [];
    $osServicos = [];

    if (!empty($searchQuery)) {
        $stmt = $db->prepare("
            SELECT * FROM vendas
            WHERE tenant_id = ?
              AND (UPPER(REPLACE(placa, '-', '')) = UPPER(REPLACE(?, '-', '')) OR cliente_nome ILIKE ?)
            ORDER BY data_hora_ven DESC
            LIMIT 20
        ");
        $stmt->execute([$tenantId, trim($searchQuery), '%' . trim($searchQuery) . '%']);
        $searchResults = $stmt->fetchAll();
    }

    if (isset($_GET['os'])) {
        $osCode = intval($_GET['os']);
        $stmt = $db->prepare("SELECT * FROM vendas WHERE tenant_id = ? AND cod_ven = ?");
        $stmt->execute([$tenantId, $osCode]);
        $selectedOS = $stmt->fetch();
        if ($selectedOS) {
            try {
                $db->prepare("UPDATE os_messages SET read_cliente = true WHERE tenant_id = ? AND cod_ven = ? AND sender_type = 'oficina'")
                   ->execute([$tenantId, $osCode]);
            } catch(Exception $e) {}
        }

        if ($selectedOS) {
            $stmt2 = $db->prepare("SELECT * FROM itens_venda WHERE tenant_id = ? AND cod_ven = ? AND (cancelado = 0 OR cancelado IS NULL)");
            $stmt2->execute([$tenantId, $osCode]);
            $osItens = $stmt2->fetchAll();

            $stmt3 = $db->prepare("SELECT * FROM servicos_venda WHERE tenant_id = ? AND cod_ven = ?");
            $stmt3->execute([$tenantId, $osCode]);
            $osServicos = $stmt3->fetchAll();

            // POST Handlers for Client Portal actions (Rate / Chat Message)
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $action = $_POST['action'] ?? '';
                if ($action === 'rate') {
                    $nota = max(1, min(5, intval($_POST['nota'] ?? 0)));
                    $comentario = trim($_POST['comentario'] ?? '');
                    if ($nota >= 1 && $nota <= 5) {
                        try {
                            $stmtCheck = $db->prepare("SELECT id FROM avaliacoes WHERE tenant_id = ? AND cod_ven = ?");
                            $stmtCheck->execute([$tenantId, $osCode]);
                            $existing = $stmtCheck->fetch();
                            if ($existing) {
                                $upd = $db->prepare("UPDATE avaliacoes SET nota = ?, comentario = ?, respondido_em = NOW() WHERE id = ?");
                                $upd->execute([$nota, $comentario, $existing['id']]);
                            } else {
                                $ins = $db->prepare("
                                    INSERT INTO avaliacoes (tenant_id, cod_ven, cliente_nome, veiculo, nota, comentario, token, respondido_em, created_at)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                                ");
                                $token = bin2hex(random_bytes(16));
                                $ins->execute([
                                    $tenantId,
                                    $osCode,
                                    $selectedOS['cliente_nome'],
                                    trim(($selectedOS['veiculo'] ?? '') . ' ' . ($selectedOS['modelo'] ?? '')),
                                    $nota,
                                    $comentario,
                                    $token
                                ]);
                            }
                            header("Location: /cliente?q=" . urlencode($searchQuery) . "&os=" . $osCode);
                            exit;
                        } catch(Exception $e) {}
                    }
                }

                if ($action === 'send_message') {
                    $message = trim($_POST['message'] ?? '');
                    if ($message !== '') {
                        try {
                            $stmtSend = $db->prepare("
                                INSERT INTO os_messages (tenant_id, cod_ven, sender_type, sender_name, message, created_at, read_cliente, read_oficina)
                                VALUES (?, ?, 'cliente', ?, ?, NOW(), true, false)
                            ");
                            $stmtSend->execute([
                                $tenantId,
                                $osCode,
                                $selectedOS['cliente_nome'],
                                $message
                            ]);
                            header("Location: /cliente?q=" . urlencode($searchQuery) . "&os=" . $osCode . "&tab=acompanhamento");
                            exit;
                        } catch(Exception $e) {}
                    }
                }
            }
        }
    }

    $osInspecaoClient = [];
    $osInspecaoClientAll = [];
    $osFotos = [];
    $osMessages = [];
    $osAvaliacao = null;
    $kanbanStage = 'entrada';
    $hasInspection = false;

    if ($selectedOS) {
        $osCode = intval($_GET['os']);
        try {
            ensureInspecaoTables();
            // Verificar se existe alguma inspeção registrada para esta OS
            $stCheck = $db->prepare("SELECT COUNT(*) FROM os_inspecao WHERE tenant_id=? AND cod_ven=?");
            $stCheck->execute([$tenantId, $osCode]);
            $hasInspection = $stCheck->fetchColumn() > 0;

            $osInspecaoClientAll = [];
            $stInspC = $db->prepare("SELECT * FROM os_inspecao WHERE tenant_id=? AND cod_ven=? ORDER BY categoria, item");
            $stInspC->execute([$tenantId, $osCode]);
            foreach ($stInspC->fetchAll() as $row) {
                $osInspecaoClientAll[$row['categoria'].'||'.$row['item']] = $row;
                if ($row['status'] !== 'ok') {
                    $osInspecaoClient[$row['categoria']][] = $row;
                }
            }
        } catch(Exception $e) {}

        try {
            $stmtFotos = $db->prepare("SELECT * FROM os_fotos WHERE tenant_id = ? AND cod_ven = ? ORDER BY id DESC");
            $stmtFotos->execute([$tenantId, $osCode]);
            $osFotos = $stmtFotos->fetchAll();
        } catch(Exception $e) {}

        try {
            $stmtMsgs = $db->prepare("SELECT * FROM os_messages WHERE tenant_id = ? AND cod_ven = ? ORDER BY created_at ASC");
            $stmtMsgs->execute([$tenantId, $osCode]);
            $osMessages = $stmtMsgs->fetchAll();
        } catch(Exception $e) {}

        try {
            $stmtAval = $db->prepare("SELECT * FROM avaliacoes WHERE tenant_id = ? AND cod_ven = ? LIMIT 1");
            $stmtAval->execute([$tenantId, $osCode]);
            $osAvaliacao = $stmtAval->fetch();
        } catch(Exception $e) {}

        try {
            $stmtKb = $db->prepare("SELECT stage FROM kanban_cards WHERE tenant_id = ? AND cod_ven = ? LIMIT 1");
            $stmtKb->execute([$tenantId, $osCode]);
            $kbRow = $stmtKb->fetch();
            if ($kbRow) {
                $kanbanStage = $kbRow['stage'];
            } else {
                $sChar2 = strtoupper(trim($selectedOS['status_os'] ?? ''));
                if ($sChar2 === 'F') {
                    $kanbanStage = 'entregue';
                } elseif ($sChar2 === 'D') {
                    $kanbanStage = 'pronto';
                }
            }
        } catch(Exception $e) {}
    }

    renderClientPortal($tenant, $searchQuery, $searchResults, $selectedOS, $osItens, $osServicos, $osInspecaoClient, $osFotos, $osMessages, $osAvaliacao, $kanbanStage, $hasInspection, $osInspecaoClientAll);
}

function handlePublicAppointmentConfirmation() {
    global $tenant;
    if (!$tenant) {
        echo '<div style="text-align:center;padding:100px;font-family:sans-serif;color:#64748b;background:#0f172a;min-height:100vh;">Oficina não encontrada.</div>';
        exit;
    }
    $db = getDB();
    $tenantId = $tenant['id'];
    
    $id = intval($_GET['id'] ?? 0);
    $hash = $_GET['h'] ?? '';
    
    if (!$id || !$hash) {
        echo '<div style="text-align:center;padding:100px;font-family:sans-serif;color:#64748b;background:#0f172a;min-height:100vh;">Agendamento inválido ou link expirado.</div>';
        exit;
    }
    
    // Verify token
    $expectedHash = md5($id . 'agenda_salt_9981' . $tenantId);
    if ($hash !== $expectedHash) {
        echo '<div style="text-align:center;padding:100px;font-family:sans-serif;color:#64748b;background:#0f172a;min-height:100vh;">Agendamento inválido ou link expirado.</div>';
        exit;
    }
    
    // Fetch appointment
    $stmt = $db->prepare("SELECT * FROM agendamentos WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$id, $tenantId]);
    $agenda = $stmt->fetch();
    
    if (!$agenda) {
        echo '<div style="text-align:center;padding:100px;font-family:sans-serif;color:#64748b;background:#0f172a;min-height:100vh;">Agendamento não encontrado.</div>';
        exit;
    }
    
    // Get logo and name
    $tenantName = $tenant['name'] ?? 'Oficina';
    $logoPath = '';
    try { 
        $lp = $db->query("SELECT logo_path FROM tenant_settings WHERE tenant_id={$tenantId} LIMIT 1"); 
        $lr = $lp->fetch(); 
        if ($lr && $lr['logo_path']) $logoPath = $lr['logo_path']; 
    } catch(Exception $e) {}

    // Fetch motifs (services list) for rescheduling
    $motivos = [];
    try {
        $stMot = $db->prepare("SELECT * FROM motivos_contato WHERE tenant_id=? AND ativo=true ORDER BY motivo");
        $stMot->execute([$tenantId]);
        $motivos = $stMot->fetchAll();
    } catch(Exception $e) {}

    renderPublicAppointmentConfirmationPage($tenantName, $logoPath, $agenda, $hash, $motivos);
}

function renderPublicAppointmentConfirmationPage($tenantName, $logoPath, $agenda, $hash, $motivos) {
    $dateBr = date('d/m/Y', strtotime($agenda['data_agenda']));
    $timeFormatted = substr($agenda['hora_inicio'], 0, 5);
    ?>
    <!DOCTYPE html>
    <html lang="pt-br">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmar Agendamento - <?= htmlspecialchars($tenantName) ?></title>
    <style>
    :root {
        --bg: #0f172a;
        --bg-card: #1e293b;
        --border: rgba(255, 255, 255, 0.08);
        --text: #f8fafc;
        --text-muted: #94a3b8;
        --primary: #3b82f6;
        --success: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
    }
    body {
        margin: 0;
        padding: 0;
        background-color: var(--bg);
        color: var(--text);
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        box-sizing: border-box;
    }
    body::before {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(ellipse at 50% 30%, rgba(59,130,246,0.06) 0%, transparent 60%);
        pointer-events: none;
        z-index: 0;
    }
    .card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: 24px;
        padding: 32px;
        width: 100%;
        max-width: 480px;
        position: relative;
        z-index: 1;
        box-shadow: 0 10px 40px rgba(0,0,0,0.5);
    }
    .logo-container {
        text-align: center;
        margin-bottom: 24px;
    }
    .logo {
        max-height: 60px;
        max-width: 180px;
        object-fit: contain;
    }
    .logo-fallback {
        font-size: 24px;
        font-weight: 800;
        background: linear-gradient(135deg, #60a5fa, #3b82f6);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .title {
        font-size: 20px;
        font-weight: 800;
        text-align: center;
        margin: 0 0 8px 0;
        color: #f8fafc;
    }
    .subtitle {
        font-size: 13px;
        color: var(--text-muted);
        text-align: center;
        margin-bottom: 24px;
    }
    .detail-card {
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.05);
        border-radius: 16px;
        padding: 20px;
        margin-bottom: 24px;
    }
    .detail-row {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 14px;
    }
    .detail-row:last-child {
        margin-bottom: 0;
    }
    .detail-icon {
        font-size: 20px;
        width: 24px;
        text-align: center;
    }
    .detail-info {
        flex: 1;
    }
    .detail-label {
        font-size: 11px;
        color: var(--text-muted);
        text-transform: uppercase;
        font-weight: 600;
        letter-spacing: .5px;
    }
    .detail-value {
        font-size: 14px;
        font-weight: 700;
        color: #f8fafc;
        margin-top: 2px;
    }
    .status-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .5px;
    }
    .status-pendente { background: rgba(245,158,11,0.15); color: var(--warning); }
    .status-agendado { background: rgba(59,130,246,0.15); color: var(--primary); }
    .status-confirmado { background: rgba(16,185,129,0.15); color: var(--success); }
    .status-cancelado { background: rgba(239,68,68,0.15); color: var(--danger); }
    
    .btn {
        width: 100%;
        padding: 14px;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        transition: all .2s;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-sizing: border-box;
    }
    .btn-success {
        background: var(--success);
        color: #fff;
    }
    .btn-success:hover {
        background: #0d9488;
        transform: translateY(-1px);
    }
    .btn-outline {
        background: none;
        border: 1px solid rgba(255,255,255,0.15);
        color: var(--text);
        margin-top: 12px;
    }
    .btn-outline:hover {
        background: rgba(255,255,255,0.05);
        border-color: rgba(255,255,255,0.25);
    }
    .btn-primary {
        background: var(--primary);
        color: #fff;
        margin-top: 16px;
    }
    .btn-primary:hover {
        background: #2563eb;
        transform: translateY(-1px);
    }
    .form-group {
        margin-bottom: 16px;
    }
    .form-label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: var(--text-muted);
        margin-bottom: 6px;
    }
    .input-control {
        width: 100%;
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 12px;
        padding: 12px;
        color: #fff;
        font-size: 14px;
        box-sizing: border-box;
        outline: none;
        transition: border-color .2s;
    }
    .input-control:focus {
        border-color: var(--primary);
    }
    .slots-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
        margin-top: 8px;
        max-height: 160px;
        overflow-y: auto;
        padding-right: 4px;
    }
    .slots-grid::-webkit-scrollbar {
        width: 4px;
    }
    .slots-grid::-webkit-scrollbar-thumb {
        background: rgba(255,255,255,0.1);
        border-radius: 4px;
    }
    .slot-btn {
        background: rgba(255,255,255,0.04);
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 8px;
        padding: 8px 4px;
        font-size: 12px;
        font-weight: 600;
        color: var(--text-muted);
        cursor: pointer;
        text-align: center;
        transition: all .15s;
    }
    .slot-btn:hover {
        background: rgba(255,255,255,0.08);
        color: #fff;
    }
    .slot-btn.selected {
        background: var(--primary);
        border-color: var(--primary);
        color: #fff;
    }
    .slot-btn.disabled {
        opacity: 0.3;
        cursor: not-allowed;
    }
    .alert {
        padding: 12px 16px;
        border-radius: 12px;
        font-size: 13px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .alert-success { background: rgba(16,185,129,0.15); color: var(--success); border: 1px solid rgba(16,185,129,0.2); }
    .alert-danger { background: rgba(239,68,68,0.15); color: var(--danger); border: 1px solid rgba(239,68,68,0.2); }
    </style>
    </head>
    <body>
    
    <div class="card" id="main-card">
        <div class="logo-container">
            <?php if ($logoPath): ?>
                <img class="logo" src="<?= htmlspecialchars($logoPath) ?>" alt="Logo">
            <?php else: ?>
                <div class="logo-fallback"><?= htmlspecialchars($tenantName) ?></div>
            <?php endif; ?>
        </div>
        
        <h1 class="title">Confirmação de Agendamento</h1>
        <p class="subtitle">Verifique os dados da sua visita abaixo</p>
        
        <div id="alert-box" style="display:none;"></div>
        
        <div class="detail-card">
            <div class="detail-row">
                <div class="detail-icon">👤</div>
                <div class="detail-info">
                    <div class="detail-label">Cliente</div>
                    <div class="detail-value"><?= htmlspecialchars($agenda['cliente_nome']) ?></div>
                </div>
            </div>
            
            <div class="detail-row">
                <div class="detail-icon">🚗</div>
                <div class="detail-info">
                    <div class="detail-label">Veículo</div>
                    <div class="detail-value"><?= htmlspecialchars($agenda['veiculo'] ?: 'Não informado') ?> (<?= htmlspecialchars($agenda['placa'] ?: 'Sem Placa') ?>)</div>
                </div>
            </div>
            
            <div class="detail-row">
                <div class="detail-icon">🔧</div>
                <div class="detail-info">
                    <div class="detail-label">Serviço</div>
                    <div class="detail-value"><?= htmlspecialchars($agenda['servico'] ?: 'Geral') ?></div>
                </div>
            </div>
            
            <div class="detail-row">
                <div class="detail-icon">📅</div>
                <div class="detail-info">
                    <div class="detail-label">Data e Horário</div>
                    <div class="detail-value" id="current-datetime-val"><?= $dateBr ?> às <?= $timeFormatted ?></div>
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-icon">📌</div>
                <div class="detail-info">
                    <div class="detail-label">Status</div>
                    <div style="margin-top:4px;">
                        <span class="status-badge status-<?= $agenda['status'] ?>" id="status-badge-val">
                            <?= $agenda['status'] === 'confirmado' ? 'Confirmado' : ($agenda['status'] === 'cancelado' ? 'Cancelado' : ($agenda['status'] === 'pendente' ? 'Pendente' : 'Agendado')) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        
        <div id="action-buttons">
            <?php if ($agenda['status'] === 'agendado' || $agenda['status'] === 'pendente'): ?>
                <button type="button" class="btn btn-success" onclick="confirmAppointment()">
                    <span>✓</span> Sim, Confirmar Presença
                </button>
                <button type="button" class="btn btn-outline" onclick="showRescheduleForm()">
                    <span>📅</span> Alterar Data / Horário
                </button>
            <?php elseif ($agenda['status'] === 'confirmado'): ?>
                <div class="alert alert-success" style="margin-bottom:16px;">
                    <span>✓</span> Seu agendamento já está confirmado. Aguardamos você!
                </div>
                <button type="button" class="btn btn-outline" onclick="showRescheduleForm()">
                    <span>📅</span> Preciso Reagendar
                </button>
            <?php else: ?>
                <div class="alert alert-danger" style="margin-bottom:0;">
                    <span>⚠️</span> Este agendamento foi cancelado. Por favor, entre em contato para agendar uma nova data.
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Reschedule Form -->
        <div id="reschedule-form" style="display:none;margin-top:24px;border-top:1px solid rgba(255,255,255,0.06);padding-top:24px;">
            <h2 class="title" style="font-size:16px;text-align:left;margin-bottom:16px;">Escolha um novo horário</h2>
            
            <div class="form-group">
                <label class="form-label">Selecione a Data</label>
                <input type="date" class="input-control" id="reschedule-date" min="<?= date('Y-m-d') ?>" value="<?= $agenda['data_agenda'] ?>" onchange="loadAvailableSlots()">
            </div>
            
            <div class="form-group">
                <label class="form-label">Horários Disponíveis</label>
                <div id="slots-loading" style="font-size:12px;color:var(--text-muted);display:none;">Carregando horários...</div>
                <div id="slots-container" class="slots-grid">
                    <!-- Loaded dynamically -->
                </div>
            </div>
            
            <button type="button" class="btn btn-primary" id="btn-save-reschedule" disabled onclick="submitReschedule()">
                Salvar Novo Horário
            </button>
            <button type="button" class="btn btn-outline" onclick="hideRescheduleForm()">
                Voltar
            </button>
        </div>
    </div>
    
    <script>
    const agendaId = <?= $agenda['id'] ?>;
    const agendaHash = '<?= $hash ?>';
    let selectedSlot = null;
    
    function showAlert(type, message) {
        const box = document.getElementById('alert-box');
        box.className = 'alert alert-' + type;
        box.innerHTML = '<span>' + (type === 'success' ? '✓' : '⚠️') + '</span> ' + message;
        box.style.display = 'flex';
        box.scrollIntoView({ behavior: 'smooth' });
    }
    
    function confirmAppointment() {
        const btn = document.querySelector('.btn-success');
        if (btn) btn.disabled = true;
        
        fetch('/api/public/agenda/confirm', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + agendaId + '&h=' + agendaHash
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showAlert('success', 'Agendamento confirmado com sucesso!');
                document.getElementById('status-badge-val').className = 'status-badge status-confirmado';
                document.getElementById('status-badge-val').textContent = 'Confirmado';
                document.getElementById('action-buttons').innerHTML = `
                    <div class="alert alert-success" style="margin-bottom:16px;">
                        <span>✓</span> Seu agendamento foi confirmado!
                    </div>
                    <button type="button" class="btn btn-outline" onclick="showRescheduleForm()">
                        <span>📅</span> Preciso Reagendar
                    </button>
                `;
            } else {
                showAlert('danger', data.error || 'Erro ao confirmar agendamento.');
                if (btn) btn.disabled = false;
            }
        })
        .catch(err => {
            showAlert('danger', 'Erro na comunicação com o servidor.');
            if (btn) btn.disabled = false;
        });
    }
    
    function showRescheduleForm() {
        document.getElementById('action-buttons').style.display = 'none';
        document.getElementById('reschedule-form').style.display = 'block';
        loadAvailableSlots();
    }
    
    function hideRescheduleForm() {
        document.getElementById('reschedule-form').style.display = 'none';
        document.getElementById('action-buttons').style.display = 'block';
    }
    
    function loadAvailableSlots() {
        const dateVal = document.getElementById('reschedule-date').value;
        if (!dateVal) return;
        
        const container = document.getElementById('slots-container');
        const loader = document.getElementById('slots-loading');
        
        container.innerHTML = '';
        loader.style.display = 'block';
        document.getElementById('btn-save-reschedule').disabled = true;
        selectedSlot = null;
        
        fetch('/api/public/slots?date=' + dateVal)
        .then(r => r.json())
        .then(takenSlots => {
            loader.style.display = 'none';
            const slots = [];
            const startHour = 8;
            const endHour = 18;
            for (let h = startHour; h < endHour; h++) {
                slots.push((h < 10 ? '0' + h : h) + ':00');
                slots.push((h < 10 ? '0' + h : h) + ':30');
            }
            
            if (slots.length === 0) {
                container.innerHTML = '<div style="grid-column: span 4; text-align:center; color:var(--text-muted); font-size:12px; padding:10px;">Nenhum horário disponível.</div>';
                return;
            }
            
            slots.forEach(time => {
                const isTaken = takenSlots.includes(time);
                const btn = document.createElement('div');
                btn.className = 'slot-btn' + (isTaken ? ' disabled' : '');
                btn.textContent = time;
                if (!isTaken) {
                    btn.onclick = () => {
                        document.querySelectorAll('.slot-btn').forEach(b => b.classList.remove('selected'));
                        btn.classList.add('selected');
                        selectedSlot = time;
                        document.getElementById('btn-save-reschedule').disabled = false;
                    };
                }
                container.appendChild(btn);
            });
        })
        .catch(err => {
            loader.style.display = 'none';
            container.innerHTML = '<div style="grid-column: span 4; text-align:center; color:var(--danger); font-size:12px; padding:10px;">Erro ao carregar.</div>';
        });
    }
    
    function submitReschedule() {
        if (!selectedSlot) return;
        const dateVal = document.getElementById('reschedule-date').value;
        const btnSave = document.getElementById('btn-save-reschedule');
        btnSave.disabled = true;
        
        fetch('/api/public/agenda/reschedule', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + agendaId + '&h=' + agendaHash + '&data_agenda=' + encodeURIComponent(dateVal) + '&hora_inicio=' + encodeURIComponent(selectedSlot)
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showAlert('success', 'Agendamento reagendado com sucesso!');
                
                const dateParts = dateVal.split('-');
                const formattedDate = dateParts[2] + '/' + dateParts[1] + '/' + dateParts[0];
                document.getElementById('current-datetime-val').textContent = formattedDate + ' às ' + selectedSlot;
                
                document.getElementById('status-badge-val').className = 'status-badge status-confirmado';
                document.getElementById('status-badge-val').textContent = 'Confirmado';
                
                hideRescheduleForm();
                document.getElementById('action-buttons').innerHTML = `
                    <div class="alert alert-success" style="margin-bottom:16px;">
                        <span>✓</span> Seu agendamento foi reagendado e confirmado!
                    </div>
                    <button type="button" class="btn btn-outline" onclick="showRescheduleForm()">
                        <span>📅</span> Preciso Reagendar
                    </button>
                `;
            } else {
                showAlert('danger', data.error || 'Erro ao reagendar.');
                btnSave.disabled = false;
            }
        })
        .catch(err => {
            showAlert('danger', 'Erro na comunicação.');
            btnSave.disabled = false;
        });
    }
    </script>
    </body>
    </html>
    <?php
}

function handlePublicAgendaConfirmApi() {
    header('Content-Type: application/json');
    $db = getDB();
    $id = intval($_POST['id'] ?? 0);
    $hash = $_POST['h'] ?? '';
    
    if (!$id || !$hash) {
        echo json_encode(['success' => false, 'error' => 'Dados inválidos']);
        return;
    }
    
    $stmt = $db->prepare("SELECT tenant_id FROM agendamentos WHERE id = ?");
    $stmt->execute([$id]);
    $tenantId = $stmt->fetchColumn();
    if (!$tenantId) {
        echo json_encode(['success' => false, 'error' => 'Agendamento não encontrado']);
        return;
    }
    
    $expectedHash = md5($id . 'agenda_salt_9981' . $tenantId);
    if ($hash !== $expectedHash) {
        echo json_encode(['success' => false, 'error' => 'Código de verificação inválido']);
        return;
    }
    
    try {
        $stmtUpdate = $db->prepare("UPDATE agendamentos SET status = 'confirmado' WHERE id = ?");
        $stmtUpdate->execute([$id]);
        echo json_encode(['success' => true]);
    } catch(Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function handlePublicAgendaRescheduleApi() {
    header('Content-Type: application/json');
    $db = getDB();
    $id = intval($_POST['id'] ?? 0);
    $hash = $_POST['h'] ?? '';
    $dataAgenda = trim($_POST['data_agenda'] ?? '');
    $horaInicio = trim($_POST['hora_inicio'] ?? '');
    
    if (!$id || !$hash || empty($dataAgenda) || empty($horaInicio)) {
        echo json_encode(['success' => false, 'error' => 'Dados inválidos']);
        return;
    }
    
    $stmt = $db->prepare("SELECT tenant_id FROM agendamentos WHERE id = ?");
    $stmt->execute([$id]);
    $tenantId = $stmt->fetchColumn();
    if (!$tenantId) {
        echo json_encode(['success' => false, 'error' => 'Agendamento não encontrado']);
        return;
    }
    
    $expectedHash = md5($id . 'agenda_salt_9981' . $tenantId);
    if ($hash !== $expectedHash) {
        echo json_encode(['success' => false, 'error' => 'Código de verificação inválido']);
        return;
    }
    
    try {
        $chk = $db->prepare("SELECT COUNT(*) FROM agendamentos WHERE tenant_id=? AND data_agenda=? AND hora_inicio=? AND id != ? AND status != 'cancelado'");
        $chk->execute([$tenantId, $dataAgenda, $horaInicio, $id]);
        if ($chk->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'error' => 'Este horário já foi preenchido. Escolha outro.']);
            return;
        }
        
        $stmtUpdate = $db->prepare("UPDATE agendamentos SET data_agenda = ?, hora_inicio = ?, status = 'confirmado' WHERE id = ?");
        $stmtUpdate->execute([$dataAgenda, $horaInicio, $id]);
        echo json_encode(['success' => true]);
    } catch(Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

function handlePublicRating() {
    global $tenant;
    $tenantId = $tenant['id'] ?? 0;
    $db = getDB();
    $token = $_GET['token'] ?? '';
    $submitted = false;
    $error = '';
    $avaliacao = null;
    
    if ($token) {
        try {
            $stmt = $db->prepare("SELECT * FROM avaliacoes WHERE token = ? AND tenant_id = ?");
            $stmt->execute([$token, $tenantId]);
            $avaliacao = $stmt->fetch();
        } catch(Exception $e) {}
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token && $avaliacao && !$avaliacao['respondido_em']) {
        $nota = max(1, min(5, intval($_POST['nota'] ?? 0)));
        $comentario = trim($_POST['comentario'] ?? '');
        if ($nota >= 1 && $nota <= 5) {
            try {
                $upd = $db->prepare("UPDATE avaliacoes SET nota = ?, comentario = ?, respondido_em = NOW() WHERE token = ? AND tenant_id = ?");
                $upd->execute([$nota, $comentario, $token, $tenantId]);
                $submitted = true;
                $avaliacao['respondido_em'] = date('Y-m-d H:i:s');
                $avaliacao['nota'] = $nota;
                $avaliacao['comentario'] = $comentario;
            } catch(Exception $e) { $error = 'Erro ao salvar avaliação.'; }
        }
    }
    
    // Get tenant name
    $tenantName = $tenant['name'] ?? 'Oficina';
    $logoPath = '';
    try { $lp = $db->query("SELECT logo_path FROM tenant_settings WHERE tenant_id={$tenantId} LIMIT 1"); $lr = $lp->fetch(); if ($lr && $lr['logo_path']) $logoPath = $lr['logo_path']; } catch(Exception $e) {}
    
    renderRatingPage($tenantName, $logoPath, $avaliacao, $submitted, $error, $token);
}

function renderRatingPage($tenantName, $logoPath, $avaliacao, $submitted, $error, $token) {
    ?>
    <!DOCTYPE html>
    <html lang="pt-br">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avalie nosso atendimento - <?= htmlspecialchars($tenantName) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
    body { background: #0f172a; color: #f8fafc; font-family: 'Inter', sans-serif; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; box-sizing: border-box; }
    .card { background: rgba(30,41,59,0.7); border: 1px solid rgba(255,255,255,0.1); border-radius: 20px; padding: 40px 30px; max-width: 400px; width: 100%; text-align: center; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5); }
    .logo { width: 80px; height: 80px; border-radius: 20px; object-fit: cover; margin-bottom: 20px; }
    .icon-placeholder { width: 80px; height: 80px; background: linear-gradient(135deg, #3b82f6, #1d4ed8); border-radius: 20px; display: inline-flex; align-items: center; justify-content: center; font-size: 36px; margin-bottom: 20px; }
    h1 { font-size: 24px; font-weight: 800; margin: 0 0 10px 0; }
    p { color: #94a3b8; font-size: 15px; margin: 0 0 30px 0; line-height: 1.5; }
    .stars { display: flex; flex-direction: row-reverse; justify-content: center; gap: 10px; margin-bottom: 30px; }
    .stars input { display: none; }
    .stars label { font-size: 40px; color: #334155; cursor: pointer; transition: color 0.2s, transform 0.2s; }
    .stars label:hover, .stars label:hover ~ label, .stars input:checked ~ label { color: #f59e0b; }
    .stars label:hover { transform: scale(1.1); }
    textarea { width: 100%; box-sizing: border-box; background: rgba(15,23,42,0.5); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 15px; color: #fff; font-family: inherit; font-size: 14px; resize: vertical; min-height: 100px; margin-bottom: 20px; }
    textarea:focus { outline: none; border-color: #3b82f6; }
    button { width: 100%; background: #3b82f6; color: #fff; border: none; border-radius: 12px; padding: 16px; font-size: 16px; font-weight: 600; cursor: pointer; transition: background 0.2s; }
    button:hover { background: #2563eb; }
    .success-icon { font-size: 64px; margin-bottom: 20px; animation: bounce 1s ease; }
    @keyframes bounce { 0%, 20%, 50%, 80%, 100% {transform: translateY(0);} 40% {transform: translateY(-20px);} 60% {transform: translateY(-10px);} }
    </style>
    </head>
    <body>
    <div class="card">
        <?php if ($logoPath): ?>
            <img src="<?= htmlspecialchars($logoPath) ?>?v=<?= time() ?>" alt="Logo" class="logo">
        <?php else: ?>
            <div class="icon-placeholder">🔧</div>
        <?php endif; ?>
        
        <?php if (!$avaliacao): ?>
            <h1>Avaliação não encontrada</h1>
            <p>O link acessado é inválido ou já expirou.</p>
        <?php elseif ($submitted || $avaliacao['respondido_em']): ?>
            <div class="success-icon">🎉</div>
            <h1>Muito obrigado!</h1>
            <p>Sua avaliação foi registrada com sucesso. Agradecemos a preferência!</p>
            <?php if ($avaliacao['respondido_em']): ?>
                <div style="background: rgba(255,255,255,0.05); padding: 20px; border-radius: 12px; margin-top: 20px;">
                    <div style="font-size: 24px; color: #f59e0b; margin-bottom: 10px;">
                        <?php for($i=1; $i<=5; $i++) echo $i <= $avaliacao['nota'] ? '★' : '☆'; ?>
                    </div>
                    <?php if ($avaliacao['comentario']): ?>
                        <div style="color: #cbd5e1; font-style: italic; font-size: 14px;">"<?= htmlspecialchars($avaliacao['comentario']) ?>"</div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <h1>Como foi sua experiência?</h1>
            <p>Sua opinião é muito importante para <?= htmlspecialchars($tenantName) ?>. Por favor, avalie o serviço realizado no veículo <strong><?= htmlspecialchars($avaliacao['veiculo']) ?></strong>.</p>
            
            <?php if ($error): ?>
                <div style="color: #ef4444; margin-bottom: 20px; font-size: 14px;"><?= $error ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="stars">
                    <input type="radio" id="star5" name="nota" value="5" required />
                    <label for="star5" title="5 estrelas">★</label>
                    <input type="radio" id="star4" name="nota" value="4" />
                    <label for="star4" title="4 estrelas">★</label>
                    <input type="radio" id="star3" name="nota" value="3" />
                    <label for="star3" title="3 estrelas">★</label>
                    <input type="radio" id="star2" name="nota" value="2" />
                    <label for="star2" title="2 estrelas">★</label>
                    <input type="radio" id="star1" name="nota" value="1" />
                    <label for="star1" title="1 estrela">★</label>
                </div>
                <textarea name="comentario" placeholder="Deixe um comentário (opcional)"></textarea>
                <button type="submit">Enviar Avaliação</button>
            </form>
        <?php endif; ?>
    </div>
    </body>
    </html>
    <?php
}

function handlePublicBooking() {
    global $tenant;
    if (!$tenant) {
        echo '<div style="text-align:center;padding:100px;font-family:sans-serif;color:#64748b;background:#0f172a;min-height:100vh;">Oficina não encontrada.</div>';
        exit;
    }
    $db = getDB();
    $tenantId = $tenant['id'];
    
    // Fetch motifs
    $motivos = [];
    try {
        ensureMotivosTable();
        seedDefaultMotivos($tenantId);
        $stMot = $db->prepare("SELECT * FROM motivos_contato WHERE tenant_id=? AND ativo=true ORDER BY motivo");
        $stMot->execute([$tenantId]);
        $motivos = $stMot->fetchAll();
    } catch(Exception $e) {}

    // Get logo and name
    $tenantName = $tenant['name'] ?? 'Oficina';
    $logoPath = '';
    try { 
        $lp = $db->query("SELECT logo_path FROM tenant_settings WHERE tenant_id={$tenantId} LIMIT 1"); 
        $lr = $lp->fetch(); 
        if ($lr && $lr['logo_path']) $logoPath = $lr['logo_path']; 
    } catch(Exception $e) {}

    renderPublicBookingPage($tenantName, $logoPath, $motivos, $tenant);
}

function renderPublicBookingPage($tenantName, $logoPath, $motivos, $tenant) {
    ?>
    <!DOCTYPE html>
    <html lang="pt-br">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendamento Online - <?= htmlspecialchars($tenantName) ?></title>
    <style>
    :root {
        --bg: #0f172a;
        --bg-card: #1e293b;
        --border: rgba(255, 255, 255, 0.08);
        --text: #f8fafc;
        --text-muted: #94a3b8;
        --primary: #3b82f6;
        --success: #10b981;
    }
    body {
        margin: 0;
        padding: 0;
        background-color: var(--bg);
        color: var(--text);
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        box-sizing: border-box;
    }
    body::before {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(ellipse at 50% 30%, rgba(59,130,246,0.06) 0%, transparent 60%);
        pointer-events: none;
        z-index: 0;
    }
    .booking-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: 24px;
        padding: 40px;
        width: 100%;
        max-width: 480px;
        position: relative;
        z-index: 1;
        box-shadow: 0 10px 40px rgba(0,0,0,0.5);
    }
    .booking-logo {
        text-align: center;
        margin-bottom: 24px;
    }
    .booking-logo img {
        height: 60px;
        object-fit: contain;
    }
    .booking-logo .icon {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, var(--primary), #1d4ed8);
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        margin-bottom: 12px;
        box-shadow: 0 0 20px rgba(59,130,246,0.3);
    }
    h1 {
        font-size: 22px;
        font-weight: 800;
        margin: 0;
        color: #fff;
        text-align: center;
    }
    p {
        font-size: 13px;
        color: var(--text-muted);
        text-align: center;
        margin: 8px 0 24px 0;
    }
    .form-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-bottom: 16px;
    }
    .form-group label {
        font-size: 11px;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    .form-group input, .form-group select, .form-group textarea {
        background: rgba(255,255,255,0.04);
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 12px;
        color: #fff;
        font-family: inherit;
        font-size: 14px;
        padding: 12px 14px;
        outline: none;
        box-sizing: border-box;
        width: 100%;
        transition: all 0.2s;
    }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
        border-color: var(--primary);
        background: rgba(59,130,246,0.05);
    }
    .form-group select option {
        background-color: var(--bg-card);
        color: #fff;
    }
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }
    button[type="submit"] {
        width: 100%;
        padding: 14px;
        background: linear-gradient(135deg, var(--primary), #2563eb);
        border: none;
        border-radius: 12px;
        color: #fff;
        font-family: inherit;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s;
        margin-top: 10px;
    }
    button[type="submit"]:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(59,130,246,0.35);
    }
    .success-screen {
        text-align: center;
        padding: 20px 0;
    }
    .success-icon {
        font-size: 48px;
        margin-bottom: 16px;
    }
    </style>
    </head>
    <body>
    <div class="booking-card">
        <div class="booking-logo">
            <?php if ($logoPath): ?>
                <img src="<?= htmlspecialchars($logoPath) ?>" alt="<?= htmlspecialchars($tenantName) ?>">
            <?php else: ?>
                <div class="icon">🚗</div>
            <?php endif; ?>
        </div>

        <div id="bookingContent">
            <h1>Agendamento Online</h1>
            <p>Escolha a data e o horário para agendar seu atendimento na <?= htmlspecialchars($tenantName) ?>.</p>

            <form id="bookingForm" onsubmit="submitBooking(event)">
                <div class="form-group">
                    <label>Seu Nome *</label>
                    <input type="text" name="cliente_nome" placeholder="Seu nome completo" required>
                </div>
                <div class="form-group">
                    <label>WhatsApp / Telefone</label>
                    <input type="text" name="telefone" placeholder="(99) 99999-9999">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Veículo</label>
                        <input type="text" name="veiculo" placeholder="Ex: Siena Fire">
                    </div>
                    <div class="form-group">
                        <label>Placa</label>
                        <input type="text" name="placa" placeholder="ABC1D23">
                    </div>
                </div>
                <div class="form-group">
                    <label>Motivo do Agendamento *</label>
                    <select id="motivoSelect" onchange="if(this.value === 'outro') { document.getElementById('motivoManualArea').style.display='block'; document.getElementById('motivoManualInput').value=''; document.getElementById('motivoManualInput').focus(); } else { document.getElementById('motivoManualArea').style.display='none'; document.getElementById('motivoManualInput').value=this.value; }" style="margin-bottom: 8px;">
                        <?php foreach ($motivos as $m): ?>
                        <option value="<?= htmlspecialchars($m['motivo']) ?>"><?= htmlspecialchars($m['motivo']) ?></option>
                        <?php endforeach; ?>
                        <option value="outro" selected>Outro (Digitar Manualmente)...</option>
                    </select>
                </div>
                <div class="form-group" id="motivoManualArea">
                    <input type="text" name="servico" id="motivoManualInput" placeholder="Digite o motivo do agendamento..." required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Data Desejada *</label>
                        <input type="date" name="data_agenda" id="agData" required min="<?= date('Y-m-d') ?>" onchange="updateTimeSlots(this.value)">
                    </div>
                    <div class="form-group">
                        <label>Horário desejado *</label>
                        <select name="hora_inicio" id="agHoraIni" required>
                            <option value="">Selecione a data primeiro</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Observações (Opcional)</label>
                    <textarea name="obs" rows="2" placeholder="Descreva brevemente o problema do seu veículo..."></textarea>
                </div>
                <div id="bookingMsg" style="font-size: 13px; text-align: center; margin-bottom: 12px; min-height: 20px;"></div>
                <button type="submit" id="btnSubmit">Agendar Horário</button>
            </form>
        </div>
    </div>

    <script>
    async function updateTimeSlots(date) {
        const timeSelect = document.getElementById('agHoraIni');
        timeSelect.disabled = true;
        timeSelect.innerHTML = '<option>Carregando...</option>';
        try {
            const r = await fetch('/api/public/slots?date=' + date);
            const busySlots = await r.json();
            
            const hours = ['08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00'];
            timeSelect.innerHTML = '';
            
            let availableCount = 0;
            hours.forEach(h => {
                const opt = document.createElement('option');
                opt.value = h;
                opt.textContent = h;
                if (busySlots.includes(h) || busySlots.includes(h + ':00')) {
                    opt.disabled = true;
                    opt.textContent += ' (Ocupado)';
                } else {
                    availableCount++;
                }
                timeSelect.appendChild(opt);
            });
            if (availableCount === 0) {
                const opt = document.createElement('option');
                opt.value = '';
                opt.textContent = 'Sem horários livres';
                timeSelect.appendChild(opt);
            }
            timeSelect.disabled = false;
        } catch(e) {
            timeSelect.innerHTML = '<option value="">Erro ao carregar</option>';
        }
    }

    async function submitBooking(event) {
        event.preventDefault();
        const btn = document.getElementById('btnSubmit');
        const msg = document.getElementById('bookingMsg');
        btn.disabled = true;
        msg.textContent = 'Agendando...'; msg.style.color = '#94a3b8';
        
        const form = document.getElementById('bookingForm');
        const fd = new FormData(form);
        
        try {
            const r = await fetch('/api/public/book', {method: 'POST', body: fd});
            const j = await r.json();
            if (j.success) {
                document.getElementById('bookingContent').innerHTML = `
                    <div class="success-screen">
                        <div class="success-icon">✅</div>
                        <h1 style="color:var(--success);">Agendamento Realizado!</h1>
                        <p style="margin-top:12px;">Seu agendamento foi recebido com sucesso. Aguardamos você no dia e horário escolhidos!</p>
                        <button onclick="window.location.reload()" style="background:var(--primary);border:none;border-radius:12px;padding:12px 24px;color:#fff;font-weight:700;cursor:pointer;margin-top:20px;">Fazer outro agendamento</button>
                    </div>
                `;
            } else {
                msg.textContent = j.error || 'Erro ao realizar agendamento';
                msg.style.color = '#ef4444';
                btn.disabled = false;
            }
        } catch(e) {
            msg.textContent = 'Erro de conexão de rede';
            msg.style.color = '#ef4444';
            btn.disabled = false;
        }
    }
    </script>
    </body>
    </html>
    <?php
}

// ============================================================
// 5. DATA HELPERS FOR DASHBOARD
// ============================================================

function getDashboardData($tenantId, $period = 'month') {
    $db = getDB();

    // Period filter
    switch ($period) {
        case 'today':
            $dateFilter = "AND DATE(data_ven) = CURRENT_DATE";
            break;
        case 'prev_month':
            $dateFilter = "AND DATE_TRUNC('month', data_ven) = DATE_TRUNC('month', CURRENT_DATE - INTERVAL '1 month')";
            break;
        case 'year':
            $dateFilter = "AND DATE_TRUNC('year', data_ven) = DATE_TRUNC('year', CURRENT_DATE)";
            break;
        case 'custom':
            $from = $_GET['from'] ?? date('Y-m-01');
            $to   = $_GET['to']   ?? date('Y-m-d');
            $dateFilter = "AND data_ven BETWEEN " . getDB()->quote($from) . " AND " . getDB()->quote($to);
            break;
        default: // month
            $dateFilter = "AND DATE_TRUNC('month', data_ven) = DATE_TRUNC('month', CURRENT_DATE)";
    }

    // KPIs
    $kpiQ = $db->prepare("
        SELECT
            COALESCE(SUM(total_produtos), 0) as tot_prod,
            COALESCE(SUM(total_servicos), 0) as tot_serv,
            COALESCE(SUM(total_geral), 0) as tot_geral,
            COUNT(*) as total_os,
            COALESCE(AVG(NULLIF(total_geral,0)), 0) as ticket_medio
        FROM vendas
        WHERE tenant_id = ? $dateFilter
    ");
    $kpiQ->execute([$tenantId]);
    $kpis = $kpiQ->fetch();

    // OS em Aberto (A=aberto, excluindo F=faturado, C=cancelado, U=em uso)
    $openQ = $db->prepare("SELECT COUNT(*) as cnt FROM vendas WHERE tenant_id = ? AND status_os NOT IN ('F', 'C', 'U') $dateFilter");
    $openQ->execute([$tenantId]);
    $kpis['os_abertas'] = $openQ->fetchColumn();
    // OS Operacionais (Dia, Semana, Previsões)
    $kanbanQ = $db->prepare("SELECT COUNT(*) FROM kanban_cards WHERE tenant_id = ? AND stage = 'execucao'");
    $kanbanQ->execute([$tenantId]);
    $kpis['kanban_exec'] = $kanbanQ->fetchColumn();

    $operQ = $db->prepare("SELECT COUNT(*) FROM vendas WHERE tenant_id = ? AND DATE(data_ven) = CURRENT_DATE");
    $operQ->execute([$tenantId]);
    $kpis['os_dia'] = $operQ->fetchColumn();

    $operQ = $db->prepare("SELECT COUNT(*) FROM vendas WHERE tenant_id = ? AND DATE(data_ven) >= CURRENT_DATE - INTERVAL '7 days'");
    $operQ->execute([$tenantId]);
    $kpis['os_semana'] = $operQ->fetchColumn();

    $operQ = $db->prepare("SELECT COUNT(*) FROM vendas WHERE tenant_id = ? AND DATE(data_entrega) = CURRENT_DATE AND status_os NOT IN ('C','F')");
    $operQ->execute([$tenantId]);
    $kpis['prev_hoje'] = $operQ->fetchColumn();

    $operQ = $db->prepare("SELECT COUNT(*) FROM vendas WHERE tenant_id = ? AND DATE(data_entrega) BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '7 days' AND status_os NOT IN ('C','F')");
    $operQ->execute([$tenantId]);
    $kpis['prev_semana'] = $operQ->fetchColumn();

    // Monthly chart (last 12 months)
    $chartQ = $db->query("
        SELECT
            TO_CHAR(DATE_TRUNC('month', data_ven), 'MM/YYYY') as mes,
            COALESCE(SUM(total_produtos), 0) as tot_prod,
            COALESCE(SUM(total_servicos), 0) as tot_serv,
            COALESCE(SUM(total_geral), 0) as tot_geral
        FROM vendas
        WHERE tenant_id = $tenantId
          AND data_ven >= CURRENT_DATE - INTERVAL '12 months'
        GROUP BY DATE_TRUNC('month', data_ven)
        ORDER BY DATE_TRUNC('month', data_ven) ASC
    ");
    $chartData = $chartQ->fetchAll();

    // OS by Status (donut) — usando status_os (A/F/U/C/D)
    $statusQ = $db->prepare("
        SELECT
            CASE status_os
                WHEN 'A' THEN 'Em Aberto'
                WHEN 'F' THEN 'Faturado'
                WHEN 'C' THEN 'Cancelado'
                WHEN 'U' THEN 'Em Uso'
                WHEN 'D' THEN 'Diferido'
                ELSE COALESCE(NULLIF(status_os,''), 'Desconhecido')
            END as status_label,
            COUNT(*) as cnt
        FROM vendas
        WHERE tenant_id = ?
        GROUP BY status_os
        ORDER BY cnt DESC
        LIMIT 8
    ");
    $statusQ->execute([$tenantId]);
    $statusData = $statusQ->fetchAll();

    // Rankings
    $rankTecs = $db->prepare("
        SELECT tecnico_nome, COUNT(*) as qtd_servicos, COALESCE(SUM(total),0) as total_valor
        FROM servicos_venda
        WHERE tenant_id = ? AND tecnico_nome IS NOT NULL AND tecnico_nome != ''
        GROUP BY tecnico_nome ORDER BY total_valor DESC LIMIT 8
    ");
    $rankTecs->execute([$tenantId]);

    $rankClientes = $db->prepare("
        SELECT cliente_nome, COUNT(*) as total_os, COALESCE(SUM(total_geral),0) as total_fat
        FROM vendas WHERE tenant_id = ? AND cliente_nome IS NOT NULL AND cliente_nome != ''
        GROUP BY cliente_nome ORDER BY total_fat DESC LIMIT 8
    ");
    $rankClientes->execute([$tenantId]);

    $rankVeiculos = $db->prepare("
        SELECT CONCAT(COALESCE(veiculo,'?'), ' ', COALESCE(modelo,'')) as carro, COUNT(*) as visitas
        FROM vendas WHERE tenant_id = ?
        GROUP BY veiculo, modelo ORDER BY visitas DESC LIMIT 8
    ");
    $rankVeiculos->execute([$tenantId]);

    $rankPecas = $db->prepare("
        SELECT descricao, COALESCE(SUM(quant),0) as total_qtd, COALESCE(SUM(quant * valor),0) as total_val
        FROM itens_venda WHERE tenant_id = ? AND descricao IS NOT NULL AND descricao != ''
          AND (cancelado = 0 OR cancelado IS NULL)
        GROUP BY descricao ORDER BY total_qtd DESC LIMIT 8
    ");
    $rankPecas->execute([$tenantId]);

    $rankVendedores = $db->prepare("
        SELECT cod_vend, COUNT(*) as total_os, COALESCE(SUM(total_geral),0) as total_fat
        FROM vendas WHERE tenant_id = ? AND cod_vend IS NOT NULL
        GROUP BY cod_vend ORDER BY total_fat DESC LIMIT 8
    ");
    $rankVendedores->execute([$tenantId]);

    // Recent OS
    $recentOS = $db->prepare("
        SELECT cod_ven, cliente_nome, veiculo, modelo, placa, total_geral, status_os, status_desc, data_ven
        FROM vendas WHERE tenant_id = ?
        ORDER BY data_hora_ven DESC LIMIT 20
    ");
    $recentOS->execute([$tenantId]);

    // Boxes
    ensureBoxesTable();
    
    // Self-healing: make sure all boxes up to num_boxes exist
    $stSett = $db->prepare("SELECT num_boxes FROM tenant_settings WHERE tenant_id = ?");
    $stSett->execute([$tenantId]);
    $numBoxesSetting = (int)($stSett->fetchColumn() ?: 10);
    
    $boxesQ = $db->prepare("SELECT * FROM boxes WHERE tenant_id = ? ORDER BY LENGTH(name) ASC, name ASC");
    $boxesQ->execute([$tenantId]);
    $boxes = $boxesQ->fetchAll();
    
    $existingNames = array_map(function($b) { return $b['name']; }, $boxes);
    
    $ins = $db->prepare("INSERT INTO boxes (tenant_id, name, status) VALUES (?, ?, 'free')");
    $addedAny = false;
    for ($i = 1; $i <= $numBoxesSetting; $i++) {
        $bName = "Box $i";
        if (!in_array($bName, $existingNames)) {
            $ins->execute([$tenantId, $bName]);
            $addedAny = true;
        }
    }
    
    if ($addedAny) {
        $boxesQ->execute([$tenantId]);
        $boxes = $boxesQ->fetchAll();
    }

    return [
        'kpis'          => $kpis,
        'chartData'     => $chartData,
        'statusData'    => $statusData,
        'rankTecs'      => $rankTecs->fetchAll(),
        'rankClientes'  => $rankClientes->fetchAll(),
        'rankVeiculos'  => $rankVeiculos->fetchAll(),
        'rankPecas'     => $rankPecas->fetchAll(),
        'rankVendedores'=> $rankVendedores->fetchAll(),
        'recentOS'      => $recentOS->fetchAll(),
        'boxes'         => $boxes,
    ];
}

// ============================================================
// 6. RENDER: Login Page
// ============================================================
function renderLoginPage($error = null) {
    global $subdomain, $tenant, $isMaster;
    $tenantName = ($subdomain === 'oficina' || $subdomain === 'master') ? 'TMA Tecnologia' : strtoupper($subdomain);
    
    $logoPath = '';
    if (!$isMaster && $tenant) {
        try {
            $db = getDB();
            $lp = $db->prepare("SELECT logo_path FROM tenant_settings WHERE tenant_id = ? LIMIT 1");
            $lp->execute([$tenant['id']]);
            $lr = $lp->fetch();
            if ($lr && $lr['logo_path']) {
                $logoPath = $lr['logo_path'];
            }
        } catch (Exception $e) {}
    }
    ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login · <?= htmlspecialchars($tenantName) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',sans-serif;background:#0a0e1a;min-height:100vh;display:flex;overflow:hidden;}

/* ── Left Panel: News ── */
.login-left{flex:1;position:relative;display:flex;flex-direction:column;justify-content:center;padding:60px;overflow:hidden;background:linear-gradient(135deg,#0f172a 0%,#1e293b 100%);}
.login-left::before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse at 30% 40%,rgba(59,130,246,0.12) 0%,transparent 60%),radial-gradient(ellipse at 70% 80%,rgba(16,185,129,0.08) 0%,transparent 50%);pointer-events:none;}
.login-left::after{content:'';position:absolute;right:0;top:0;bottom:0;width:1px;background:linear-gradient(to bottom,transparent,rgba(255,255,255,.08),transparent);}

.news-header{position:relative;z-index:2;margin-bottom:40px;}
.news-brand{display:flex;align-items:center;gap:14px;margin-bottom:32px;}
.news-brand-icon{width:48px;height:48px;background:linear-gradient(135deg,#3b82f6,#6366f1);border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px;box-shadow:0 4px 20px rgba(59,130,246,0.3);}
.news-brand-text{font-size:18px;font-weight:800;color:#f8fafc;letter-spacing:-.5px;}
.news-title{font-size:36px;font-weight:900;color:#f8fafc;line-height:1.1;letter-spacing:-1px;margin-bottom:12px;}
.news-title span{background:linear-gradient(135deg,#60a5fa,#34d399);-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
.news-subtitle{font-size:15px;color:#64748b;line-height:1.6;max-width:440px;}

/* News Cards Carousel */
.news-cards{position:relative;z-index:2;margin-top:8px;}
.news-card{display:none;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);border-radius:16px;padding:24px;backdrop-filter:blur(10px);animation:fadeInCard .4s ease;}
.news-card.active{display:block;}
@keyframes fadeInCard{from{opacity:0;transform:translateY(12px);}to{opacity:1;transform:translateY(0);}}
.news-card-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:14px;}
.news-card h3{font-size:16px;font-weight:700;color:#f8fafc;margin-bottom:6px;}
.news-card p{font-size:13px;color:#94a3b8;line-height:1.5;}
.news-card-tag{display:inline-block;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;padding:3px 10px;border-radius:6px;margin-top:12px;}

.news-dots{display:flex;gap:8px;margin-top:20px;position:relative;z-index:2;}
.news-dot{width:8px;height:8px;border-radius:50%;background:rgba(255,255,255,.15);cursor:pointer;transition:all .2s;border:none;}
.news-dot.active{background:#3b82f6;width:24px;border-radius:4px;}

/* Floating shapes */
.login-shapes{position:absolute;inset:0;overflow:hidden;pointer-events:none;z-index:0;}
.login-shapes .shape{position:absolute;border-radius:50%;opacity:.06;animation:float 20s ease-in-out infinite;}
.login-shapes .s1{width:300px;height:300px;background:#3b82f6;top:-100px;left:-100px;animation-delay:0s;}
.login-shapes .s2{width:200px;height:200px;background:#10b981;bottom:-50px;right:-50px;animation-delay:-7s;}
.login-shapes .s3{width:150px;height:150px;background:#8b5cf6;top:50%;left:60%;animation-delay:-14s;}
@keyframes float{0%,100%{transform:translate(0,0) scale(1);}25%{transform:translate(30px,-30px) scale(1.1);}50%{transform:translate(-20px,20px) scale(.95);}75%{transform:translate(15px,10px) scale(1.05);}}

/* ── Right Panel: Login ── */
.login-right{width:480px;min-height:100vh;display:flex;flex-direction:column;justify-content:center;padding:60px;background:rgba(15,23,42,.98);position:relative;}
.login-right::before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse at 50% 30%,rgba(59,130,246,0.05) 0%,transparent 60%);pointer-events:none;}

.login-form-wrap{position:relative;z-index:1;max-width:360px;margin:0 auto;width:100%;}
.login-logo{text-align:center;margin-bottom:36px;}
.login-logo .icon{width:64px;height:64px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);border-radius:18px;display:inline-flex;align-items:center;justify-content:center;font-size:28px;margin-bottom:14px;box-shadow:0 0 30px rgba(59,130,246,0.3);animation:pulse-glow 3s ease-in-out infinite;}
.login-logo-img{width:64px;height:64px;border-radius:18px;object-fit:cover;margin-bottom:14px;box-shadow:0 0 30px rgba(59,130,246,0.3);animation:pulse-glow 3s ease-in-out infinite;}
@keyframes pulse-glow{0%,100%{box-shadow:0 0 20px rgba(59,130,246,0.3);}50%{box-shadow:0 0 40px rgba(59,130,246,0.5);}}
.login-logo h1{font-size:24px;font-weight:800;color:#f8fafc;letter-spacing:-.5px;}
.login-logo p{font-size:13px;color:#475569;margin-top:4px;}

.login-welcome{text-align:center;margin-bottom:32px;}
.login-welcome h2{font-size:20px;font-weight:700;color:#e2e8f0;margin-bottom:4px;}
.login-welcome p{font-size:13px;color:#64748b;}

.form-group{margin-bottom:18px;}
.form-group label{display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;letter-spacing:.5px;text-transform:uppercase;}
.form-group .input-wrap{position:relative;}
.form-group .input-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);font-size:16px;opacity:.4;}
.form-group input{width:100%;padding:13px 14px 13px 42px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:12px;color:#f8fafc;font-family:inherit;font-size:14px;outline:none;transition:all .2s;}
.form-group input:focus{border-color:#3b82f6;background:rgba(59,130,246,.06);box-shadow:0 0 0 3px rgba(59,130,246,.12);}
.form-group input::placeholder{color:#475569;}

.btn-login{width:100%;padding:14px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:none;border-radius:12px;color:#fff;font-family:inherit;font-size:15px;font-weight:700;cursor:pointer;transition:all .2s;letter-spacing:.3px;margin-top:8px;position:relative;overflow:hidden;}
.btn-login::after{content:'';position:absolute;inset:0;background:linear-gradient(135deg,rgba(255,255,255,.1),transparent);opacity:0;transition:opacity .2s;}
.btn-login:hover{transform:translateY(-1px);box-shadow:0 8px 25px rgba(59,130,246,0.4);}
.btn-login:hover::after{opacity:1;}
.btn-login:active{transform:translateY(0);}

.alert-error{background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);color:#fca5a5;padding:12px 16px;border-radius:10px;font-size:13px;margin-bottom:20px;text-align:center;}
.login-footer{text-align:center;margin-top:32px;font-size:11px;color:#1e293b;}
.login-footer a{color:#3b82f6;text-decoration:none;}

.login-extras{display:flex;justify-content:space-between;align-items:center;margin-top:14px;}
.login-extras a{font-size:12px;color:#64748b;text-decoration:none;transition:color .2s;}
.login-extras a:hover{color:#3b82f6;}

/* Responsive */
@media(max-width:960px){
    .login-left{display:none;}
    .login-right{width:100%;min-height:100vh;}
}
</style>
</head>
<body>

<!-- Left Panel: News / Features -->
<div class="login-left">
    <div class="login-shapes">
        <div class="shape s1"></div>
        <div class="shape s2"></div>
        <div class="shape s3"></div>
    </div>

    <div class="news-header">
        <div class="news-brand">
            <div class="news-brand-icon">🔧</div>
            <div class="news-brand-text">Oficina SaaS</div>
        </div>
        <div class="news-title">Gerencie sua oficina com <span>inteligência</span></div>
        <div class="news-subtitle">Todas as ferramentas que você precisa para organizar, monitorar e crescer seu negócio.</div>
    </div>

    <div class="news-cards">
        <div class="news-card active">
            <div class="news-card-icon" style="background:rgba(59,130,246,.12);">🔍</div>
            <h3>Inspeção Visual Completa</h3>
            <p>Checklist de 42 itens baseado na ABNT NBR 14624. Categorias: Internos, Externos, Motor, Suspensão e Freios. Tudo com status em tempo real.</p>
            <span class="news-card-tag" style="background:rgba(59,130,246,.12);color:#60a5fa;">NOVO</span>
        </div>
        <div class="news-card">
            <div class="news-card-icon" style="background:rgba(16,185,129,.12);">📱</div>
            <h3>Portal do Cliente</h3>
            <p>Seus clientes acompanham a OS em tempo real pela placa do veículo. Status, peças, serviços, fotos e inspeção — tudo transparente.</p>
            <span class="news-card-tag" style="background:rgba(16,185,129,.12);color:#34d399;">POPULAR</span>
        </div>
        <div class="news-card">
            <div class="news-card-icon" style="background:rgba(245,158,11,.12);">📊</div>
            <h3>Dashboard Analítico</h3>
            <p>Relatórios detalhados com faturamento, ticket médio, ranking de serviços e mapa de calor. Dados que impulsionam suas decisões.</p>
            <span class="news-card-tag" style="background:rgba(245,158,11,.12);color:#fbbf24;">ANALYTICS</span>
        </div>
        <div class="news-card">
            <div class="news-card-icon" style="background:rgba(139,92,246,.12);">📸</div>
            <h3>Fotos Categorizadas</h3>
            <p>Registre cada ângulo do veículo com categorias pré-definidas: Frontal, Traseira, Laterais, Motor, Porta-Malas, Teto e Interior.</p>
            <span class="news-card-tag" style="background:rgba(139,92,246,.12);color:#a78bfa;">FOTOS</span>
        </div>
        <div class="news-card">
            <div class="news-card-icon" style="background:rgba(236,72,153,.12);">🗓️</div>
            <h3>Kanban + Agendamentos</h3>
            <p>Gerencie o fluxo das OS com quadro Kanban visual e agende serviços com calendário integrado. Controle total da sua operação.</p>
            <span class="news-card-tag" style="background:rgba(236,72,153,.12);color:#f472b6;">GESTÃO</span>
        </div>
    </div>

    <div class="news-dots">
        <button class="news-dot active" onclick="goToSlide(0)"></button>
        <button class="news-dot" onclick="goToSlide(1)"></button>
        <button class="news-dot" onclick="goToSlide(2)"></button>
        <button class="news-dot" onclick="goToSlide(3)"></button>
        <button class="news-dot" onclick="goToSlide(4)"></button>
    </div>
</div>

<!-- Right Panel: Login Form -->
<div class="login-right">
    <div class="login-form-wrap">
        <div class="login-logo">
            <?php if ($logoPath): ?>
                <img src="<?= htmlspecialchars($logoPath) ?>?v=<?= time() ?>" alt="<?= htmlspecialchars($tenantName) ?>" class="login-logo-img">
            <?php else: ?>
                <div class="icon">🔧</div>
            <?php endif; ?>
            <h1><?= htmlspecialchars($tenantName) ?></h1>
            <p>Sistema de Gestão de Oficina Mecânica</p>
        </div>

        <div class="login-welcome">
            <h2>Bem-vindo de volta!</h2>
            <p>Acesse o painel da sua oficina</p>
        </div>

        <?php if ($error): ?>
        <div class="alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="/login">
            <div class="form-group">
                <label>E-mail</label>
                <div class="input-wrap">
                    <span class="input-icon">📧</span>
                    <input type="email" name="email" placeholder="seu@email.com" value="<?= htmlspecialchars($_COOKIE['remember_email'] ?? '') ?>" required autofocus />
                </div>
            </div>
            <div class="form-group">
                <label>Senha</label>
                <div class="input-wrap">
                    <span class="input-icon">🔒</span>
                    <input type="password" name="password" placeholder="••••••••" required />
                </div>
            </div>
            <div class="form-group" style="display:flex;align-items:center;margin-bottom:20px;">
                <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:#94a3b8;cursor:pointer;user-select:none;text-transform:none;font-weight:500;">
                    <input type="checkbox" name="remember" value="1" style="width:16px;height:16px;accent-color:#3b82f6;cursor:pointer;" <?= isset($_COOKIE['remember_email']) ? 'checked' : '' ?> />
                    Lembrar de mim
                </label>
            </div>
            <button type="submit" class="btn-login">Entrar no Painel →</button>
        </form>

        <div class="login-extras">
            <a href="#">Esqueci minha senha</a>
            <a href="/portal">Portal do Cliente</a>
        </div>

        <div class="login-footer">
            TMA Tecnologia · Oficina SaaS v2.0<br>
            <a href="https://tmatecnologia.com" target="_blank">tmatecnologia.com</a>
        </div>
    </div>
</div>

<script>
let currentSlide = 0;
const cards = document.querySelectorAll('.news-card');
const dots = document.querySelectorAll('.news-dot');

function goToSlide(n) {
    cards[currentSlide].classList.remove('active');
    dots[currentSlide].classList.remove('active');
    currentSlide = n;
    cards[currentSlide].classList.add('active');
    dots[currentSlide].classList.add('active');
}

setInterval(() => {
    goToSlide((currentSlide + 1) % cards.length);
}, 5000);
</script>
</body>
</html>
<?php
}

// ============================================================
// 7. RENDER: Manager Dashboard
// ============================================================
function renderManagerDashboard() {
    global $tenant, $subdomain;
    $db = getDB();
    $tenantId = $tenant['id'];

    // Handle box update
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_box') {
        ensureBoxesTable();
        $boxId   = intval($_POST['box_id'] ?? 0);
        $status  = preg_replace('/[^a-z_]/', '', $_POST['box_status'] ?? 'free');
        $osCode  = !empty($_POST['box_os']) ? intval($_POST['box_os']) : null;

        $db->prepare("UPDATE boxes SET status=?, current_os_id=?, last_active_at=CURRENT_TIMESTAMP WHERE id=? AND tenant_id=?")
           ->execute([$status, $osCode, $boxId, $tenantId]);

        if ($osCode) {
            try {
                $db->prepare("UPDATE vendas SET box_id=?, prisma_id=NULL WHERE tenant_id=? AND cod_ven=?")
                   ->execute([$boxId, $tenantId, $osCode]);
                $db->prepare("UPDATE prismas SET current_os_id=NULL, status='free' WHERE tenant_id=? AND current_os_id=?")
                   ->execute([$tenantId, $osCode]);
            } catch (Exception $e) {}
        }
        header("Location: /?page=boxes"); exit;
    }

    // Handle prisma update
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_prisma') {
        ensureBoxesTable();
        $prismaId = intval($_POST['prisma_id'] ?? 0);
        $status   = preg_replace('/[^a-z_]/', '', $_POST['box_status'] ?? 'free');
        $osCode   = !empty($_POST['box_os']) ? intval($_POST['box_os']) : null;

        $db->prepare("UPDATE prismas SET status=?, current_os_id=?, last_active_at=CURRENT_TIMESTAMP WHERE id=? AND tenant_id=?")
           ->execute([$status, $osCode, $prismaId, $tenantId]);

        if ($osCode) {
            try {
                $db->prepare("UPDATE vendas SET prisma_id=?, box_id=NULL WHERE tenant_id=? AND cod_ven=?")
                   ->execute([$prismaId, $tenantId, $osCode]);
                $db->prepare("UPDATE boxes SET current_os_id=NULL, status='free' WHERE tenant_id=? AND current_os_id=?")
                   ->execute([$tenantId, $osCode]);
            } catch (Exception $e) {}
        }
        header("Location: /?page=boxes"); exit;
    }

    // Handle Web OS creation
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_web_os') {
        $placa = strtoupper(trim($_POST['placa'] ?? ''));
        $veiculo = trim($_POST['veiculo'] ?? '');
        $modelo = trim($_POST['modelo'] ?? '');
        $clienteNome = mb_strtoupper(trim($_POST['cliente_nome'] ?? ''), 'UTF-8');
        $clienteTelefone = trim($_POST['cliente_telefone'] ?? '');
        $birthDate = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
        $defeito = trim($_POST['defeito'] ?? '');
        $motor = trim($_POST['motor'] ?? '');
        $chassi = trim($_POST['chassi'] ?? '');
        $boxId = !empty($_POST['box_id']) ? intval($_POST['box_id']) : null;
        $prismaId = !empty($_POST['prisma_id']) ? intval($_POST['prisma_id']) : null;
        if ($boxId) { $prismaId = null; }
        $codCli = !empty($_POST['cod_cli']) ? intval($_POST['cod_cli']) : null;
        
        if (empty($placa) || empty($veiculo) || empty($clienteNome)) {
            $_SESSION['error_message'] = "Placa, veículo e nome do cliente são obrigatórios.";
            header("Location: /?page=os"); exit;
        }

        // If client is new (no cod_cli), we insert a temporary client in PostgreSQL
        if (!$codCli) {
            // Find if a client with the same name already exists in PostgreSQL
            $stmtC = $db->prepare("SELECT cod_cli FROM clientes WHERE tenant_id = ? AND name = ? LIMIT 1");
            $stmtC->execute([$tenantId, $clienteNome]);
            $existingC = $stmtC->fetch();
            if ($existingC) {
                $codCli = $existingC['cod_cli'];
                $stmtUpdateC = $db->prepare("UPDATE clientes SET phone = ?, birth_date = ? WHERE tenant_id = ? AND cod_cli = ?");
                $stmtUpdateC->execute([$clienteTelefone, $birthDate, $tenantId, $codCli]);
            } else {
                // Generate a temporary cod_cli (e.g. max + 1)
                $stmtMaxC = $db->prepare("SELECT COALESCE(MAX(cod_cli), 0) + 1 FROM clientes WHERE tenant_id = ?");
                $stmtMaxC->execute([$tenantId]);
                $codCli = (int)$stmtMaxC->fetchColumn();
                
                // If it's too small and might conflict, start at 900000
                if ($codCli < 900000) {
                    $codCli = 900000 + $codCli;
                }

                $stmtInsertC = $db->prepare("
                    INSERT INTO clientes (tenant_id, cod_cli, name, phone, birth_date, status) 
                    VALUES (?, ?, ?, ?, ?, 'active')
                ");
                $stmtInsertC->execute([$tenantId, $codCli, $clienteNome, $clienteTelefone, $birthDate]);
            }
        } else {
            $stmtUpdateC = $db->prepare("UPDATE clientes SET phone = ?, birth_date = ? WHERE tenant_id = ? AND cod_cli = ?");
            $stmtUpdateC->execute([$clienteTelefone, $birthDate, $tenantId, $codCli]);
        }

        // Generate a temporary unique cod_ven for this OS (must be unique per tenant)
        $stmtMaxV = $db->prepare("SELECT COALESCE(MAX(cod_ven), 0) + 1 FROM vendas WHERE tenant_id = ?");
        $stmtMaxV->execute([$tenantId]);
        $tempCodVen = (int)$stmtMaxV->fetchColumn();
        if ($tempCodVen < 1900000000) {
            $tempCodVen = 1900000000 + $tempCodVen;
        }

        // Insert OS
        $dataEntrega = !empty($_POST['data_entrega']) ? $_POST['data_entrega'] : date('Y-m-d');
        $codVend = !empty($_POST['cod_vend']) ? intval($_POST['cod_vend']) : null;
        $stmtInsertV = $db->prepare("
            INSERT INTO vendas (tenant_id, cod_ven, tipo_pedido, data_ven, data_hora_ven, data_entrega, cod_cli, cliente_nome, cod_vend, veiculo, modelo, placa, defeito, status_os, status_desc, box_id, prisma_id, motor, chassi, dtmudanca, web_created, synced_to_local)
            VALUES (?, ?, 2, CURRENT_DATE, CURRENT_TIMESTAMP, ?, ?, ?, ?, ?, ?, ?, ?, 'A', 'Em Aberto', ?, ?, ?, ?, CURRENT_TIMESTAMP, TRUE, FALSE)
        ");
        $stmtInsertV->execute([$tenantId, $tempCodVen, $dataEntrega, $codCli, $clienteNome, $codVend, $veiculo, $modelo, $placa, $defeito, $boxId, $prismaId, $motor, $chassi]);

        // If box is selected, update box status and assign OS
        if ($boxId) {
            $db->prepare("UPDATE boxes SET status = 'busy', current_os_id = ?, last_active_at = CURRENT_TIMESTAMP WHERE id = ? AND tenant_id = ?")
               ->execute([$tempCodVen, $boxId, $tenantId]);
        } elseif ($prismaId) {
            $db->prepare("UPDATE prismas SET status = 'busy', current_os_id = ?, last_active_at = CURRENT_TIMESTAMP WHERE id = ? AND tenant_id = ?")
               ->execute([$tempCodVen, $prismaId, $tenantId]);
        }

        // Insert Inspection Items
        if (!empty($_POST['inspecao']) && is_array($_POST['inspecao'])) {
            try {
                ensureInspecaoTables();
                $stmtInsp = $db->prepare("
                    INSERT INTO os_inspecao (tenant_id, cod_ven, categoria, item, status, obs, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                    ON CONFLICT (tenant_id, cod_ven, categoria, item) DO UPDATE SET
                        status = EXCLUDED.status,
                        obs = EXCLUDED.obs,
                        updated_at = CURRENT_TIMESTAMP
                ");
                foreach ($_POST['inspecao'] as $key => $data) {
                    $parts = explode('||', $key);
                    if (count($parts) === 2) {
                        $categoria = $parts[0];
                        $item = $parts[1];
                        $status = $data['status'] ?? 'ok';
                        $obsText = $data['obs'] ?? '';
                        $stmtInsp->execute([$tenantId, $tempCodVen, $categoria, $item, $status, $obsText]);
                    }
                }
            } catch (Exception $e) {}
        }

        // Process Photos of Entry
        if (!empty($_FILES['fotos']) && is_array($_FILES['fotos']['tmp_name'])) {
            try {
                $db->exec("ALTER TABLE os_fotos ADD COLUMN IF NOT EXISTS tipo VARCHAR(20) DEFAULT 'entrada'");
            } catch (Exception $e) {}

            try {
                $stmtFoto = $db->prepare("
                    INSERT INTO os_fotos (tenant_id, cod_ven, filename, filepath, tamanho, uploaded_by, tipo)
                    VALUES (?, ?, ?, ?, ?, ?, 'entrada')
                ");

                foreach ($_FILES['fotos']['tmp_name'] as $key => $tmpName) {
                    if ($_FILES['fotos']['error'][$key] === UPLOAD_ERR_OK) {
                        $filenameOrig = $_FILES['fotos']['name'][$key];
                        $size = $_FILES['fotos']['size'][$key];
                        $type = $_FILES['fotos']['type'][$key];

                        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                        if (!in_array($type, $allowed)) continue;

                        $dir = "/var/www/html/public/uploads/{$tenantId}/$tempCodVen/";
                        if (!is_dir($dir)) {
                            mkdir($dir, 0755, true);
                        }

                        $ext = pathinfo($filenameOrig, PATHINFO_EXTENSION);
                        $newFilename = "entrada_" . preg_replace('/[^a-z0-9]/i', '', $key) . "_" . uniqid() . '.' . strtolower($ext);
                        $filepath = $dir . $newFilename;

                        if (move_uploaded_file($tmpName, $filepath)) {
                            $stmtFoto->execute([
                                $tenantId,
                                $tempCodVen,
                                $newFilename,
                                $filepath,
                                $size,
                                $_SESSION['user_name'] ?? 'system'
                            ]);
                        }
                    }
                }
            } catch (Exception $e) {}
        }

        $_SESSION['success_message'] = "Ordem de Serviço criada com sucesso e aguardando sincronização local.";
        header("Location: /?page=os"); exit;
    }

    $period = $_GET['period'] ?? 'month';
    $data   = getDashboardData($tenantId, $period);
    $page   = $_GET['page'] ?? 'dashboard';

    $tenantName = htmlspecialchars($tenant['name']);
    $userName   = htmlspecialchars($_SESSION['user_name'] ?? 'Gerente');
    $kpis = $data['kpis'];

    // Chart data JSON
    $chartLabels  = json_encode(array_column($data['chartData'], 'mes'));
    $chartProd    = json_encode(array_map(fn($r) => round((float)$r['tot_prod'], 2), $data['chartData']));
    $chartServ    = json_encode(array_map(fn($r) => round((float)$r['tot_serv'], 2), $data['chartData']));
    $chartTotal   = json_encode(array_map(fn($r) => round((float)$r['tot_geral'], 2), $data['chartData']));

    $donutLabels  = json_encode(array_column($data['statusData'], 'status_label'));
    $donutValues  = json_encode(array_column($data['statusData'], 'cnt'));

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $tenantName ?> · Dashboard Gerencial</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
:root{
    --sidebar:#0f172a;
    --sidebar-border:#1e293b;
    --sidebar-hover:#1e2d40;
    --sidebar-active:#3b82f6;
    --bg:#0d1117;
    --bg-card:rgba(22,33,62,0.6);
    --bg-card-solid:#111827;
    --border:rgba(255,255,255,0.07);
    --text:#e2e8f0;
    --text-muted:#64748b;
    --text-dim:#94a3b8;
    --primary:#3b82f6;
    --green:#10b981;
    --orange:#f59e0b;
    --red:#ef4444;
    --purple:#8b5cf6;
    --cyan:#06b6d4;
}
*{box-sizing:border-box;margin:0;padding:0;}
html{scroll-behavior:smooth;}
body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;font-size:14px;}
a{text-decoration:none;color:inherit;}

/* ── Visual Inspection & Photo Grid (Global) ── */
.foto-cat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:14px;}
@media(max-width:900px){.foto-cat-grid{grid-template-columns:repeat(2,1fr);}}
.foto-cat-card{cursor:pointer;border-radius:12px;overflow:hidden;background:rgba(255,255,255,.03);border:1px solid var(--border);transition:all .2s;text-align:center;}
.foto-cat-card:hover{border-color:#3b82f6;transform:translateY(-2px);box-shadow:0 8px 24px rgba(59,130,246,.15);}
.foto-cat-card.has-photos{border-color:rgba(16,185,129,.3);}
.foto-cat-img{position:relative;aspect-ratio:4/3;overflow:hidden;background:#0f172a;}
.foto-cat-img img{width:100%;height:100%;object-fit:cover;display:block;opacity:.7;transition:opacity .2s;}
.foto-cat-img img.wireframe-icon{opacity:.5;object-fit:contain;padding:8px;}
.foto-cat-card:hover .foto-cat-img img.wireframe-icon{opacity:.85;}
.foto-cat-card:hover .foto-cat-img img{opacity:1;}
.foto-cat-card.has-photos .foto-cat-img img{opacity:1;}
.foto-cat-badge{position:absolute;top:6px;right:6px;background:#10b981;color:#fff;font-size:10px;font-weight:700;padding:2px 8px;border-radius:10px;}
.foto-cat-overlay{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.4);opacity:0;transition:opacity .2s;font-size:28px;}
.foto-cat-card:hover .foto-cat-overlay{opacity:1;}
.foto-cat-label{font-size:12px;font-weight:700;color:var(--text);padding:8px 8px 2px;}
.foto-cat-status{font-size:10px;color:var(--text-muted);padding:0 8px 8px;}

.insp-accordion{border-bottom:1px solid var(--border);}
.insp-acc-header{width:100%;background:none;border:none;padding:14px 20px;display:flex;align-items:center;gap:10px;cursor:pointer;color:var(--text);font-family:inherit;font-size:14px;transition:background .15s;}
.insp-acc-header:hover{background:rgba(255,255,255,.03);}
.insp-acc-arrow{font-size:10px;color:var(--text-muted);transition:transform .2s;}
.insp-accordion.open .insp-acc-arrow{transform:rotate(90deg);}
.insp-acc-title{font-weight:700;flex:1;text-align:left;}
.insp-acc-count{font-size:11px;color:var(--text-muted);font-weight:400;}
.insp-acc-alert{font-size:10px;background:rgba(245,158,11,.15);color:#f59e0b;padding:2px 8px;border-radius:8px;font-weight:600;}
.insp-acc-body{display:none;padding:0 20px 12px;}
.insp-accordion.open .insp-acc-body{display:block;}
.insp-item{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:8px 0;border-bottom:1px solid rgba(255,255,255,.04);justify-content:space-between;}
.insp-item-name{flex:1;font-size:13px;color:var(--text);min-width:150px;}
.insp-item-btns{display:flex;gap:4px;}
.insp-btn{width:32px;height:32px;border-radius:8px;border:1px solid rgba(255,255,255,.1);background:rgba(255,255,255,.03);color:var(--text-muted);cursor:pointer;font-size:14px;display:flex;align-items:center;justify-content:center;transition:all .15s;}
.insp-btn:hover{background:rgba(255,255,255,.08);}
.insp-btn.ok.active{background:#10b981;color:#fff;border-color:#10b981;}
.insp-btn.atencao.active{background:#f59e0b;color:#fff;border-color:#f59e0b;}
.insp-btn.reprovado.active{background:#ef4444;color:#fff;border-color:#ef4444;}
.insp-btn.obs-btn.has-obs{background:rgba(59,130,246,.15);color:#60a5fa;border-color:rgba(59,130,246,.3);}
.insp-obs-area{width:100%;margin-top:4px;}
.insp-obs-input{width:100%;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:6px 10px;color:#fff;font-size:12px;font-family:inherit;outline:none;}

/* ── Dashboard & Visual Inspection Widgets (Global) ── */
.dash-lights-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 8px;
}
.dash-light {
    width: 100%;
    aspect-ratio: 1.35;
    background: rgba(255,255,255,0.02);
    border: 1.5px solid rgba(255,255,255,0.05);
    border-radius: 12px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
    user-select: none;
    padding: 4px;
    position: relative;
}
.glass-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
}
@media (max-width: 480px) {
    .glass-grid {
        grid-template-columns: 1fr;
    }
}
.dash-light-icon {
    width: 24px;
    height: 24px;
    color: #475569;
    transition: all 0.2s;
    display: block;
    margin: 0 auto;
}
.dash-light-label {
    font-size: 8px;
    color: #64748b;
    margin-top: 4px;
    text-align: center;
    font-weight: 600;
    text-transform: uppercase;
}
/* Glowing States */
.dash-light.active.engine { background: rgba(245,158,11,0.08); border-color: #f59e0b; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
.dash-light.active.engine .dash-light-icon { color: #f59e0b; filter: drop-shadow(0 0 4px #f59e0b); }
.dash-light.active.airbag { background: rgba(239,68,68,0.08); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }
.dash-light.active.airbag .dash-light-icon { color: #ef4444; filter: drop-shadow(0 0 4px #ef4444); }
.dash-light.active.tracao { background: rgba(245,158,11,0.08); border-color: #f59e0b; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
.dash-light.active.tracao .dash-light-icon { color: #f59e0b; filter: drop-shadow(0 0 4px #f59e0b); }
.dash-light.active.bateria { background: rgba(239,68,68,0.08); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }
.dash-light.active.bateria .dash-light-icon { color: #ef4444; filter: drop-shadow(0 0 4px #ef4444); }
.dash-light.active.vela { background: rgba(245,158,11,0.08); border-color: #f59e0b; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
.dash-light.active.vela .dash-light-icon { color: #f59e0b; filter: drop-shadow(0 0 4px #f59e0b); }
.dash-light.active.oleo { background: rgba(239,68,68,0.08); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }
.dash-light.active.oleo .dash-light-icon { color: #ef4444; filter: drop-shadow(0 0 4px #ef4444); }
.dash-light.active.temp { background: rgba(239,68,68,0.08); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }
.dash-light.active.temp .dash-light-icon { color: #ef4444; filter: drop-shadow(0 0 4px #ef4444); }
.dash-light.active.abs { background: rgba(245,158,11,0.08); border-color: #f59e0b; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
.dash-light.active.abs .dash-light-icon { color: #f59e0b; filter: drop-shadow(0 0 4px #f59e0b); }
.dash-light.active.tpms { background: rgba(245,158,11,0.08); border-color: #f59e0b; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
.dash-light.active.tpms .dash-light-icon { color: #f59e0b; filter: drop-shadow(0 0 4px #f59e0b); }
.dash-light.active.freio { background: rgba(239,68,68,0.08); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }
.dash-light.active.freio .dash-light-icon { color: #ef4444; filter: drop-shadow(0 0 4px #ef4444); }

/* Fuel Level Selector */
.fuel-selector {
    display: flex;
    background: rgba(255,255,255,0.03);
    border: 1px solid rgba(255,255,255,0.06);
    border-radius: 12px;
    overflow: hidden;
}
.fuel-option {
    flex: 1;
    text-align: center;
    padding: 12px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 700;
    color: #64748b;
    border-right: 1px solid rgba(255,255,255,0.05);
    transition: all 0.2s;
}
.fuel-option:last-child {
    border-right: none;
}
.fuel-option.active {
    background: linear-gradient(135deg, rgba(59,130,246,0.15), rgba(16,185,129,0.1));
    color: #34d399;
}

/* Tire Map Selector */
.tire-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
}
@media (max-width: 480px) {
    .tire-grid {
        grid-template-columns: 1fr;
    }
}
.tire-card {
    background: rgba(255,255,255,0.02);
    border: 1px solid rgba(255,255,255,0.06);
    border-radius: 12px;
    padding: 12px;
    width: 100%;
    box-sizing: border-box;
}
.tire-card.estepe {
    grid-column: span 2;
}
@media (max-width: 480px) {
    .tire-card.estepe {
        grid-column: span 1;
    }
}
.tire-title {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--text-muted);
    margin-bottom: 8px;
}
.tire-status-btns {
    display: flex;
    gap: 6px;
}
.tire-status-btn {
    flex: 1;
    border: 1px solid rgba(255,255,255,0.06);
    border-radius: 6px;
    padding: 6px;
    font-size: 10px;
    font-weight: 700;
    cursor: pointer;
    background: rgba(255,255,255,0.02);
    color: #64748b;
    transition: all 0.15s;
    text-align: center;
}
.tire-status-btn.active.ok { background: rgba(16,185,129,0.15); color: #34d399; border-color: #10b981; }
.tire-status-btn.active.atencao { background: rgba(245,158,11,0.15); color: #fbbf24; border-color: #f59e0b; }
.tire-status-btn.active.reprovado { background: rgba(239,68,68,0.15); color: #f87171; border-color: #ef4444; }

@media (max-width: 600px) {
    .dash-layout-grid-modal {
        grid-template-columns: 1fr !important;
    }
}

/* ── Layout ── */
.app{display:flex;min-height:100vh;}

/* ── Sidebar ── */
.sidebar{width:260px;background:var(--sidebar);border-right:1px solid var(--sidebar-border);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;z-index:100;transition:width 0.3s cubic-bezier(.4,0,.2,1);overflow:hidden;}
.sidebar.collapsed{width:64px;}
.sidebar-logo{padding:16px 12px;border-bottom:1px solid var(--sidebar-border);display:flex;align-items:center;justify-content:space-between;gap:8px;min-height:73px;}
.sidebar-logo .brand{display:flex;align-items:center;gap:12px;overflow:hidden;}
.sidebar-logo .brand-icon{width:40px;height:40px;min-width:40px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;}
.sidebar-logo .brand-text{font-size:16px;font-weight:800;color:#f8fafc;letter-spacing:-0.3px;white-space:nowrap;transition:opacity .2s,width .2s;}
.sidebar-logo .brand-sub{font-size:11px;color:var(--text-muted);font-weight:400;margin-top:1px;white-space:nowrap;}
.sidebar.collapsed .brand-text,.sidebar.collapsed .brand-sub{opacity:0;width:0;overflow:hidden;}
.btn-toggle{background:none;border:1px solid rgba(255,255,255,.1);border-radius:8px;color:#94a3b8;width:28px;height:28px;min-width:28px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .2s;flex-shrink:0;}
.btn-toggle:hover{background:rgba(255,255,255,.08);color:#e2e8f0;}
.btn-toggle svg{transition:transform .3s;}
.sidebar.collapsed .btn-toggle svg{transform:rotate(180deg);}
.sidebar-nav{flex:1;padding:16px 8px;overflow-y:auto;overflow-x:hidden;}
.nav-section{margin-bottom:20px;}
.nav-label{font-size:10px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:1px;padding:0 8px;margin-bottom:8px;white-space:nowrap;transition:opacity .2s;}
.sidebar.collapsed .nav-label{opacity:0;}
.nav-item{display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:10px;cursor:pointer;transition:all 0.15s;color:var(--text-dim);font-size:13px;font-weight:500;margin-bottom:2px;white-space:nowrap;position:relative;}
.nav-item:hover{background:var(--sidebar-hover);color:var(--text);}
.nav-item.active{background:rgba(59,130,246,0.15);color:var(--primary);}
.nav-item .icon{font-size:18px;width:24px;min-width:24px;text-align:center;flex-shrink:0;display:flex;align-items:center;justify-content:center;}
.nav-item .nav-text{transition:opacity .2s,width .2s;white-space:nowrap;}
.sidebar.collapsed .nav-item .nav-text{opacity:0;width:0;overflow:hidden;}
/* Tooltip ao recolher */
.sidebar.collapsed .nav-item::after{content:attr(data-tip);position:absolute;left:70px;background:#1e293b;color:#f8fafc;padding:5px 10px;border-radius:8px;font-size:12px;font-weight:600;border:1px solid rgba(255,255,255,.1);white-space:nowrap;opacity:0;pointer-events:none;transition:opacity .15s;z-index:200;}
.sidebar.collapsed .nav-item:hover::after{opacity:1;}
.sidebar-footer{padding:12px 8px;border-top:1px solid var(--sidebar-border);}
.user-card{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;background:rgba(255,255,255,0.04);overflow:hidden;}
.user-avatar{width:34px;height:34px;min-width:34px;background:linear-gradient(135deg,#10b981,#059669);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;color:#fff;flex-shrink:0;}
.user-name{font-size:13px;font-weight:600;color:var(--text);white-space:nowrap;transition:opacity .2s;}
.user-role{font-size:11px;color:var(--text-muted);white-space:nowrap;}
.sidebar.collapsed .user-name,.sidebar.collapsed .user-role{opacity:0;width:0;overflow:hidden;}
.btn-logout{display:block;margin-top:8px;padding:8px 12px;background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2);border-radius:8px;color:#fca5a5;font-size:12px;font-weight:600;text-align:center;transition:all 0.15s;cursor:pointer;white-space:nowrap;overflow:hidden;}
.sidebar.collapsed .btn-logout{padding:8px 0;text-align:center;font-size:16px;}
.btn-logout:hover{background:rgba(239,68,68,0.2);}

/* ── Main ── */
.main{margin-left:260px;flex:1;display:flex;flex-direction:column;min-height:100vh;transition:margin-left .3s cubic-bezier(.4,0,.2,1);}
.main.expanded{margin-left:64px;}
.topbar{padding:20px 28px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--border);background:rgba(13,17,23,0.8);backdrop-filter:blur(10px);position:sticky;top:0;z-index:50;}
.topbar-title{font-size:20px;font-weight:700;color:#f8fafc;}
.topbar-sub{font-size:13px;color:var(--text-muted);margin-top:2px;}
.topbar-right{display:flex;align-items:center;gap:12px;}

/* Period Tabs */
.notif-dropdown{display:none;position:absolute;top:100%;right:0;width:340px;background:#1e293b;border:1px solid rgba(255,255,255,0.1);border-radius:12px;box-shadow:0 20px 40px rgba(0,0,0,0.5);z-index:999;margin-top:8px;}
.notif-dropdown.show{display:block;}
.period-tabs{display:flex;gap:4px;background:rgba(255,255,255,0.05);border-radius:10px;padding:4px;}
.period-tab{padding:6px 14px;border-radius:7px;font-size:12px;font-weight:600;color:var(--text-muted);cursor:pointer;transition:all 0.15s;border:none;background:none;font-family:inherit;}
.period-tab.active{background:var(--primary);color:#fff;}
.period-tab:hover:not(.active){color:var(--text);background:rgba(255,255,255,0.07);}

.content{padding:24px 28px;flex:1;}

/* ── KPI Cards ── */
.kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:24px;}
.kpi-card{background:var(--bg-card);border:1px solid var(--border);border-radius:16px;padding:20px;position:relative;overflow:hidden;transition:all 0.2s;cursor:default;}
.kpi-card::before{content:'';position:absolute;top:-20px;right:-20px;width:80px;height:80px;border-radius:50%;opacity:0.1;}
.kpi-card:hover{transform:translateY(-2px);border-color:rgba(255,255,255,0.12);}
.kpi-card.blue::before{background:#3b82f6;}
.kpi-card.green::before{background:#10b981;}
.kpi-card.orange::before{background:#f59e0b;}
.kpi-card.purple::before{background:#8b5cf6;}
.kpi-card.cyan::before{background:#06b6d4;}
.kpi-card.red::before{background:#ef4444;}
.kpi-icon{font-size:22px;margin-bottom:12px;}
.kpi-label{font-size:11px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;}
.kpi-value{font-size:22px;font-weight:800;color:#f8fafc;margin-top:4px;letter-spacing:-0.5px;}
.kpi-value.blue{color:#60a5fa;}
.kpi-value.green{color:#34d399;}
.kpi-value.orange{color:#fbbf24;}
.kpi-value.purple{color:#a78bfa;}
.kpi-value.cyan{color:#22d3ee;}
.kpi-value.red{color:#f87171;}

/* ── Charts Grid ── */
.charts-grid{display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:24px;}
.card{background:var(--bg-card);border:1px solid var(--border);border-radius:16px;padding:24px;}
.card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;}
.card-title{font-size:15px;font-weight:700;color:#f8fafc;}
.card-badge{font-size:11px;padding:4px 10px;border-radius:20px;font-weight:600;}
.card-badge.blue{background:rgba(59,130,246,0.15);color:#60a5fa;}
.canvas-wrap{position:relative;}

/* ── Rankings ── */
.rankings-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px;margin-bottom:24px;}
.rank-item{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border);}
.rank-item:last-child{border-bottom:none;}
.rank-pos{width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;flex-shrink:0;}
.rank-pos.gold{background:rgba(251,191,36,0.2);color:#fbbf24;}
.rank-pos.silver{background:rgba(148,163,184,0.2);color:#94a3b8;}
.rank-pos.bronze{background:rgba(245,158,11,0.15);color:#d97706;}
.rank-pos.other{background:rgba(255,255,255,0.05);color:var(--text-muted);}
.rank-info{flex:1;min-width:0;}
.rank-name{font-size:13px;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.rank-sub{font-size:11px;color:var(--text-muted);}
.rank-val{font-size:13px;font-weight:700;color:var(--green);white-space:nowrap;}
.rank-val.blue{color:var(--primary);}

/* ── Boxes ── */
.boxes-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px;}
.box-card{border-radius:16px;padding:18px;border:1px solid var(--border);transition:all 0.2s;position:relative;overflow:hidden;}
.box-card:hover{transform:translateY(-2px);}
.box-card.free{background:rgba(16,185,129,0.08);border-color:rgba(16,185,129,0.2);}
.box-card.busy{background:rgba(245,158,11,0.08);border-color:rgba(245,158,11,0.2);}
.box-card.waiting{background:rgba(59,130,246,0.08);border-color:rgba(59,130,246,0.2);}
.box-card.maintenance{background:rgba(239,68,68,0.08);border-color:rgba(239,68,68,0.2);}
.box-name{font-size:15px;font-weight:700;color:#f8fafc;margin-bottom:4px;}
.box-badge{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:700;}
.box-badge.free{background:rgba(16,185,129,0.15);color:#34d399;}
.box-badge.busy{background:rgba(245,158,11,0.15);color:#fbbf24;}
.box-badge.waiting{background:rgba(59,130,246,0.15);color:#60a5fa;}
.box-badge.maintenance{background:rgba(239,68,68,0.15);color:#f87171;}
.box-os{font-size:12px;color:var(--text-muted);margin:10px 0;}
.box-form{display:flex;gap:6px;margin-top:12px;align-items:center;}
.box-select,.box-input-os{background:rgba(255,255,255,0.05);border:1px solid var(--border);border-radius:8px;color:var(--text);font-family:inherit;font-size:11px;padding:5px 8px;outline:none;}
.box-select{flex:1;}
.box-input-os{width:60px;}
.btn-box-update{padding:5px 10px;background:var(--primary);border:none;border-radius:8px;color:#fff;font-size:11px;font-weight:700;cursor:pointer;font-family:inherit;transition:all 0.15s;}
.btn-box-update:hover{background:#2563eb;}

/* ── Table ── */
.table-wrap{overflow-x:auto;}
table.data-table{width:100%;border-collapse:collapse;}
table.data-table th{padding:12px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid var(--border);white-space:nowrap;}
table.data-table td{padding:12px 14px;border-bottom:1px solid rgba(255,255,255,0.04);font-size:13px;color:var(--text);vertical-align:middle;}
table.data-table tr:hover td{background:rgba(255,255,255,0.02);}
table.data-table tr:last-child td{border-bottom:none;}

/* ── Badges ── */
.badge{display:inline-flex;align-items:center;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700;}
.badge-green{background:rgba(16,185,129,0.15);color:#34d399;}
.badge-orange{background:rgba(245,158,11,0.15);color:#fbbf24;}
.badge-blue{background:rgba(59,130,246,0.15);color:#60a5fa;}
.badge-red{background:rgba(239,68,68,0.15);color:#f87171;}
.badge-gray{background:rgba(100,116,139,0.15);color:#94a3b8;}

.placa-code{font-family:monospace;background:rgba(255,255,255,0.07);padding:2px 8px;border-radius:6px;font-size:12px;font-weight:700;letter-spacing:1px;}

.quick-select {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #f1f5f9;
    border-radius: 4px;
    padding: 4px 6px;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    outline: none;
    max-width: 110px;
}
.quick-select:hover { border-color: rgba(255,255,255,0.2); }
.quick-select option { background: #1e293b; color: #fff; }

.mobile-menu-btn {
    display: none;
    background: none;
    border: none;
    color: #f8fafc;
    font-size: 20px;
    cursor: pointer;
    padding: 4px;
    border-radius: 6px;
    background: rgba(255,255,255,0.05);
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
}
.mobile-menu-btn:hover {
    background: rgba(255,255,255,0.1);
}

/* ── Responsive ── */
@media(max-width:900px){
    .mobile-menu-btn { display: inline-flex; }
    .app .sidebar, .app .sidebar.collapsed {
        transform: translateX(-100%);
        width: 260px !important;
        transition: transform 0.3s ease;
    }
    .app .sidebar.mobile-open {
        transform: translateX(0);
    }
    .app .main, .app .main.expanded {
        margin-left: 0 !important;
        width: 100% !important;
    }
    .charts-grid{grid-template-columns:1fr;}
    .kpi-grid{grid-template-columns:repeat(2,1fr);}
}
@media(max-width:480px){
    .kpi-grid{grid-template-columns:1fr;}
    .topbar{padding:16px 20px;}
    .content{padding:16px 20px;}
}
</style>
</head>
<body>
<div class="app">

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="brand">
            <?php 
            $logoPath = '';
            $dashRefreshInterval = 30;
            try { 
                $lp = $db->query("SELECT logo_path, dash_refresh_interval FROM tenant_settings WHERE tenant_id={$tenantId} LIMIT 1"); 
                $lr = $lp->fetch(); 
                if ($lr) {
                    if ($lr['logo_path']) $logoPath = $lr['logo_path']; 
                    if (isset($lr['dash_refresh_interval'])) $dashRefreshInterval = intval($lr['dash_refresh_interval']);
                }
            } catch(Exception $e) {}
            ?>
            <?php if ($logoPath): ?>
            <img src="<?= htmlspecialchars($logoPath) ?>?v=<?= time() ?>" alt="Logo" style="width:40px;height:40px;min-width:40px;border-radius:10px;object-fit:cover;">
            <?php else: ?>
            <div class="brand-icon">🔧</div>
            <?php endif; ?>
            <div>
                <div class="brand-text"><?= $tenantName ?></div>
                <div class="brand-sub">Painel Gerencial</div>
            </div>
        </div>
        <button class="btn-toggle" id="sidebarToggle" title="Recolher menu">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
        </button>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section">
            <div class="nav-label">Principal</div>
            <a href="/?period=<?= htmlspecialchars($period) ?>" data-tip="Dashboard" class="nav-item <?= $page === 'dashboard' ? 'active' : '' ?>">
                <span class="icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span><span class="nav-text">Dashboard</span>
            </a>
            <a href="/?page=os" data-tip="Ordens de Serviço" class="nav-item <?= $page === 'os' ? 'active' : '' ?>">
                <span class="icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg></span><span class="nav-text">Ordens de Serviço</span>
            </a>
            <a href="/?page=clientes" data-tip="Clientes" class="nav-item <?= $page === 'clientes' ? 'active' : '' ?>">
                <span class="icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span><span class="nav-text">Clientes</span>
            </a>
            <a href="/?page=kanban" data-tip="Kanban" class="nav-item <?= $page === 'kanban' ? 'active' : '' ?>">
                <span class="icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M8 7v7"/><path d="M12 7v4"/><path d="M16 7v10"/></svg></span><span class="nav-text">Kanban</span>
            </a>
            <a href="/?page=boxes&period=<?= htmlspecialchars($period) ?>" data-tip="Mapa de Boxes" class="nav-item <?= $page === 'boxes' ? 'active' : '' ?>">
                <span class="icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/><path d="M12 12v.01"/><path d="M2 12h20"/></svg></span><span class="nav-text">Mapa de Boxes</span>
            </a>
            <a href="/?page=agenda" data-tip="Agendamentos" class="nav-item <?= $page === 'agenda' ? 'active' : '' ?>">
                <span class="icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/><path d="M8 18h.01"/><path d="M12 18h.01"/></svg></span><span class="nav-text">Agendamentos</span>
            </a>
            <a href="/?page=checklist" data-tip="Checklist" class="nav-item <?= $page === 'checklist' ? 'active' : '' ?>">
                <span class="icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span><span class="nav-text">Checklist</span>
            </a>
        </div>
        <?php $userRole = $_SESSION['user_role'] ?? 'funcionario'; ?>
        <?php if (in_array($userRole, ['manager','admin','master'])): ?>
        <div class="nav-section">
            <div class="nav-label">Relatórios</div>
            <a href="/?page=analiticos&period=<?= htmlspecialchars($period) ?>" data-tip="Analíticos" class="nav-item <?= $page === 'analiticos' ? 'active' : '' ?>">
                <span class="icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg></span><span class="nav-text">Analíticos</span>
            </a>
            <a href="/?page=avaliacoes" data-tip="Avaliações" class="nav-item <?= $page === 'avaliacoes' ? 'active' : '' ?>">
                <span class="icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></span><span class="nav-text">Avaliações</span>
            </a>
        </div>
        <?php endif; ?>
        <div class="nav-section">
            <div class="nav-label">Sistema</div>
            <a href="/cliente" data-tip="Área do Cliente" class="nav-item" target="_blank">
                <span class="icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 20a6 6 0 0 0-12 0"/><circle cx="12" cy="10" r="4"/><circle cx="12" cy="12" r="10"/></svg></span><span class="nav-text">Área do Cliente</span>
            </a>
            <?php 
            $localServerUrl = '';
            try {
                $stLoc = $db->query("SELECT local_server_url FROM tenant_settings WHERE tenant_id = {$tenantId} LIMIT 1");
                $lrLoc = $stLoc->fetch();
                if ($lrLoc) {
                    $localServerUrl = $lrLoc['local_server_url'] ?? '';
                }
            } catch(Exception $e) {}
            if ($localServerUrl): 
            ?>
            <a href="<?= htmlspecialchars($localServerUrl) ?>" target="_blank" data-tip="Painel Local" class="nav-item">
                <span class="icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg></span><span class="nav-text">Painel Local</span>
            </a>
            <?php endif; ?>
            <?php if (in_array($userRole, ['manager','admin','master'])): ?>
            <a href="/?page=settings" data-tip="Configurações" class="nav-item <?= $page === 'settings' ? 'active' : '' ?>">
                <span class="icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg></span><span class="nav-text">Configurações</span>
            </a>
            <?php endif; ?>
        </div>
    </nav>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['user_name'] ?? 'G', 0, 1)) ?></div>
            <div>
                <div class="user-name"><?= $userName ?></div>
                <div class="user-role"><?= match($userRole) { 'master'=>'Master', 'manager'=>'Gerente', 'admin'=>'Admin', 'funcionario'=>'Funcionário', default=>'Usuário' } ?></div>
            </div>
        </div>
        <a href="/logout" class="btn-logout"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:6px;vertical-align:-2px;"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Sair do Painel</a>
    </div>
</aside>

<!-- MAIN CONTENT -->
<main class="main" id="mainContent">
    <script>
    (function(){
        var sb   = document.getElementById('sidebar');
        var mn   = document.getElementById('mainContent');
        var btn  = document.getElementById('sidebarToggle');
        var pinned = false; // nunca fica fixo por padrão

        // Sempre começa recolhido
        sb.classList.add('collapsed');
        mn.classList.add('expanded');

        // Hover: expande ao passar o mouse
        sb.addEventListener('mouseenter', function(){
            sb.classList.remove('collapsed');
            mn.classList.remove('expanded');
        });

        // Mouse saiu: recolhe (a menos que esteja fixado)
        sb.addEventListener('mouseleave', function(){
            if (!pinned) {
                sb.classList.add('collapsed');
                mn.classList.add('expanded');
            }
        });

        // Botão: fixa/desfixa o menu aberto
        btn.addEventListener('click', function(e){
            e.stopPropagation();
            pinned = !pinned;
            btn.title = pinned ? 'Desafixar menu' : 'Fixar menu aberto';
            btn.style.color = pinned ? '#3b82f6' : '';
            btn.style.borderColor = pinned ? '#3b82f6' : '';
        });
    })();
    function toggleMobileMenu() {
        var sb = document.getElementById('sidebar');
        var overlay = document.getElementById('sidebarOverlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'sidebarOverlay';
            overlay.style.cssText = 'position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.5);z-index:99;display:none;backdrop-filter:blur(3px);transition:opacity 0.3s;';
            overlay.addEventListener('click', toggleMobileMenu);
            document.body.appendChild(overlay);
        }
        
        if (sb.classList.contains('mobile-open')) {
            sb.classList.remove('mobile-open');
            overlay.style.display = 'none';
            sb.classList.add('collapsed');
        } else {
            sb.classList.add('mobile-open');
            sb.classList.remove('collapsed');
            overlay.style.display = 'block';
        }
    }
    </script>
    <!-- Topbar -->
    <div class="topbar">
        <div style="display: flex; align-items: center; gap: 14px;">
            <button class="mobile-menu-btn" onclick="toggleMobileMenu()">☰</button>
            <div>
                <div class="topbar-title">
                <?php if ($page === 'analiticos') echo '📊 Analíticos e Rankings';
                elseif ($page === 'boxes') echo '🗺️ Mapa de Boxes';
                elseif ($page === 'os' && isset($_GET['id'])) echo '📋 Detalhes da OS #' . intval($_GET['id']);
                elseif ($page === 'os') echo '📋 Ordens de Serviço';
                elseif ($page === 'clientes') echo '👥 Cadastro de Clientes';
                elseif ($page === 'checklist') echo '🔍 Checklist de Inspeção';
                elseif ($page === 'avaliacoes') echo '⭐ Avaliações';
                elseif ($page === 'settings') echo '⚙️ Configurações';
                elseif ($page === 'agenda') echo '📅 Agendamentos';
                else echo '📊 Dashboard'; ?>
            </div>
            <div class="topbar-sub" style="display: flex; align-items: center; gap: 4px; flex-wrap: wrap;">
                <span>Atualizado em <?= date('d/m/Y \à\s H:i') ?></span>
                <?php if (($page === 'dashboard' || $page === '') && $dashRefreshInterval > 0): ?>
                    <span id="dashTimerWrap" onclick="window.location.reload();" style="display: inline-flex; align-items: center; gap: 6px; cursor: pointer; color: #60a5fa; user-select: none; margin-left: 6px;" title="Clique para atualizar agora">
                        <svg width="18" height="18" viewBox="0 0 20 20" style="transform: rotate(-90deg); min-width: 18px; pointer-events: none;">
                            <circle cx="10" cy="10" r="8" fill="none" stroke="rgba(255,255,255,0.12)" stroke-width="2"/>
                            <circle id="dashTimerProgress" cx="10" cy="10" r="8" fill="none" stroke="#60a5fa" stroke-width="2" 
                                    stroke-dasharray="50.27" stroke-dashoffset="0" stroke-linecap="round" style="transition: stroke-dashoffset 1s linear;"/>
                        </svg>
                        <span id="dashTimerSeconds" style="font-size: 11px; font-weight: 700; color: #94a3b8; min-width: 22px; pointer-events: none;"><?= intval($dashRefreshInterval) ?>s</span>
                    </span>
                <?php endif; ?>
            </div>
        </div></div>
        <div class="topbar-right">
            <?php
            $notifs = [];
            try {
                $dbN = getDB();
                // OS abertas hoje
                $nOs = $dbN->query("SELECT cod_ven, cliente_nome, placa FROM vendas WHERE tenant_id={$tenantId} AND data_ven = CURRENT_DATE AND status_os='A' ORDER BY cod_ven DESC LIMIT 10");
                foreach ($nOs->fetchAll() as $n) {
                    $notifs[] = [
                        'id' => 'os_nova_'.$n['cod_ven'],
                        'type'=>'os_nova',
                        'icon'=>'📋',
                        'text'=>'Nova OS #'.$n['cod_ven'].' - '.($n['cliente_nome']??''),
                        'link'=>'/?page=os&id='.$n['cod_ven'],
                        'time'=>'Hoje'
                    ];
                }
                // Agendamentos hoje
                $nAg = $dbN->query("SELECT id, cliente_nome, hora_inicio, servico FROM agendamentos WHERE tenant_id={$tenantId} AND data_agenda=CURRENT_DATE AND status != 'cancelado' ORDER BY hora_inicio LIMIT 10");
                foreach ($nAg->fetchAll() as $a) {
                    $notifs[] = [
                        'id' => 'agenda_'.$a['id'],
                        'type'=>'agenda',
                        'icon'=>'📅',
                        'text'=>substr($a['hora_inicio'],0,5).' - '.($a['cliente_nome']??'').' ('.($a['servico']??'').')',
                        'link'=>'/?page=agenda',
                        'time'=>'Hoje'
                    ];
                }
                // OS vencidas
                $nVenc = $dbN->query("SELECT cod_ven, cliente_nome, placa, data_entrega FROM vendas WHERE tenant_id={$tenantId} AND status_os='A' AND data_entrega IS NOT NULL AND data_entrega < NOW() ORDER BY data_entrega LIMIT 10");
                foreach ($nVenc->fetchAll() as $v) {
                    $notifs[] = [
                        'id' => 'vencida_'.$v['cod_ven'],
                        'type'=>'vencida',
                        'icon'=>'⚠️',
                        'text'=>'OS #'.$v['cod_ven'].' entrega vencida! '.($v['cliente_nome']??''),
                        'link'=>'/?page=os&id='.$v['cod_ven'],
                        'time'=>date('d/m',strtotime($v['data_entrega']))
                    ];
                }
                // Mensagens de clientes
                $nMsgs = $dbN->query("SELECT m.id, m.cod_ven, m.message, m.sender_name, m.created_at, v.cliente_nome FROM os_messages m JOIN vendas v ON m.cod_ven = v.cod_ven AND m.tenant_id = v.tenant_id WHERE m.tenant_id={$tenantId} AND m.sender_type='cliente' AND m.read_oficina = false ORDER BY m.created_at DESC LIMIT 10");
                foreach ($nMsgs->fetchAll() as $msg) {
                    $notifs[] = [
                        'id' => 'msg_'.$msg['id'],
                        'type'=>'mensagem',
                        'icon'=>'💬',
                        'text'=>'Nova mensagem OS #'.$msg['cod_ven'].' - '.($msg['sender_name'] ?: ($msg['cliente_nome'] ?? 'Cliente')),
                        'link'=>'/?page=os&id='.$msg['cod_ven'].'&tab=chat',
                        'time'=>date('d/m H:i', strtotime($msg['created_at']))
                    ];
                }
            } catch(Exception $e) {}
            $notifCount = count($notifs);
            ?>
            <div class="notif-wrapper" style="position:relative;">
                <button onclick="document.getElementById('notifDropdown').classList.toggle('show')" style="background:none;border:none;cursor:pointer;position:relative;font-size:20px;padding:6px;">
                    🔔
                    <?php if ($notifCount > 0): ?>
                    <span class="notif-badge" style="position:absolute;top:0;right:0;background:#ef4444;color:#fff;font-size:10px;font-weight:700;width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center;"><?= $notifCount > 9 ? '9+' : $notifCount ?></span>
                    <?php endif; ?>
                </button>
                <div id="notifDropdown" class="notif-dropdown">
                    <div style="padding:12px 16px;border-bottom:1px solid var(--border);font-weight:700;font-size:14px;color:var(--text);display:flex;justify-content:space-between;align-items:center;">
                        <span>Notificações</span>
                        <div style="display:flex;align-items:center;gap:12px;">
                            <span class="notif-count-label" style="font-size:11px;color:var(--text-muted);font-weight:400;"><?= $notifCount ?> alerta<?= $notifCount !== 1 ? 's' : '' ?></span>
                            <?php if ($notifCount > 0): ?>
                            <button onclick="clearAllNotifs(event)" style="background:none;border:none;color:#60a5fa;font-size:11px;font-weight:700;cursor:pointer;padding:0;font-family:inherit;">Limpar Tudo</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="notif-list" style="max-height:350px;overflow-y:auto;">
                        <?php if (empty($notifs)): ?>
                        <div style="padding:30px;text-align:center;color:var(--text-muted);font-size:13px;">✅ Nenhuma notificação</div>
                        <?php else: foreach ($notifs as $nf): 
                            $notifOsId = '';
                            if (isset($nf['link']) && preg_match('/id=(\d+)/', $nf['link'], $m)) {
                                $notifOsId = $m[1];
                            }
                        ?>
                        <div class="notif-item" data-id="<?= htmlspecialchars($nf['id']) ?>" data-os-id="<?= $notifOsId ?>" style="position:relative;border-bottom:1px solid rgba(255,255,255,0.04);display:flex;align-items:center;justify-content:space-between;transition:all 0.15s;">
                            <a href="<?= $nf['link'] ?>" style="display:flex;align-items:flex-start;gap:10px;padding:10px 40px 10px 16px;text-decoration:none;color:var(--text);flex:1;transition:background 0.15s;min-width:0;" onmouseover="this.style.background='rgba(255,255,255,0.04)'" onmouseout="this.style.background='none'">
                                <span style="font-size:16px;margin-top:2px;"><?= $nf['icon'] ?></span>
                                <div style="flex:1;min-width:0;">
                                    <div style="font-size:12px;font-weight:600;line-height:1.4;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($nf['text']) ?></div>
                                    <div style="font-size:10px;color:var(--text-muted);margin-top:2px;"><?= $nf['time'] ?></div>
                                </div>
                            </a>
                            <button onclick="dismissNotif(event, '<?= htmlspecialchars($nf['id']) ?>')" style="position:absolute;right:12px;background:none;border:none;color:var(--text-muted);font-size:14px;cursor:pointer;padding:4px;display:flex;align-items:center;justify-content:center;transition:color 0.15s;" onmouseover="this.style.color='#ef4444'" onmouseout="this.style.color='var(--text-muted)'">✕</button>
                        </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </div>
            <script>
            (function() {
                const dismissed = JSON.parse(localStorage.getItem('dismissed_notifs') || '[]');
                if (dismissed.length === 0) return;
                let count = 0;
                document.querySelectorAll('.notif-item').forEach(el => {
                    const id = el.getAttribute('data-id');
                    if (dismissed.includes(id)) {
                        el.remove();
                    } else {
                        count++;
                    }
                });
                const badge = document.querySelector('.notif-badge');
                if (badge) {
                    if (count > 0) {
                        badge.textContent = count > 9 ? '9+' : count;
                        badge.style.display = 'flex';
                    } else {
                        badge.style.display = 'none';
                    }
                }
                const label = document.querySelector('.notif-count-label');
                if (label) {
                    label.textContent = count + ' alerta' + (count !== 1 ? 's' : '');
                }
                if (count === 0) {
                    const list = document.querySelector('.notif-list');
                    if (list) {
                        list.innerHTML = '<div style="padding:30px;text-align:center;color:var(--text-muted);font-size:13px;">✅ Nenhuma notificação</div>';
                    }
                    const clearBtn = document.querySelector('#notifDropdown button[onclick^="clearAllNotifs"]');
                    if (clearBtn) clearBtn.remove();
                }
            })();

            document.addEventListener('click',e=>{if(!e.target.closest('.notif-wrapper'))document.getElementById('notifDropdown')?.classList.remove('show');});
            
            function dismissNotif(event, id) {
                if (event) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                const dismissed = JSON.parse(localStorage.getItem('dismissed_notifs') || '[]');
                if (!dismissed.includes(id)) {
                    dismissed.push(id);
                    localStorage.setItem('dismissed_notifs', JSON.stringify(dismissed));
                }
                const item = document.querySelector(`.notif-item[data-id="${id}"]`);
                if (item) {
                    item.style.opacity = '0';
                    item.style.transform = 'translateX(20px)';
                    setTimeout(() => {
                        item.remove();
                        updateNotifBadge();
                    }, 150);
                }
            }

            function clearAllNotifs(event) {
                if (event) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                const dismissed = JSON.parse(localStorage.getItem('dismissed_notifs') || '[]');
                document.querySelectorAll('.notif-item').forEach(el => {
                    const id = el.getAttribute('data-id');
                    if (!dismissed.includes(id)) {
                        dismissed.push(id);
                    }
                    el.style.opacity = '0';
                    el.style.transform = 'translateX(20px)';
                });
                localStorage.setItem('dismissed_notifs', JSON.stringify(dismissed));
                setTimeout(() => {
                    document.querySelectorAll('.notif-item').forEach(el => el.remove());
                    updateNotifBadge();
                }, 150);
            }

            function updateNotifBadge() {
                const items = document.querySelectorAll('.notif-item');
                const count = items.length;
                const badge = document.querySelector('.notif-badge');
                if (badge) {
                    if (count > 0) {
                        badge.textContent = count > 9 ? '9+' : count;
                        badge.style.display = 'flex';
                    } else {
                        badge.style.display = 'none';
                    }
                }
                const label = document.querySelector('.notif-count-label');
                if (label) {
                    label.textContent = count + ' alerta' + (count !== 1 ? 's' : '');
                }
                if (count === 0) {
                    const list = document.querySelector('.notif-list');
                    if (list) {
                        list.innerHTML = '<div style="padding:30px;text-align:center;color:var(--text-muted);font-size:13px;">✅ Nenhuma notificação</div>';
                    }
                    const clearBtn = document.querySelector('#notifDropdown button[onclick^="clearAllNotifs"]');
                    if (clearBtn) clearBtn.remove();
                }
            }
            </script>
            <?php if ($page === 'analiticos'): ?>
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                <!-- Predefined Period Tabs -->
                <div class="period-tabs">
                    <?php
                    $periods = ['today' => 'Hoje', 'month' => 'Este Mês', 'prev_month' => 'Mês Anterior', 'year' => 'Este Ano'];
                    foreach ($periods as $k => $v):
                    ?>
                    <a href="/?page=<?= htmlspecialchars($page) ?>&period=<?= $k ?>" class="period-tab <?= ($period === $k && $period !== 'custom') ? 'active' : '' ?>"><?= $v ?></a>
                    <?php endforeach; ?>
                </div>

                <!-- Custom Calendar Filter -->
                <form method="GET" style="display:flex;align-items:center;gap:8px;background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);border-radius:10px;padding:4px 10px;">
                    <input type="hidden" name="page" value="analiticos">
                    <input type="hidden" name="period" value="custom">
                    
                    <span style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:.3px;">De:</span>
                    <input type="date" name="from" value="<?= htmlspecialchars($_GET['from'] ?? date('Y-m-01')) ?>" style="background:transparent;border:none;color:#fff;font-family:inherit;font-size:12px;outline:none;cursor:pointer;" />
                    
                    <span style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:.3px;">Até:</span>
                    <input type="date" name="to" value="<?= htmlspecialchars($_GET['to'] ?? date('Y-m-d')) ?>" style="background:transparent;border:none;color:#fff;font-family:inherit;font-size:12px;outline:none;cursor:pointer;" />
                    
                    <button type="submit" style="background:#3b82f6;border:none;border-radius:6px;padding:4px 10px;color:#fff;font-size:11px;font-weight:700;cursor:pointer;transition:all 0.15s;" onmouseover="this.style.background='#2563eb'" onmouseout="this.style.background='#3b82f6'">Filtrar 📅</button>
                    
                    <?php if ($period === 'custom'): ?>
                        <a href="/?page=analiticos&period=month" style="color:#ef4444;text-decoration:none;font-size:13px;font-weight:700;padding:0 4px;margin-left:4px;" title="Limpar filtro customizado">✖</a>
                    <?php endif; ?>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="content">

    <?php if ($page === 'dashboard' || $page === ''): ?>

    <!-- OPERATIONAL CARDS -->
    <div class="kpi-grid" style="margin-bottom: 20px;">
        <div class="kpi-card orange">
            <div class="kpi-icon">📋</div>
            <div class="kpi-label">OS Abertas (Total)</div>
            <div class="kpi-value orange"><?= number_format((int)$kpis['os_abertas']) ?></div>
        </div>
        <div class="kpi-card blue">
            <div class="kpi-icon">📅</div>
            <div class="kpi-label">OS Abertas Hoje</div>
            <div class="kpi-value blue"><?= number_format((int)$kpis['os_dia']) ?></div>
        </div>
        <div class="kpi-card cyan">
            <div class="kpi-icon">📆</div>
            <div class="kpi-label">OS na Semana</div>
            <div class="kpi-value cyan"><?= number_format((int)$kpis['os_semana']) ?></div>
        </div>
        <div class="kpi-card red">
            <div class="kpi-icon">🔧</div>
            <div class="kpi-label">Em Execução</div>
            <div class="kpi-value red"><?= number_format((int)$kpis['kanban_exec']) ?></div>
        </div>
        <div class="kpi-card green">
            <div class="kpi-icon">✅</div>
            <div class="kpi-label">Previsão Entrega Hoje</div>
            <div class="kpi-value green"><?= number_format((int)$kpis['prev_hoje']) ?></div>
        </div>
        <div class="kpi-card green">
            <div class="kpi-icon">✅</div>
            <div class="kpi-label">Prev. Entrega Semana</div>
            <div class="kpi-value green"><?= number_format((int)$kpis['prev_semana']) ?></div>
        </div>
    </div>

    <!-- DASHBOARD WIDGETS ROW -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;margin-bottom:20px;">

    <!-- Mini Boxes Map -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🗺️ Mapa de Boxes</div>
            <a href="/?page=boxes" class="card-badge blue" style="text-decoration:none;">Ver todos →</a>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(48px,1fr));gap:6px;padding:12px;">
        <?php
        try {
            $boxesStmt = $db->query("SELECT b.id, b.name, b.status, b.current_os_id, b.last_active_at, v.placa, kc.cor AS os_cor FROM boxes b LEFT JOIN vendas v ON v.cod_ven = b.current_os_id AND v.tenant_id = b.tenant_id LEFT JOIN kanban_cards kc ON kc.cod_ven = b.current_os_id AND kc.tenant_id = b.tenant_id WHERE b.tenant_id = {$tenantId} ORDER BY LENGTH(b.name) ASC, b.name ASC LIMIT 50");
            $miniBoxes = $boxesStmt->fetchAll();
            foreach ($miniBoxes as $bx):
                $bColor = $bx['os_cor'] ?: match($bx['status'] ?? 'free') {
                    'busy' => '#f59e0b', 'waiting' => '#3b82f6', 'maintenance' => '#ef4444', default => '#10b981'
                };
                $bTimeInSpot = '';
                if (($bx['status'] ?? 'free') !== 'free' && ($bx['status'] ?? 'free') !== 'livre' && !empty($bx['last_active_at'])) {
                    $diff = time() - strtotime($bx['last_active_at']);
                    if ($diff < 60) {
                        $bTimeInSpot = '1m';
                    } elseif ($diff < 3600) {
                        $bTimeInSpot = round($diff / 60) . 'm';
                    } elseif ($diff < 86400) {
                        $hours = floor($diff / 3600);
                        $mins = round(($diff % 3600) / 60);
                        $bTimeInSpot = $hours . 'h' . ($mins > 0 ? ' ' . $mins . 'm' : '');
                    } else {
                        $days = floor($diff / 86400);
                        $hours = round(($diff % 86400) / 3600);
                        $bTimeInSpot = $days . 'd' . ($hours > 0 ? ' ' . $hours . 'h' : '');
                    }
                }
        ?>
            <div title="<?= htmlspecialchars($bx['name'] ?? 'Box '.$bx['id']) ?>&#10;<?= $bx['placa'] ? 'Placa: '.$bx['placa'] : 'Livre' ?><?= $bTimeInSpot ? '&#10;Tempo: '.$bTimeInSpot : '' ?>" style="width:100%;aspect-ratio:1;background:<?= $bColor ?>22;border:2px solid <?= $bColor ?>;border-radius:8px;display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:10px;font-weight:700;color:<?= $bColor ?>;cursor:pointer;line-height:1.2;text-align:center;" onclick="window.location='/?page=boxes'">
                <span><?= str_ireplace('box ', 'B', $bx['name']) ?></span>
                <?php if ($bx['current_os_id']): ?>
                <span style="font-size:9px;opacity:0.85;margin-top:2px;">#<?= $bx['current_os_id'] ?></span>
                <?php endif; ?>
                <?php if ($bTimeInSpot): ?>
                <span style="font-size:7.5px;opacity:0.75;margin-top:2px;font-weight:600;"><?= $bTimeInSpot ?></span>
                <?php endif; ?>
            </div>
        <?php endforeach; } catch(Exception $e) {} ?>
        </div>
    </div>

    <!-- Mini Prismas Map -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🚩 Mapa de Prismas</div>
            <a href="/?page=boxes" class="card-badge red" style="text-decoration:none;background:rgba(239,68,68,0.12);color:#ef4444;">Ver todos →</a>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(48px,1fr));gap:6px;padding:12px;">
        <?php
        try {
            $prismasStmt = $db->query("SELECT p.id, p.name, p.status, p.current_os_id, p.last_active_at, v.placa, kc.cor AS os_cor FROM prismas p LEFT JOIN vendas v ON v.cod_ven = p.current_os_id AND v.tenant_id = p.tenant_id LEFT JOIN kanban_cards kc ON kc.cod_ven = p.current_os_id AND kc.tenant_id = p.tenant_id WHERE p.tenant_id = {$tenantId} ORDER BY CAST(NULLIF(regexp_replace(p.name, '\\D', '', 'g'), '') AS INTEGER) ASC, p.name ASC LIMIT 50");
            $miniPrismas = $prismasStmt->fetchAll();
            foreach ($miniPrismas as $pr):
                $pColor = $pr['os_cor'] ?: match($pr['status'] ?? 'free') {
                    'busy' => '#ef4444', 'waiting' => '#f59e0b', 'maintenance' => '#64748b', default => '#10b981'
                };
                $pTimeInSpot = '';
                if (($pr['status'] ?? 'free') !== 'free' && ($pr['status'] ?? 'free') !== 'livre' && !empty($pr['last_active_at'])) {
                    $diff = time() - strtotime($pr['last_active_at']);
                    if ($diff < 60) {
                        $pTimeInSpot = '1m';
                    } elseif ($diff < 3600) {
                        $pTimeInSpot = round($diff / 60) . 'm';
                    } elseif ($diff < 86400) {
                        $hours = floor($diff / 3600);
                        $mins = round(($diff % 3600) / 60);
                        $pTimeInSpot = $hours . 'h' . ($mins > 0 ? ' ' . $mins . 'm' : '');
                    } else {
                        $days = floor($diff / 86400);
                        $hours = round(($diff % 86400) / 3600);
                        $pTimeInSpot = $days . 'd' . ($hours > 0 ? ' ' . $hours . 'h' : '');
                    }
                }
        ?>
            <div title="<?= htmlspecialchars($pr['name'] ?? 'Prisma '.$pr['id']) ?>&#10;<?= $pr['placa'] ? 'Placa: '.$pr['placa'] : 'Livre' ?><?= $pTimeInSpot ? '&#10;Tempo: '.$pTimeInSpot : '' ?>" style="width:100%;aspect-ratio:1;background:<?= $pColor ?>22;border:2px solid <?= $pColor ?>;border-radius:8px;display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:10px;font-weight:700;color:<?= $pColor ?>;cursor:pointer;line-height:1.2;text-align:center;" onclick="window.location='/?page=boxes'">
                <span><?= str_ireplace('prisma ', 'P', $pr['name']) ?></span>
                <?php if ($pr['current_os_id']): ?>
                <span style="font-size:9px;opacity:0.85;margin-top:2px;">#<?= $pr['current_os_id'] ?></span>
                <?php endif; ?>
                <?php if ($pTimeInSpot): ?>
                <span style="font-size:7.5px;opacity:0.75;margin-top:2px;font-weight:600;"><?= $pTimeInSpot ?></span>
                <?php endif; ?>
            </div>
        <?php endforeach; } catch(Exception $e) {} ?>
        </div>
    </div>

    <!-- Agendamentos do Dia -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">📅 Agendamentos Hoje</div>
            <a href="/?page=agenda" class="card-badge green" style="text-decoration:none;">Ver agenda →</a>
        </div>
        <div style="padding:12px;max-height:250px;overflow-y:auto;">
        <?php
        try {
            $agHoje = $db->query("SELECT * FROM agendamentos WHERE tenant_id = {$tenantId} AND data_agenda = CURRENT_DATE ORDER BY hora_inicio");
            $todayAppts = $agHoje->fetchAll();
            if (empty($todayAppts)): ?>
                <div style="text-align:center;padding:20px;color:var(--text-muted);font-size:13px;">📭 Nenhum agendamento hoje</div>
            <?php else:
                foreach ($todayAppts as $ap):
                    $apColor = $ap['cor'] ?? '#3b82f6';
                    $apStatus = match($ap['status'] ?? '') { 'confirmado' => '✅', 'cancelado' => '❌', 'concluido' => '🏁', default => '🕐' };
            ?>
                <div style="display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:8px;background:rgba(255,255,255,0.03);margin-bottom:6px;border-left:3px solid <?= $apColor ?>;">
                    <div style="font-size:12px;font-weight:700;color:<?= $apColor ?>;min-width:44px;"><?= substr($ap['hora_inicio'] ?? '00:00', 0, 5) ?></div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:13px;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($ap['cliente_nome'] ?? 'Cliente') ?></div>
                        <div style="font-size:11px;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($ap['servico'] ?? '') ?> <?= $ap['placa'] ? '• '.$ap['placa'] : '' ?></div>
                    </div>
                    <div style="font-size:14px;"><?= $apStatus ?></div>
                </div>
            <?php endforeach; endif;
        } catch(Exception $e) {} ?>
        </div>
    </div>

    </div>

    <!-- WEEK APPOINTMENTS MINI -->
    <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
            <div class="card-title">📆 Semana</div>
            <a href="/?page=agenda" class="card-badge cyan" style="text-decoration:none;">Ver completo →</a>
        </div>
        <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:8px;padding:12px;">
        <?php
        try {
            $weekStart = date('Y-m-d', strtotime('monday this week'));
            $weekEnd = date('Y-m-d', strtotime('sunday this week'));
            $agWeek = $db->query("SELECT data_agenda, COUNT(*) as total FROM agendamentos WHERE tenant_id = {$tenantId} AND data_agenda BETWEEN '{$weekStart}' AND '{$weekEnd}' GROUP BY data_agenda");
            $weekCounts = [];
            foreach ($agWeek->fetchAll() as $wc) $weekCounts[$wc['data_agenda']] = (int)$wc['total'];
            $diasSemana = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];
            for ($d = 0; $d < 7; $d++):
                $dt = date('Y-m-d', strtotime("+{$d} days", strtotime($weekStart)));
                $cnt = $weekCounts[$dt] ?? 0;
                $isToday = $dt === date('Y-m-d');
        ?>
            <div style="text-align:center;padding:10px 4px;border-radius:10px;background:<?= $isToday ? 'rgba(59,130,246,0.15)' : 'rgba(255,255,255,0.03)' ?>;border:1px solid <?= $isToday ? '#3b82f6' : 'var(--border)' ?>;">
                <div style="font-size:11px;color:<?= $isToday ? '#60a5fa' : 'var(--text-muted)' ?>;font-weight:600;"><?= $diasSemana[$d] ?></div>
                <div style="font-size:10px;color:var(--text-muted);"><?= date('d/m', strtotime($dt)) ?></div>
                <div style="font-size:20px;font-weight:800;color:<?= $cnt > 0 ? ($isToday ? '#60a5fa' : 'var(--text)') : 'var(--text-muted)' ?>;margin-top:4px;"><?= $cnt ?></div>
            </div>
        <?php endfor;
        } catch(Exception $e) {} ?>
        </div>
    </div>


    <!-- RECENT OS TABLE -->
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <div class="card-title">🕐 Ordens de Serviço Recentes</div>
            <span class="card-badge blue">Últimas 20</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#OS</th>
                        <th>Cliente</th>
                        <th>Veículo</th>
                        <th>Placa</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Data</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($data['recentOS'] as $os):
                    $sChar = strtoupper(trim($os['status_os'] ?? ''));
                    $statusClass = match($sChar) {
                        'A'     => 'badge-orange',
                        'F'     => 'badge-green',
                        'C'     => 'badge-red',
                        'D'     => 'badge-blue',
                        default => 'badge-gray',
                    };
                    $statusLabel = match($sChar) {
                        'A' => 'Em Aberto',
                        'F' => 'Faturado',
                        'C' => 'Cancelado',
                        'U' => 'Em Uso',
                        'D' => 'Diferido',
                        default => 'Desconhecido',
                    };
                ?>
                    <tr style="cursor:pointer;" onclick="window.location.href='/?page=os&id=<?= intval($os['cod_ven']) ?>'">
                        <td><a href="/?page=os&id=<?= intval($os['cod_ven']) ?>" style="color:#60a5fa;font-weight:700;">#<?= htmlspecialchars($os['cod_ven']) ?></a></td>
                        <td><?= htmlspecialchars($os['cliente_nome'] ?? '—') ?></td>
                        <td><?= htmlspecialchars(trim(($os['veiculo'] ?? '') . ' ' . ($os['modelo'] ?? ''))) ?: '—' ?></td>
                        <td><span class="placa-code"><?= htmlspecialchars($os['placa'] ?? '—') ?></span></td>
                        <td><strong>R$ <?= number_format((float)($os['total_geral'] ?? 0), 2, ',', '.') ?></strong></td>
                        <td><span class="badge <?= $statusClass ?>"><?= $statusLabel ?></span></td>
                        <td><?= $os['data_ven'] ? date('d/m/Y', strtotime($os['data_ven'])) : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php elseif ($page === 'analiticos'):
        $isRestricted = (($userRole ?? 'funcionario') === 'funcionario');
        if ($isRestricted) { echo '<div class="card" style="text-align:center;padding:60px 20px;"><div style="font-size:48px;margin-bottom:16px;">🔒</div><div style="font-size:18px;font-weight:700;color:#f8fafc;margin-bottom:8px;">Acesso Restrito</div><div style="font-size:13px;color:#64748b;">Você não tem permissão para acessar esta seção.<br>Entre em contato com o administrador.</div></div>'; }
        if ($isRestricted) ob_start(); ?>

    <!-- ANALITICOS E RANKINGS -->
    <!-- FINANCIAL KPI CARDS -->
    <div class="kpi-grid" style="margin-bottom: 20px;">
        <div class="kpi-card blue">
            <div class="kpi-icon">💰</div>
            <div class="kpi-label">Faturamento Total</div>
            <div class="kpi-value blue">R$ <?= number_format((float)$kpis['tot_geral'], 2, ',', '.') ?></div>
        </div>
        <div class="kpi-card green">
            <div class="kpi-icon">🔩</div>
            <div class="kpi-label">Total em Peças</div>
            <div class="kpi-value green">R$ <?= number_format((float)$kpis['tot_prod'], 2, ',', '.') ?></div>
        </div>
        <div class="kpi-card orange">
            <div class="kpi-icon">🛠️</div>
            <div class="kpi-label">Total em Serviços</div>
            <div class="kpi-value orange">R$ <?= number_format((float)$kpis['tot_serv'], 2, ',', '.') ?></div>
        </div>
        <div class="kpi-card purple">
            <div class="kpi-icon">🎯</div>
            <div class="kpi-label">Ticket Médio</div>
            <div class="kpi-value purple">R$ <?= number_format((float)$kpis['ticket_medio'], 2, ',', '.') ?></div>
        </div>
        <div class="kpi-card cyan">
            <div class="kpi-icon">📋</div>
            <div class="kpi-label">Total de OS</div>
            <div class="kpi-value cyan"><?= number_format((int)$kpis['total_os']) ?></div>
        </div>
        <div class="kpi-card red">
            <div class="kpi-icon">⏳</div>
            <div class="kpi-label">OS em Aberto</div>
            <div class="kpi-value red"><?= number_format((int)$kpis['os_abertas']) ?></div>
        </div>
    </div>

    <!-- CHARTS -->
    <div class="charts-grid" style="margin-bottom: 20px;">
        <div class="card">
            <div class="card-header">
                <div class="card-title">📈 Faturamento Mensal (12 meses)</div>
                <span class="card-badge blue">Peças + Serviços</span>
            </div>
            <div class="canvas-wrap">
                <canvas id="chartFaturamento" height="90"></canvas>
            </div>
        </div>
        <div class="card">
            <div class="card-header">
                <div class="card-title">🍩 OS por Status</div>
            </div>
            <div class="canvas-wrap">
                <canvas id="chartStatus" height="160"></canvas>
            </div>
        </div>
    </div>

    <div class="rankings-grid">

        <!-- Mecânicos -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">🔧 Mecânicos</div>
                <span class="card-badge blue">por Faturamento</span>
            </div>
            <?php if (empty($data['rankTecs'])): ?>
                <p style="color:var(--text-muted);font-size:13px;text-align:center;padding:20px 0;">Sem dados ainda.</p>
            <?php else: ?>
            <?php foreach ($data['rankTecs'] as $i => $r):
                $posClass = $i === 0 ? 'gold' : ($i === 1 ? 'silver' : ($i === 2 ? 'bronze' : 'other'));
            ?>
            <div class="rank-item">
                <div class="rank-pos <?= $posClass ?>"><?= $i+1 ?>°</div>
                <div class="rank-info">
                    <div class="rank-name"><?= htmlspecialchars($r['tecnico_nome']) ?></div>
                    <div class="rank-sub"><?= number_format((int)$r['qtd_servicos']) ?> serviços</div>
                </div>
                <div class="rank-val">R$ <?= number_format((float)$r['total_valor'], 2, ',', '.') ?></div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Clientes -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">👤 Clientes</div>
                <span class="card-badge blue">por Faturamento</span>
            </div>
            <?php if (empty($data['rankClientes'])): ?>
                <p style="color:var(--text-muted);font-size:13px;text-align:center;padding:20px 0;">Sem dados ainda.</p>
            <?php else: ?>
            <?php foreach ($data['rankClientes'] as $i => $r):
                $posClass = $i === 0 ? 'gold' : ($i === 1 ? 'silver' : ($i === 2 ? 'bronze' : 'other'));
            ?>
            <div class="rank-item">
                <div class="rank-pos <?= $posClass ?>"><?= $i+1 ?>°</div>
                <div class="rank-info">
                    <div class="rank-name"><?= htmlspecialchars($r['cliente_nome']) ?></div>
                    <div class="rank-sub"><?= number_format((int)$r['total_os']) ?> OS</div>
                </div>
                <div class="rank-val">R$ <?= number_format((float)$r['total_fat'], 2, ',', '.') ?></div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Veículos -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">🚗 Veículos Frequentes</div>
                <span class="card-badge blue">por Visitas</span>
            </div>
            <?php if (empty($data['rankVeiculos'])): ?>
                <p style="color:var(--text-muted);font-size:13px;text-align:center;padding:20px 0;">Sem dados ainda.</p>
            <?php else: ?>
            <?php foreach ($data['rankVeiculos'] as $i => $r):
                $posClass = $i === 0 ? 'gold' : ($i === 1 ? 'silver' : ($i === 2 ? 'bronze' : 'other'));
            ?>
            <div class="rank-item">
                <div class="rank-pos <?= $posClass ?>"><?= $i+1 ?>°</div>
                <div class="rank-info">
                    <div class="rank-name"><?= htmlspecialchars(trim($r['carro'])) ?></div>
                </div>
                <div class="rank-val blue"><?= number_format((int)$r['visitas']) ?> OS</div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Peças -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">🛠️ Peças Mais Vendidas</div>
                <span class="card-badge blue">por Quantidade</span>
            </div>
            <?php if (empty($data['rankPecas'])): ?>
                <p style="color:var(--text-muted);font-size:13px;text-align:center;padding:20px 0;">Sem dados ainda.</p>
            <?php else: ?>
            <?php foreach ($data['rankPecas'] as $i => $r):
                $posClass = $i === 0 ? 'gold' : ($i === 1 ? 'silver' : ($i === 2 ? 'bronze' : 'other'));
            ?>
            <div class="rank-item">
                <div class="rank-pos <?= $posClass ?>"><?= $i+1 ?>°</div>
                <div class="rank-info">
                    <div class="rank-name"><?= htmlspecialchars($r['descricao']) ?></div>
                    <div class="rank-sub"><?= number_format((float)$r['total_qtd'], 0, ',', '.') ?> un. vendidas</div>
                </div>
                <div class="rank-val">R$ <?= number_format((float)$r['total_val'], 2, ',', '.') ?></div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Vendedores -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">💼 Vendedores</div>
                <span class="card-badge blue">por Faturamento</span>
            </div>
            <?php if (empty($data['rankVendedores'])): ?>
                <p style="color:var(--text-muted);font-size:13px;text-align:center;padding:20px 0;">Sem dados ainda.</p>
            <?php else: ?>
            <?php foreach ($data['rankVendedores'] as $i => $r):
                $posClass = $i === 0 ? 'gold' : ($i === 1 ? 'silver' : ($i === 2 ? 'bronze' : 'other'));
            ?>
            <div class="rank-item">
                <div class="rank-pos <?= $posClass ?>"><?= $i+1 ?>°</div>
                <div class="rank-info">
                    <div class="rank-name">Vendedor #<?= htmlspecialchars($r['cod_vend']) ?></div>
                    <div class="rank-sub"><?= number_format((int)$r['total_os']) ?> OS fechadas</div>
                </div>
                <div class="rank-val">R$ <?= number_format((float)$r['total_fat'], 2, ',', '.') ?></div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div><!-- /rankings-grid -->

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- RELATÓRIOS -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <div style="margin-top:24px;">
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header">
                <div class="card-title">📄 Relatórios</div>
                <div style="display:flex;gap:8px;">
                    <button onclick="printReport()" style="padding:6px 14px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12);border-radius:8px;color:#94a3b8;font-size:12px;cursor:pointer;display:flex;align-items:center;gap:4px;" title="Imprimir">🖨️ Imprimir</button>
                    <button onclick="exportCSV()" style="padding:6px 14px;background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);border-radius:8px;color:#10b981;font-size:12px;cursor:pointer;display:flex;align-items:center;gap:4px;" title="Exportar CSV">📥 CSV</button>
                </div>
            </div>

            <!-- Tab Navigation -->
            <div style="display:flex;gap:0;border-bottom:1px solid var(--border);padding:0 16px;overflow-x:auto;" id="reportTabs">
                <button class="report-tab active" onclick="switchReportTab(this,'tab-resumo')">📊 Resumo OS</button>
                <button class="report-tab" onclick="switchReportTab(this,'tab-mecanicos')">🔧 Mecânicos</button>
                <button class="report-tab" onclick="switchReportTab(this,'tab-pecas')">🔩 Peças</button>
                <button class="report-tab" onclick="switchReportTab(this,'tab-clientes')">👤 Clientes</button>
                <button class="report-tab" onclick="switchReportTab(this,'tab-faturamento')">💰 Faturamento</button>
            </div>

            <!-- Tab: Resumo OS -->
            <div class="report-panel active" id="tab-resumo">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr><th>Mês</th><th>OS Abertas</th><th>OS Faturadas</th><th>OS Canceladas</th><th>Total Peças</th><th>Total Serviços</th><th>Faturamento</th></tr>
                        </thead>
                        <tbody>
                        <?php
                        try {
                            $dbR = getDB();
                            $rpt = $dbR->query("
                                SELECT TO_CHAR(data_ven, 'YYYY-MM') as mes,
                                    COUNT(*) as total,
                                    SUM(CASE WHEN status_os='A' THEN 1 ELSE 0 END) as abertas,
                                    SUM(CASE WHEN status_os='F' THEN 1 ELSE 0 END) as faturadas,
                                    SUM(CASE WHEN status_os='C' THEN 1 ELSE 0 END) as canceladas,
                                    SUM(COALESCE(total_produtos,0)) as tot_prod,
                                    SUM(COALESCE(total_servicos,0)) as tot_serv,
                                    SUM(COALESCE(total_geral,0)) as tot_geral
                                FROM vendas WHERE tenant_id = {$tenantId} AND data_ven >= CURRENT_DATE - INTERVAL '12 months'
                                GROUP BY TO_CHAR(data_ven, 'YYYY-MM')
                                ORDER BY mes DESC
                            ");
                            foreach ($rpt->fetchAll() as $m):
                                $mesLabel = date('M/Y', strtotime($m['mes'].'-01'));
                        ?>
                            <tr>
                                <td><strong><?= $mesLabel ?></strong></td>
                                <td><?= number_format((int)$m['abertas']) ?></td>
                                <td><span style="color:#10b981;font-weight:600;"><?= number_format((int)$m['faturadas']) ?></span></td>
                                <td><span style="color:#ef4444;"><?= number_format((int)$m['canceladas']) ?></span></td>
                                <td>R$ <?= number_format((float)$m['tot_prod'], 2, ',', '.') ?></td>
                                <td>R$ <?= number_format((float)$m['tot_serv'], 2, ',', '.') ?></td>
                                <td><strong style="color:#60a5fa;">R$ <?= number_format((float)$m['tot_geral'], 2, ',', '.') ?></strong></td>
                            </tr>
                        <?php endforeach; } catch(Exception $e) {} ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab: Mecânicos -->
            <div class="report-panel" id="tab-mecanicos">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Mecânico</th><th>OS Atendidas</th><th>Total Serviços</th><th>Ticket Médio</th></tr></thead>
                        <tbody>
                        <?php
                        try {
                            $dbR = getDB();
                            $rptMec = $dbR->query("
                                SELECT s.tecnico_nome, COUNT(DISTINCT s.cod_ven) as total_os, SUM(s.total) as tot_serv, 
                                    CASE WHEN COUNT(DISTINCT s.cod_ven)>0 THEN SUM(s.total)/COUNT(DISTINCT s.cod_ven) ELSE 0 END as ticket_medio
                                FROM servicos_venda s WHERE s.tenant_id = {$tenantId} AND s.tecnico_nome IS NOT NULL AND s.tecnico_nome != ''
                                GROUP BY s.tecnico_nome ORDER BY tot_serv DESC LIMIT 20
                            ");
                            foreach ($rptMec->fetchAll() as $mc):
                        ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($mc['tecnico_nome']) ?></strong></td>
                                <td><?= number_format((int)$mc['total_os']) ?></td>
                                <td style="color:#10b981;font-weight:600;">R$ <?= number_format((float)$mc['tot_serv'], 2, ',', '.') ?></td>
                                <td>R$ <?= number_format((float)$mc['ticket_medio'], 2, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; } catch(Exception $e) {} ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab: Peças -->
            <div class="report-panel" id="tab-pecas">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Peça</th><th>Qtd Vendida</th><th>Valor Unitário Médio</th><th>Total Vendido</th></tr></thead>
                        <tbody>
                        <?php
                        try {
                            $dbR = getDB();
                            $rptPecas = $dbR->query("
                                SELECT i.descricao, SUM(i.quant) as qtd, 
                                    CASE WHEN SUM(i.quant)>0 THEN SUM(i.valor*i.quant)/SUM(i.quant) ELSE 0 END as preco_medio,
                                    SUM(i.valor * i.quant) as total
                                FROM itens_venda i WHERE i.tenant_id = {$tenantId} AND (i.cancelado IS NULL OR i.cancelado = 0)
                                GROUP BY i.descricao ORDER BY total DESC LIMIT 30
                            ");
                            foreach ($rptPecas->fetchAll() as $pc):
                        ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($pc['descricao']) ?></strong></td>
                                <td><?= number_format((float)$pc['qtd'], 0, ',', '.') ?></td>
                                <td>R$ <?= number_format((float)$pc['preco_medio'], 2, ',', '.') ?></td>
                                <td style="color:#10b981;font-weight:600;">R$ <?= number_format((float)$pc['total'], 2, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; } catch(Exception $e) {} ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab: Clientes -->
            <div class="report-panel" id="tab-clientes">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Cliente</th><th>OS</th><th>Total Gasto</th><th>Última Visita</th></tr></thead>
                        <tbody>
                        <?php
                        try {
                            $dbR = getDB();
                            $rptCli = $dbR->query("
                                SELECT cliente_nome, COUNT(*) as total_os, SUM(COALESCE(total_geral,0)) as total_gasto, MAX(data_ven) as ultima_visita
                                FROM vendas WHERE tenant_id = {$tenantId} AND cliente_nome IS NOT NULL AND cliente_nome != ''
                                GROUP BY cliente_nome ORDER BY total_gasto DESC LIMIT 30
                            ");
                            foreach ($rptCli->fetchAll() as $cl):
                        ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($cl['cliente_nome']) ?></strong></td>
                                <td><?= number_format((int)$cl['total_os']) ?></td>
                                <td style="color:#10b981;font-weight:600;">R$ <?= number_format((float)$cl['total_gasto'], 2, ',', '.') ?></td>
                                <td><?= $cl['ultima_visita'] ? date('d/m/Y', strtotime($cl['ultima_visita'])) : '—' ?></td>
                            </tr>
                        <?php endforeach; } catch(Exception $e) {} ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab: Faturamento -->
            <div class="report-panel" id="tab-faturamento">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Período</th><th>Peças</th><th>Serviços</th><th>Descontos</th><th>Total Bruto</th></tr></thead>
                        <tbody>
                        <?php
                        try {
                            $dbR = getDB();
                            $rptFat = $dbR->query("
                                SELECT TO_CHAR(data_ven, 'YYYY-MM') as mes,
                                    SUM(COALESCE(total_produtos,0)) as tot_prod,
                                    SUM(COALESCE(total_servicos,0)) as tot_serv,
                                    SUM(COALESCE(total_geral,0)) - SUM(COALESCE(total_produtos,0)) - SUM(COALESCE(total_servicos,0)) as descontos,
                                    SUM(COALESCE(total_geral,0)) as tot_geral
                                FROM vendas WHERE tenant_id = {$tenantId} AND status_os = 'F' AND data_ven >= CURRENT_DATE - INTERVAL '12 months'
                                GROUP BY TO_CHAR(data_ven, 'YYYY-MM') ORDER BY mes DESC
                            ");
                            $grandTotal = 0;
                            foreach ($rptFat->fetchAll() as $f):
                                $grandTotal += (float)$f['tot_geral'];
                                $mesLabel = date('M/Y', strtotime($f['mes'].'-01'));
                        ?>
                            <tr>
                                <td><strong><?= $mesLabel ?></strong></td>
                                <td>R$ <?= number_format((float)$f['tot_prod'], 2, ',', '.') ?></td>
                                <td>R$ <?= number_format((float)$f['tot_serv'], 2, ',', '.') ?></td>
                                <td style="color:<?= (float)$f['descontos'] < 0 ? '#ef4444' : 'var(--text-muted)' ?>;">R$ <?= number_format((float)$f['descontos'], 2, ',', '.') ?></td>
                                <td><strong style="color:#60a5fa;">R$ <?= number_format((float)$f['tot_geral'], 2, ',', '.') ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="border-top:2px solid var(--border);background:rgba(59,130,246,0.05);">
                            <td><strong style="color:#60a5fa;">TOTAL</strong></td>
                            <td colspan="3"></td>
                            <td><strong style="color:#60a5fa;font-size:15px;">R$ <?= number_format($grandTotal, 2, ',', '.') ?></strong></td>
                        </tr>
                        <?php } catch(Exception $e) {} ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <style>
    .report-tab{padding:12px 18px;background:none;border:none;border-bottom:2px solid transparent;color:var(--text-muted);font-family:inherit;font-size:13px;font-weight:600;cursor:pointer;transition:all 0.2s;white-space:nowrap;}
    .report-tab:hover{color:var(--text);background:rgba(255,255,255,0.03);}
    .report-tab.active{color:#60a5fa;border-bottom-color:#3b82f6;}
    .report-panel{display:none;padding:0;}
    .report-panel.active{display:block;}
    @media print{
        .sidebar,.topbar,.report-tab,.card-header button{display:none!important;}
        .content{margin:0!important;padding:0!important;}
        .report-panel{display:block!important;page-break-after:always;}
        body{background:#fff!important;color:#000!important;}
        .card{border:1px solid #ddd!important;box-shadow:none!important;background:#fff!important;}
        .data-table th{background:#f0f0f0!important;color:#000!important;}
        .data-table td{color:#333!important;border-color:#ddd!important;}
    }
    </style>
    <script>
    function switchReportTab(btn, tabId) {
        document.querySelectorAll('.report-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.report-panel').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById(tabId).classList.add('active');
    }
    function printReport() {
        window.print();
    }
    function exportCSV() {
        const panel = document.querySelector('.report-panel.active');
        const table = panel?.querySelector('table');
        if (!table) return alert('Nenhuma tabela encontrada');
        let csv = '';
        table.querySelectorAll('tr').forEach(row => {
            const cols = [];
            row.querySelectorAll('th, td').forEach(cell => {
                let txt = cell.innerText.replace(/"/g, '""').replace(/\s+/g, ' ').trim();
                cols.push('"' + txt + '"');
            });
            csv += cols.join(';') + '\n';
        });
        const blob = new Blob(['\ufeff' + csv], {type: 'text/csv;charset=utf-8;'});
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        const tabName = document.querySelector('.report-tab.active')?.textContent.trim() || 'relatorio';
        link.download = 'relatorio_' + tabName.replace(/[^a-zA-Z0-9]/g, '_') + '_' + new Date().toISOString().slice(0,10) + '.csv';
        link.click();
    }
    </script>
    <?php if ($isRestricted) ob_end_clean(); ?>

    <?php elseif ($page === 'os'): ?>

    <?php
    if (isset($_GET['id']) && intval($_GET['id']) > 0) {
        renderOsDetail(intval($_GET['id']), $tenant, $data['boxes']);
    } else {
        // ── Filtros ───────────────────────────────────────────
        $db2       = getDB();
        $tid       = $tenant['id'];
        $fBusca    = trim($_GET['busca'] ?? '');
        $fPlaca    = strtoupper(str_replace('-','', trim($_GET['placa'] ?? '')));
        $fIdent    = trim($_GET['identificador'] ?? '');
        // Padrão de status: 'Aberto' (A) a menos que o usuário tenha selecionado outro
        $fStatus   = isset($_GET['status_f']) ? trim($_GET['status_f']) : 'A';
        $nenhumFiltro = ($fBusca === '' && !isset($_GET['status_f']) && $fPlaca === '' && $fIdent === '' && !isset($_GET['de']) && !isset($_GET['ate']));
        $fDe  = $nenhumFiltro ? date('Y-m-d') : trim($_GET['de']  ?? '');
        $fAte = $nenhumFiltro ? date('Y-m-d') : trim($_GET['ate'] ?? '');


        $where  = ['v.tenant_id = ?'];
        $params = [$tid];

        if ($fBusca !== '') {
            $where[]  = "(v.cliente_nome ILIKE ? OR CAST(v.cod_ven AS TEXT) LIKE ?)";
            $params[] = '%' . $fBusca . '%';
            $params[] = '%' . $fBusca . '%';
        }
        if ($fPlaca !== '') {
            $where[]  = "UPPER(REPLACE(v.placa,'-','')) LIKE ?";
            $params[] = '%' . $fPlaca . '%';
        }
        if ($fIdent !== '') {
            $where[]  = "(v.veiculo ILIKE ? OR v.modelo ILIKE ?)";
            $params[] = '%' . $fIdent . '%';
            $params[] = '%' . $fIdent . '%';
        }
        if ($fStatus !== '') {
            $where[]  = "v.status_os = ?";
            $params[] = $fStatus;
        }
        $hasTextSearch = ($fBusca !== '' || $fPlaca !== '' || $fIdent !== '');
        if (!$hasTextSearch) {
            if ($fDe !== '') {
                $where[]  = "v.data_ven >= ?";
                $params[] = $fDe;
            }
            if ($fAte !== '') {
                $where[]  = "v.data_ven <= ?";
                $params[] = $fAte;
            }
        }
        
        $fPrio = trim($_GET['prio_f'] ?? '');
        if ($fPrio !== '') {
            if ($fPrio === 'normal') {
                $where[] = "(k.prioridade IS NULL OR k.prioridade = 'normal')";
            } else {
                $where[]  = "k.prioridade = ?";
                $params[] = $fPrio;
            }
        }

        $whereSQL = implode(' AND ', $where);
        // LEFT JOIN kanban para mostrar estágio atual do card
        $stmtOS = $db2->prepare("
            SELECT v.*, k.stage AS kanban_stage, k.prioridade AS kanban_prio, b.name AS box_nome, p.name AS prisma_nome,
                   c.phone AS cliente_telefone,
                   (SELECT COUNT(*) FROM os_messages WHERE tenant_id = v.tenant_id AND cod_ven = v.cod_ven) AS msg_count
            FROM vendas v
            LEFT JOIN kanban_cards k ON k.tenant_id = v.tenant_id AND k.cod_ven = v.cod_ven
            LEFT JOIN boxes b ON b.tenant_id = v.tenant_id AND b.id = v.box_id
            LEFT JOIN prismas p ON p.tenant_id = v.tenant_id AND p.id = v.prisma_id
            LEFT JOIN clientes c ON c.tenant_id = v.tenant_id AND c.cod_cli = v.cod_cli
            WHERE $whereSQL
            ORDER BY v.cod_ven DESC LIMIT 100
        ");
        $stmtOS->execute($params);
        $osList   = $stmtOS->fetchAll();

        $countStmt = $db2->prepare("SELECT COUNT(*) FROM vendas v LEFT JOIN kanban_cards k ON k.tenant_id = v.tenant_id AND k.cod_ven = v.cod_ven WHERE $whereSQL");
        $countStmt->execute($params);
        $totalCount = (int)$countStmt->fetchColumn();

        $kanbanLabels = [
            'entrada'=>'Entrada','diagnostico'=>'Diagnóstico','aprovado'=>'Aprovado',
            'execucao'=>'Em Execução','aguard_peca'=>'Aguard. Peça','pronto'=>'Pronto','entregue'=>'Entregue'
        ];
        $kanbanColors = [
            'entrada'=>'#64748b','diagnostico'=>'#3b82f6','aprovado'=>'#06b6d4',
            'execucao'=>'#f59e0b','aguard_peca'=>'#8b5cf6','pronto'=>'#10b981','entregue'=>'#34d399'
        ];

        // Fetch all boxes and prismas for the dropdowns
        $boxesStmt = $db2->prepare("SELECT id, name FROM boxes WHERE tenant_id = ? ORDER BY LENGTH(name) ASC, name ASC");
        $boxesStmt->execute([$tid]);
        $allBoxes = $boxesStmt->fetchAll();

        $prismasStmt = $db2->prepare("SELECT id, name FROM prismas WHERE tenant_id = ? ORDER BY LENGTH(name) ASC, name ASC");
        $prismasStmt->execute([$tid]);
        $allPrismas = $prismasStmt->fetchAll();

        $vendedoresStmt = $db2->prepare("SELECT cod_vend, name FROM vendedores WHERE tenant_id = ? AND status = 'S' ORDER BY name ASC");
        $vendedoresStmt->execute([$tid]);
        $allVendedores = $vendedoresStmt->fetchAll();

        // Inspeção Visual
        $allInspecaoItens = [];
        try {
            ensureInspecaoTables();
            seedDefaultInspecaoItems($tid);
            $stPad = $db2->prepare("SELECT * FROM inspecao_itens_padrao WHERE tenant_id=? AND ativo=true ORDER BY categoria, ordem, id");
            $stPad->execute([$tid]);
            foreach ($stPad->fetchAll() as $row) {
                $allInspecaoItens[$row['categoria']][] = $row;
            }
        } catch (Exception $e) {}
    ?>
    <style>
    .filter-bar{background:var(--bg-card);border:1px solid var(--border);border-radius:16px;padding:20px 24px;margin-bottom:20px;}
    .filter-bar form{display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;}
    .filter-group{display:flex;flex-direction:column;gap:5px;flex:1;min-width:130px;}
    .filter-group label{font-size:11px;font-weight:600;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;}
    .filter-group input,.filter-group select{background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:10px;color:#e2e8f0;font-family:inherit;font-size:13px;padding:9px 12px;outline:none;transition:all .2s;}
    .filter-group input:focus,.filter-group select:focus{border-color:#3b82f6;background:rgba(59,130,246,.07);}
    .filter-group select option{background:#1e293b;}
    .btn-filter{padding:9px 20px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:none;border-radius:10px;color:#fff;font-family:inherit;font-size:13px;font-weight:700;cursor:pointer;white-space:nowrap;transition:all .15s;}
    .btn-filter:hover{transform:translateY(-1px);box-shadow:0 4px 14px rgba(59,130,246,.35);}
    .btn-clear{padding:9px 16px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:10px;color:#94a3b8;font-family:inherit;font-size:13px;cursor:pointer;white-space:nowrap;transition:all .15s;}
    .btn-clear:hover{background:rgba(255,255,255,.1);color:#e2e8f0;}
    .results-info{font-size:12px;color:#64748b;margin-bottom:12px;}
    .results-info strong{color:#e2e8f0;}
    </style>

    <!-- FILTROS -->
    <div class="filter-bar">
        <form method="GET" action="/">
            <input type="hidden" name="page" value="os">
            <div class="filter-group" style="flex:2;min-width:200px;">
                <label>🔍 Buscar (cliente / #OS)</label>
                <input type="text" name="busca" placeholder="Nome do cliente ou número da OS..." value="<?= htmlspecialchars($fBusca) ?>">
            </div>
            <div class="filter-group">
                <label>🚗 Placa</label>
                <input type="text" name="placa" placeholder="ABC1D23" value="<?= htmlspecialchars($_GET['placa'] ?? '') ?>" maxlength="10">
            </div>
            <div class="filter-group">
                <label>🏷️ Identificador</label>
                <input type="text" name="identificador" placeholder="Modelo/Veículo..." value="<?= htmlspecialchars($fIdent) ?>">
            </div>
            <div class="filter-group">
                <label>📊 Status</label>
                <select name="status_f">
                    <option value="" <?= (isset($_GET['status_f']) && $_GET['status_f']==='') ? 'selected' : '' ?>>Todos</option>
                    <option value="A" <?= $fStatus==='A'?'selected':'' ?>>Em Aberto</option>
                    <option value="F" <?= $fStatus==='F'?'selected':'' ?>>Faturado</option>
                    <option value="C" <?= $fStatus==='C'?'selected':'' ?>>Cancelado</option>
                    <option value="D" <?= $fStatus==='D'?'selected':'' ?>>Diferido</option>
                    <option value="U" <?= $fStatus==='U'?'selected':'' ?>>Em Uso</option>
                </select>
            </div>
            <div class="filter-group">
                <label>🔥 Prioridade</label>
                <select name="prio_f">
                    <option value="">Todas</option>
                    <option value="normal" <?= ($fPrio??'')==='normal'?'selected':'' ?>>Normal</option>
                    <option value="media" <?= ($fPrio??'')==='media'?'selected':'' ?>>Média</option>
                    <option value="alta" <?= ($fPrio??'')==='alta'?'selected':'' ?>>Alta</option>
                </select>
            </div>
            <div class="filter-group">
                <label>📅 De</label>
                <input type="date" name="de" value="<?= htmlspecialchars($fDe) ?>">
            </div>
            <div class="filter-group">
                <label>📅 Até</label>
                <input type="date" name="ate" value="<?= htmlspecialchars($fAte) ?>">
            </div>
            <button type="submit" class="btn-filter">Filtrar</button>
            <a href="/?page=os" class="btn-clear">Limpar</a>
        </form>
    </div>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div style="background:rgba(16,185,129,0.12); border:1px solid #10b981; color:#10b981; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:14px; font-weight:600;">
            <?= htmlspecialchars($_SESSION['success_message']) ?>
        </div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
        <div style="background:rgba(239,68,68,0.12); border:1px solid #ef4444; color:#ef4444; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:14px; font-weight:600;">
            <?= htmlspecialchars($_SESSION['error_message']) ?>
        </div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>

    <!-- TABELA -->
    <div class="card" style="margin-bottom:0;">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:8px;">
                <div class="card-title">📋 Ordens de Serviço</div>
                <span class="card-badge blue">
                    <?= $totalCount > 100 ? 'Mostrando 100 de ' . number_format($totalCount,0,',','.') : number_format($totalCount,0,',','.') . ' resultado' . ($totalCount !== 1 ? 's' : '') ?>
                </span>
            </div>
            <button onclick="openNewOsModal()" class="btn-filter" style="background:linear-gradient(135deg,#10b981,#059669); padding:8px 16px; font-size:12px; display:inline-flex; align-items:center; gap:6px; border:none; border-radius:10px; color:#fff; font-weight:700; cursor:pointer;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Nova OS (Web)
            </button>
        </div>
        <?php if (empty($osList)): ?>
        <div style="text-align:center;padding:48px;color:#64748b;">
            <div style="font-size:48px;margin-bottom:12px;">🔍</div>
            <p>Nenhuma OS encontrada com os filtros selecionados.</p>
            <a href="/?page=os" style="color:#60a5fa;font-size:13px;margin-top:8px;display:inline-block;">Limpar filtros</a>
        </div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#OS</th>
                        <th>Cliente</th>
                        <th>Identificador</th>
                        <th>Placa</th>
                        <th>Prisma</th>
                        <th>Box</th>
                        <th>Kanban</th>
                        <th>Prioridade</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Defeito / Obs</th>
                        <th>Data</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($osList as $os2):
                    $sC2 = strtoupper(trim((string)($os2['status_os'] ?? '')));
                    if ($sC2 === 'A')      { $sCl2 = 'badge-orange'; $sLb2 = 'Em Aberto'; }
                    elseif ($sC2 === 'F')  { $sCl2 = 'badge-green';  $sLb2 = 'Faturado'; }
                    elseif ($sC2 === 'C')  { $sCl2 = 'badge-red';    $sLb2 = 'Cancelado'; }
                    elseif ($sC2 === 'D')  { $sCl2 = 'badge-blue';   $sLb2 = 'Diferido'; }
                    elseif ($sC2 === 'U')  { $sCl2 = 'badge-gray';   $sLb2 = 'Em Uso'; }
                    else                   { $sCl2 = 'badge-gray';   $sLb2 = $sC2 ?: '—'; }

                    // Deduplicar veículo: mostrar só os_identificador ou equip sem repetição
                    $vRaw   = trim($os2['veiculo'] ?? '');
                    $mRaw   = trim($os2['modelo']  ?? '');
                    $vIdent = $vRaw ?: $mRaw;
                    // Se modelo é igual a veículo, mostra só um
                    if ($mRaw && strtolower($mRaw) !== strtolower($vRaw)) {
                        $vIdent = $vRaw ? $vRaw . ' ' . $mRaw : $mRaw;
                    }
                    // Kanban
                    $kbStage = $os2['kanban_stage'] ?? null;
                    $kbLabel = $kbStage ? ($kanbanLabels[$kbStage] ?? $kbStage) : null;
                    $kbColor = $kbStage ? ($kanbanColors[$kbStage] ?? '#64748b') : null;
                    
                    // Priority
                    $osPrio = $os2['kanban_prio'] ?: 'normal';
                    $pC = $osPrio === 'alta' ? '#ef4444' : ($osPrio === 'media' ? '#f59e0b' : '#3b82f6');
                    
                    // Defeito / obs
                    $defeito = trim($os2['defeito'] ?? $os2['obs'] ?? '');
                ?>
                <tr style="cursor:pointer" onclick="window.location.href='/?page=os&id=<?= intval($os2['cod_ven']) ?>'">
                    <td><a href="/?page=os&id=<?= intval($os2['cod_ven']) ?>" style="color:#60a5fa;font-weight:700;">#<?= htmlspecialchars($os2['cod_ven']) ?></a></td>
                    <td><?= htmlspecialchars($os2['cliente_nome'] ?? '—') ?></td>
                    <td style="max-width:140px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($vIdent ?: '—') ?></td>
                    <td><span class="placa-code"><?= htmlspecialchars($os2['placa'] ?? '—') ?></span></td>
                    <td>
                        <select class="quick-select" onclick="event.stopPropagation()" onchange="quickUpdateOS(<?= intval($os2['cod_ven']) ?>, 'prisma', this.value)" style="color: <?= !empty($os2['prisma_id']) ? '#ef4444' : 'inherit' ?>; border-color: <?= !empty($os2['prisma_id']) ? 'rgba(239,68,68,0.4)' : 'rgba(255,255,255,0.1)' ?>;">
                            <option value="">—</option>
                            <?php foreach ($allPrismas as $pr): ?>
                                <option value="<?= $pr['id'] ?>" <?= (($os2['prisma_id'] ?? '') == $pr['id']) ? 'selected' : '' ?>><?= htmlspecialchars($pr['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <select class="quick-select" onclick="event.stopPropagation()" onchange="quickUpdateOS(<?= intval($os2['cod_ven']) ?>, 'box', this.value)" style="color: <?= !empty($os2['box_id']) ? '#3b82f6' : 'inherit' ?>; border-color: <?= !empty($os2['box_id']) ? 'rgba(59,130,246,0.4)' : 'rgba(255,255,255,0.1)' ?>;">
                            <option value="">—</option>
                            <?php foreach ($allBoxes as $bx): ?>
                                <option value="<?= $bx['id'] ?>" <?= (($os2['box_id'] ?? '') == $bx['id']) ? 'selected' : '' ?>><?= htmlspecialchars($bx['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <select class="quick-select" onclick="event.stopPropagation()" onchange="quickUpdateOS(<?= intval($os2['cod_ven']) ?>, 'kanban', this.value)" style="color: <?= $kbColor ?: '#f1f5f9' ?>; border-color: <?= $kbColor ? $kbColor.'55' : 'rgba(255,255,255,0.1)' ?>;">
                            <option value="">—</option>
                            <?php foreach ($kanbanLabels as $k => $lbl): ?>
                                <option value="<?= $k ?>" <?= ($kbStage === $k) ? 'selected' : '' ?>><?= htmlspecialchars($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <select class="quick-select" onclick="event.stopPropagation()" onchange="quickUpdateOS(<?= intval($os2['cod_ven']) ?>, 'priority', this.value)" style="color: <?= $pC ?>; border-color: <?= $pC ?>55; font-weight:700;">
                            <option value="normal" <?= $osPrio==='normal'?'selected':'' ?>>Normal</option>
                            <option value="media" <?= $osPrio==='media'?'selected':'' ?>>Média</option>
                            <option value="alta" <?= $osPrio==='alta'?'selected':'' ?>>Alta</option>
                        </select>
                    </td>
                    <td><strong>R$ <?= number_format((float)($os2['total_geral'] ?? 0), 2, ',', '.') ?></strong></td>
                    <td><span class="badge <?= $sCl2 ?>"><?= $sLb2 ?></span></td>
            <td style="max-width:180px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:#94a3b8;font-size:12px;">
                        <?php if (mb_strlen($defeito) > 40): ?>
                            <span style="border-bottom:1px dashed #64748b;cursor:help;" onclick="showTextModal(`<?= htmlspecialchars($defeito, ENT_QUOTES) ?>`); event.stopPropagation();">
                                <?= htmlspecialchars(mb_substr($defeito, 0, 40)) ?>…
                            </span>
                        <?php else: ?>
                            <?= htmlspecialchars($defeito) ?>
                        <?php endif; ?>
                    </td>
                    <td><?= $os2['data_ven'] ? date('d/m/Y', strtotime($os2['data_ven'])) : '—' ?></td>
                    <td onclick="event.stopPropagation()">
                        <div style="display:flex;align-items:center;gap:6px;">
                            <!-- Editar botão -->
                            <a href="/?page=os&id=<?= intval($os2['cod_ven']) ?>" class="btn-action-edit" title="Editar OS" style="background:rgba(59,130,246,0.1);color:#60a5fa;border:1px solid rgba(59,130,246,0.2);padding:6px;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;transition:all 0.15s;font-size:12px;" onmouseover="this.style.background='rgba(59,130,246,0.2)'" onmouseout="this.style.background='rgba(59,130,246,0.1)'">✏️</a>
                            
                            <!-- Histórico do Veículo botão -->
                            <?php if (!empty($os2['placa'])): ?>
                            <button type="button" onclick="showVehicleHistory('<?= htmlspecialchars(trim($os2['placa'])) ?>')" class="btn-action-history-plate" title="Histórico do Veículo (Placa)" style="background:rgba(245,158,11,0.1);color:#fbbf24;border:1px solid rgba(245,158,11,0.2);padding:6px;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:all 0.15s;font-size:12px;line-height:1;" onmouseover="this.style.background='rgba(245,158,11,0.2)'" onmouseout="this.style.background='rgba(245,158,11,0.1)'">🚗</button>
                            <?php endif; ?>

                            <!-- Histórico do Cliente botão -->
                            <?php if (!empty($os2['cod_cli'])): ?>
                            <button type="button" onclick="showClientHistory(<?= intval($os2['cod_cli']) ?>, '<?= htmlspecialchars(addslashes($os2['cliente_nome'])) ?>')" class="btn-action-history-client" title="Histórico do Cliente" style="background:rgba(167,139,250,0.1);color:#a78bfa;border:1px solid rgba(167,139,250,0.2);padding:6px;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:all 0.15s;font-size:12px;line-height:1;" onmouseover="this.style.background='rgba(167,139,250,0.2)'" onmouseout="this.style.background='rgba(167,139,250,0.1)'">👤</button>
                            <?php endif; ?>
                            
                            <!-- WhatsApp botão -->
                            <?php 
                            $phoneRaw = $os2['cliente_telefone'] ?? '';
                            $phoneClean = preg_replace('/[^0-9]/', '', $phoneRaw);
                            if (!empty($phoneClean)):
                                if (strlen($phoneClean) <= 11) {
                                    $phoneClean = '55' . $phoneClean;
                                }
                            ?>
                            <a href="https://api.whatsapp.com/send?phone=<?= $phoneClean ?>&text=Olá, tudo bem? Gostaria de falar sobre a sua OS #<?= $os2['cod_ven'] ?>" target="_blank" class="btn-action-wpp" title="Enviar WhatsApp" style="background:rgba(16,185,129,0.1);color:#34d399;border:1px solid rgba(16,185,129,0.2);padding:6px;border-radius:6px;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;transition:all 0.15s;line-height:1;" onmouseover="this.style.background='rgba(16,185,129,0.2)'" onmouseout="this.style.background='rgba(16,185,129,0.1)'">
                                <svg style="width:14px;height:14px;fill:currentColor;" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946C.06 5.348 5.397.01 12.008.01c3.202.001 6.212 1.246 8.477 3.513 2.262 2.268 3.507 5.28 3.505 8.484-.004 6.657-5.34 11.997-11.953 11.997-2.005-.001-3.973-.504-5.714-1.466L0 24zm6.59-4.846c1.66.986 3.288 1.488 4.957 1.49 5.485 0 9.948-4.469 9.951-9.954.001-2.657-1.02-5.155-2.877-7.017C16.862 1.81 14.369.783 11.725.782c-5.492 0-9.955 4.471-9.958 9.957-.001 1.9.501 3.584 1.488 5.176l-.978 3.57 3.659-.96c.003-.001.006 0 .009-.001zm13.167-7.147c-.274-.137-1.62-.8-1.872-.892-.254-.094-.44-.137-.625.137-.184.272-.713.89-.873 1.072-.16.183-.32.206-.594.069-.274-.137-1.157-.426-2.203-1.36-0.814-.726-1.363-1.622-1.523-1.896-.16-.274-.017-.422.12-.558.124-.122.274-.32.411-.48.137-.16.183-.274.274-.457.092-.183.046-.343-.023-.48-.069-.137-.625-1.509-.857-2.067-.226-.543-.454-.47-.625-.478-.162-.007-.347-.008-.532-.008-.185 0-.486.069-.74.343-.254.274-.972.951-.972 2.319s.995 2.686 1.132 2.869c.137.184 1.958 2.989 4.744 4.191.663.286 1.18.457 1.583.585.666.211 1.272.181 1.752.11.535-.079 1.62-.663 1.848-1.302.228-.64.228-1.189.16-1.302-.069-.115-.254-.184-.528-.32z"/></svg>
                            </a>
                            <?php endif; ?>
                            
                            <!-- Indicador de Interação -->
                            <?php if (intval($os2['msg_count'] ?? 0) > 0): ?>
                            <span title="Mensagens de interação" style="background:rgba(59,130,246,0.15);color:#60a5fa;border:1px solid rgba(59,130,246,0.25);padding:4px 8px;border-radius:12px;font-size:11px;font-weight:700;display:inline-flex;align-items:center;gap:4px;">
                                💬 <?= intval($os2['msg_count']) ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalCount > 100): ?>
        <div style="text-align:center;padding:16px;color:#64748b;font-size:12px;">
            ⚠️ Mostrando os 100 resultados mais recentes. Use os filtros para refinar a busca.
        </div>
        <?php endif; ?>
        <?php endif; ?>

        <!-- Text Modal -->
        <div id="textModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);z-index:9999;align-items:center;justify-content:center;">
            <div style="background:#1e293b;padding:24px;border-radius:12px;max-width:500px;width:90%;border:1px solid #334155;box-shadow:0 10px 25px rgba(0,0,0,0.5);">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                    <h3 style="margin:0;color:#f8fafc;font-size:16px;">Defeito / Observação</h3>
                    <button onclick="document.getElementById('textModal').style.display='none'" style="background:none;border:none;color:#94a3b8;font-size:24px;cursor:pointer;line-height:1;">&times;</button>
                </div>
                <div id="textModalContent" style="color:#cbd5e1;font-size:14px;line-height:1.6;white-space:pre-wrap;max-height:60vh;overflow-y:auto;"></div>
            </div>
        </div>
        
        <script>
        function showTextModal(text) {
            document.getElementById('textModalContent').textContent = text;
            document.getElementById('textModal').style.display = 'flex';
        }
        function quickUpdateOS(cod_ven, type, value) {
            fetch('/api/os/quick-update', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ cod_ven, type, value })
            }).then(r => r.json()).then(data => {
                if(data.error) alert(data.error);
                if (type === 'kanban' || type === 'box' || type === 'prisma') {
                    window.location.reload();
                }
            }).catch(e => {
                console.error(e);
                alert('Erro ao atualizar.');
            });
        }
        </script>

        <!-- Modal: Nova OS (Web) -->
        <div id="newOsModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);z-index:9999;align-items:center;justify-content:center;">
            <div style="background:#1e293b;padding:28px;border-radius:16px;max-width:650px;width:95%;max-height:90vh;overflow-y:auto;border:1px solid #334155;box-shadow:0 15px 35px rgba(0,0,0,0.6); position:relative;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;border-bottom:1px solid rgba(255,255,255,0.08);padding-bottom:12px;">
                    <h3 style="margin:0;color:#f8fafc;font-size:18px;display:flex;align-items:center;gap:8px;">
                        🔧 Abertura de OS (Entrada Rápida)
                    </h3>
                    <button onclick="closeNewOsModal()" style="background:none;border:none;color:#94a3b8;font-size:24px;cursor:pointer;line-height:1;">&times;</button>
                </div>

                <!-- Progress Indicators -->
                <div style="display:flex; justify-content:space-between; margin-bottom:24px; position:relative;">
                    <div style="position:absolute; top:50%; left:0; right:0; height:2px; background:#334155; transform:translateY(-50%); z-index:1;"></div>
                    <div id="step-indicator-1" style="width:32px; height:32px; border-radius:50%; background:#3b82f6; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700; z-index:2; border:3px solid #1e293b; font-size:14px; transition:all 0.3s;">1</div>
                    <div id="step-indicator-2" style="width:32px; height:32px; border-radius:50%; background:#1e293b; color:#94a3b8; display:flex; align-items:center; justify-content:center; font-weight:700; z-index:2; border:3px solid #334155; font-size:14px; transition:all 0.3s;">2</div>
                    <div id="step-indicator-3" style="width:32px; height:32px; border-radius:50%; background:#1e293b; color:#94a3b8; display:flex; align-items:center; justify-content:center; font-weight:700; z-index:2; border:3px solid #334155; font-size:14px; transition:all 0.3s;">3</div>
                </div>
                <div style="display:flex; justify-content:space-between; margin-top:-16px; margin-bottom:24px; font-size:11px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.5px; padding:0 4px;">
                    <span>Cadastro</span>
                    <span>Inspeção Visual</span>
                    <span>Fotos Entrada</span>
                </div>
                
                <form id="formNewOs" method="POST" action="/" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:16px;">
                    <input type="hidden" name="action" value="create_web_os">
                    <input type="hidden" name="cod_cli" id="new_os_cod_cli" value="">

                    <!-- STEP 1: CADASTRO -->
                    <div id="new_os_step_1" style="display:flex; flex-direction:column; gap:16px;">
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div>
                                <label style="display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;text-transform:uppercase;">Placa *</label>
                                <div style="position:relative; display:flex; align-items:center;">
                                    <input type="text" name="placa" id="new_os_placa" placeholder="ABC1D23" required style="width:100%;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;padding:10px 40px 10px 12px;outline:none;font-size:14px;text-transform:uppercase;">
                                    <button type="button" onclick="document.getElementById('new_os_placa_file').click()" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; font-size:16px; padding:0; display:flex; align-items:center; justify-content:center; color:#60a5fa;" title="Bater foto da placa">
                                        📷
                                    </button>
                                    <input type="file" id="new_os_placa_file" accept="image/*" capture="environment" style="display:none;" onchange="scanLicensePlate(this)">
                                </div>
                            </div>
                            <div>
                                <label style="display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;text-transform:uppercase;">KM</label>
                                <input type="number" name="km" placeholder="Ex: 52000" style="width:100%;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;padding:10px 12px;outline:none;font-size:14px;">
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div>
                                <label style="display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;text-transform:uppercase;">Marca/Fabricante *</label>
                                <input type="text" name="veiculo" id="new_os_veiculo" placeholder="Ex: Honda" required style="width:100%;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;padding:10px 12px;outline:none;font-size:14px;">
                            </div>
                            <div>
                                <label style="display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;text-transform:uppercase;">Modelo</label>
                                <input type="text" name="modelo" id="new_os_modelo" placeholder="Ex: Civic Sedan" style="width:100%;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;padding:10px 12px;outline:none;font-size:14px;">
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div>
                                <label style="display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;text-transform:uppercase;">Motor</label>
                                <input type="text" name="motor" id="new_os_motor" placeholder="Ex: 1.3 Turbo" style="width:100%;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;padding:10px 12px;outline:none;font-size:14px;">
                            </div>
                            <div>
                                <label style="display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;text-transform:uppercase;">Chassi</label>
                                <input type="text" name="chassi" id="new_os_chassi" placeholder="Ex: 9886..." style="width:100%;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;padding:10px 12px;outline:none;font-size:14px;">
                            </div>
                        </div>

                        <div style="position:relative;">
                            <label style="display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;text-transform:uppercase;">Cliente * <span style="color:#34d399; font-size:11px; font-weight:500; text-transform:none; float:right; background:rgba(16,185,129,0.1); padding:2px 8px; border-radius:12px; border:1px solid rgba(16,185,129,0.2);">✨ Digite o nome completo para cadastrar</span></label>
                            <input type="text" name="cliente_nome" id="new_os_cliente_nome" placeholder="Digite para buscar ou digite o nome completo para cadastrar..." required autocomplete="off" style="width:100%;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;padding:10px 12px;outline:none;font-size:14px;text-transform:uppercase;" oninput="this.value = this.value.toUpperCase()">
                            <div id="clientAutocompleteDropdown" style="display:none; position:absolute; top:70px; left:0; width:100%; background:#1e293b; border:1px solid #334155; border-radius:10px; box-shadow:0 8px 16px rgba(0,0,0,0.5); z-index:10000; max-height:200px; overflow-y:auto;"></div>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div>
                                <label style="display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;text-transform:uppercase;">Telefone / WhatsApp</label>
                                <input type="text" name="cliente_telefone" id="new_os_cliente_telefone" placeholder="(00) 90000-0000" style="width:100%;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;padding:10px 12px;outline:none;font-size:14px;">
                            </div>
                            <div>
                                <label style="display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;text-transform:uppercase;">Data de Nascimento</label>
                                <input type="date" name="birth_date" id="new_os_birth_date" style="width:100%;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;padding:10px 12px;outline:none;font-size:14px;color-scheme:dark;">
                            </div>
                        </div>

                        <div>
                            <label style="display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;text-transform:uppercase;">Defeito Relatado / Observações</label>
                            <textarea name="defeito" id="new_os_defeito" placeholder="Descreva os sintomas ou serviços solicitados..." rows="3" style="width:100%;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;padding:10px 12px;outline:none;font-size:14px;font-family:inherit;resize:vertical;"></textarea>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div>
                                <label style="display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;text-transform:uppercase;">Box Inicial (Opcional)</label>
                                <select name="box_id" id="new_os_box_id" onchange="if(this.value) document.getElementById('new_os_prisma_id').value = '';" style="width:100%;background:#1e293b;border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;padding:10px 12px;outline:none;font-size:14px;font-family:inherit;">
                                    <option value="">Nenhum</option>
                                    <?php foreach ($allBoxes as $bx): ?>
                                        <option value="<?= $bx['id'] ?>"><?= htmlspecialchars($bx['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label style="display:block;font-size:12px;font-weight:600;color:#ef4444;margin-bottom:6px;text-transform:uppercase;">Prisma Inicial (Opcional)</label>
                                <select name="prisma_id" id="new_os_prisma_id" onchange="if(this.value) document.getElementById('new_os_box_id').value = '';" style="width:100%;background:#1e293b;border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;padding:10px 12px;outline:none;font-size:14px;font-family:inherit;">
                                    <option value="">Nenhum</option>
                                    <?php foreach ($allPrismas as $pr): ?>
                                        <option value="<?= $pr['id'] ?>"><?= htmlspecialchars($pr['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div>
                                <label style="display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;text-transform:uppercase;">Vendedor / Consultor *</label>
                                <select name="cod_vend" id="new_os_cod_vend" required style="width:100%;background:#1e293b;border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;padding:10px 12px;outline:none;font-size:14px;font-family:inherit;">
                                    <option value="">Selecione...</option>
                                    <?php if (empty($allVendedores)): ?>
                                        <option value="1">VENDAS (Padrão)</option>
                                    <?php else: ?>
                                        <?php foreach ($allVendedores as $vd): ?>
                                            <option value="<?= $vd['cod_vend'] ?>" <?= (isset($_SESSION['user_cod_vend']) && $_SESSION['user_cod_vend'] == $vd['cod_vend']) ? 'selected' : '' ?>><?= htmlspecialchars($vd['name']) ?></option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div>
                                <label style="display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;text-transform:uppercase;">Previsão de Entrega *</label>
                                <input type="date" name="data_entrega" id="new_os_data_entrega" style="width:100%;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#fff;padding:10px 12px;outline:none;font-size:14px;color-scheme:dark;" required>
                            </div>
                        </div>

                        <div id="new_os_alert" style="display:none; padding:10px 12px; border-radius:10px; font-size:13px; font-weight:600;"></div>

                        <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:8px;">
                            <button type="button" onclick="closeNewOsModal()" class="btn-clear" style="padding:10px 20px;">Cancelar</button>
                            <button type="button" onclick="goToStep(2)" class="btn-filter" style="padding:10px 24px;">Próximo Passo</button>
                        </div>
                    </div>

                    <!-- STEP 2: INSPEÇÃO VISUAL -->
                    <div id="new_os_step_2" style="display:none; flex-direction:column; gap:16px;">
                        <div style="font-weight:700; color:#f8fafc; font-size:14px; margin-bottom:4px; text-transform:uppercase; letter-spacing:0.5px;">🔍 Inspeção Visual</div>
                        <div style="max-height:350px; overflow-y:auto; padding-right:4px; display:flex; flex-direction:column; gap:0;">
                            
                            <!-- Custom Visual Widgets Stack -->
                            <div class="dash-layout-grid-modal" style="display:flex; flex-direction:column; gap:16px; margin-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 20px;">
                                <!-- Dashboard warning lights -->
                                <div class="dash-panel" style="margin: 0; padding: 12px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.06); border-radius: 12px;">
                                    <div class="dash-panel-title" style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:10px;">⚠️ Lâmpadas de Alerta no Painel (Clique para acender/apagar):</div>
                                    <div class="dash-lights-grid" style="display:grid; grid-template-columns: repeat(5, 1fr); gap: 6px;">
                                        <?php
                                        $dashLights = $GLOBALS['dashLights'];
                                        foreach ($dashLights as $dl):
                                        ?>
                                            <div class="dash-light <?= $dl['class'] ?>" onclick="toggleStepDashLight(this, '<?= htmlspecialchars($dl['key']) ?>')" style="aspect-ratio: 1.25; border-radius: 8px; padding: 2px;">
                                                <?= $dl['icon'] ?>
                                                <span class="dash-light-label" style="font-size:7px; margin-top:2px;"><?= $dl['label'] ?></span>
                                            </div>
                                            <input type="hidden" name="inspecao[Painel||<?= htmlspecialchars($dl['key']) ?>][status]" value="ok" id="new_os_dash_light_<?= htmlspecialchars($dl['key']) ?>">
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <!-- Fuel Selection -->
                                <div class="dash-panel" style="margin: 0; padding: 12px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.06); border-radius: 12px; display:flex; flex-direction:column; justify-content:space-between;">
                                    <div class="dash-panel-title" style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:10px;">⛽ Nível de Combustível:</div>
                                    <div class="fuel-selector" style="border-radius:8px;">
                                        <?php
                                        $fuelOptions = [
                                            'reserva' => 'Reserva',
                                            '1/4' => '1/4',
                                            '1/2' => '1/2',
                                            '3/4' => '3/4',
                                            'cheio' => 'Cheio'
                                        ];
                                        foreach ($fuelOptions as $val => $lbl):
                                        ?>
                                            <div class="fuel-option" onclick="selectStepFuelLevel(this, '<?= $val ?>')" style="padding:8px 4px; font-size:11px;">
                                                <?= $lbl ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <input type="hidden" name="inspecao[Combustível||Nível][status]" value="" id="new_os_fuel_level">
                                </div>

                                <!-- Glass condition -->
                                <div class="dash-panel" style="margin: 0; padding: 12px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.06); border-radius: 12px;">
                                    <div class="dash-panel-title" style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:10px;">💎 Estado dos Vidros / Parabrisa:</div>
                                    <div class="glass-grid" style="display:grid; grid-template-columns: repeat(2, 1fr); gap: 8px;">
                                        <?php
                                        $glassItems = [
                                            'Parabrisa Dianteiro' => 'Parabrisa Dianteiro',
                                            'Vidro Traseiro' => 'Vidro Traseiro'
                                        ];
                                        foreach ($glassItems as $key => $label):
                                        ?>
                                            <div class="tire-card" style="padding:6px; border-radius:8px;">
                                                <div class="tire-title" style="font-size:9px; margin-bottom:4px;"><?= $label ?></div>
                                                <div class="tire-status-btns" style="gap:4px;">
                                                    <button type="button" class="tire-status-btn ok active" style="padding:4px 2px; font-size:9px;" onclick="setStepGlassStatus(this, '<?= htmlspecialchars($key) ?>', 'ok')">Bom</button>
                                                    <button type="button" class="tire-status-btn atencao" style="padding:4px 2px; font-size:9px;" onclick="setStepGlassStatus(this, '<?= htmlspecialchars($key) ?>', 'atencao')">Riscado</button>
                                                    <button type="button" class="tire-status-btn reprovado" style="padding:4px 2px; font-size:9px;" onclick="setStepGlassStatus(this, '<?= htmlspecialchars($key) ?>', 'reprovado')">Trincado</button>
                                                </div>
                                                <input type="hidden" name="inspecao[Vidros||<?= htmlspecialchars($key) ?>][status]" value="ok" id="new_os_glass_<?= htmlspecialchars(str_replace(' ', '_', $key)) ?>">
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <!-- Tires map layout -->
                                <div class="dash-panel" style="margin: 0; padding: 12px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.06); border-radius: 12px;">
                                    <div class="dash-panel-title" style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:10px;">🚗 Estado Geral dos Pneus:</div>
                                    <div class="tire-grid" style="display:grid; grid-template-columns: repeat(2, 1fr); gap: 8px;">
                                        <?php
                                        $tireItems = [
                                            'Dianteiro Esquerdo' => 'DE',
                                            'Dianteiro Direito' => 'DD',
                                            'Traseiro Esquerdo' => 'TE',
                                            'Traseiro Direito' => 'TD',
                                            'Estepe' => 'Estepe'
                                        ];
                                        foreach ($tireItems as $key => $label):
                                        ?>
                                            <div class="tire-card <?= $key === 'Estepe' ? 'estepe' : '' ?>" style="padding:6px; border-radius:8px;">
                                                <div class="tire-title" style="font-size:9px; margin-bottom:4px;"><?= $key === 'Estepe' ? 'Estepe / Reserva' : $key . ' (' . $label . ')' ?></div>
                                                <div class="tire-status-btns" style="gap:4px;">
                                                    <button type="button" class="tire-status-btn ok active" style="padding:4px 2px; font-size:9px;" onclick="setStepTireStatus(this, '<?= htmlspecialchars($key) ?>', 'ok')">Bom</button>
                                                    <button type="button" class="tire-status-btn atencao" style="padding:4px 2px; font-size:9px;" onclick="setStepTireStatus(this, '<?= htmlspecialchars($key) ?>', 'atencao')">Regular</button>
                                                    <button type="button" class="tire-status-btn reprovado" style="padding:4px 2px; font-size:9px;" onclick="setStepTireStatus(this, '<?= htmlspecialchars($key) ?>', 'reprovado')">Ruim</button>
                                                </div>
                                                <input type="hidden" name="inspecao[Pneus||<?= htmlspecialchars($key) ?>][status]" value="ok" id="new_os_tire_<?= htmlspecialchars(str_replace(' ', '_', $key)) ?>">
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Accordions Checklist -->
                            <?php if (!empty($allInspecaoItens)): ?>
                                <?php foreach ($allInspecaoItens as $catName => $items): ?>
                                    <div class="insp-accordion">
                                        <button type="button" class="insp-acc-header" onclick="this.parentElement.classList.toggle('open')">
                                            <span class="insp-acc-arrow">▶</span>
                                            <span class="insp-acc-title"><?= htmlspecialchars($catName) ?></span>
                                            <span class="insp-acc-count"><?= count($items) ?> itens</span>
                                        </button>
                                        <div class="insp-acc-body">
                                            <?php foreach ($items as $itm): 
                                                $key = $catName.'||'.$itm['item'];
                                            ?>
                                                <div class="insp-item">
                                                    <div class="insp-item-name"><?= htmlspecialchars($itm['item']) ?></div>
                                                    <div class="insp-item-btns">
                                                        <button type="button" class="insp-btn ok active" onclick="setStepInspecao(this, 'ok')" title="OK">✓</button>
                                                        <button type="button" class="insp-btn atencao" onclick="setStepInspecao(this, 'atencao')" title="Atenção">⚠</button>
                                                        <button type="button" class="insp-btn reprovado" onclick="setStepInspecao(this, 'reprovado')" title="Reprovado">✕</button>
                                                        <button type="button" class="insp-btn obs-btn" onclick="toggleStepInspObs(this)" title="Observação">💬</button>
                                                    </div>
                                                    <input type="hidden" name="inspecao[<?= htmlspecialchars($key) ?>][status]" value="ok" class="insp-status-input">
                                                    <div class="insp-obs-area" style="display:none; width:100%; margin-top:4px;">
                                                        <input type="text" name="inspecao[<?= htmlspecialchars($key) ?>][obs]" placeholder="Observação..." class="insp-obs-input">
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div style="text-align:center; padding:20px; color:#64748b; font-size:13px;">Nenhum item de inspeção padrão configurado.</div>
                            <?php endif; ?>
                        </div>
                        <div style="display:flex; justify-content:space-between; margin-top:8px;">
                            <button type="button" onclick="goToStep(1)" class="btn-clear" style="padding:10px 20px;">Voltar</button>
                            <button type="button" onclick="goToStep(3)" class="btn-filter" style="padding:10px 24px;">Próximo Passo</button>
                        </div>
                    </div>

                    <!-- STEP 3: FOTOS DE ENTRADA -->
                    <div id="new_os_step_3" style="display:none; flex-direction:column; gap:16px;">
                        <div style="font-weight:700; color:#f8fafc; font-size:14px; margin-bottom:4px; text-transform:uppercase; letter-spacing:0.5px;">📸 Fotos de Entrada</div>
                        <div class="foto-cat-grid" style="max-height:350px; overflow-y:auto; padding-right:4px;">
                            <?php
                            $photoAngles = [
                                'frontal' => ['label' => 'Frontal', 'icon' => '/assets/jeep/frontal.png'],
                                'traseira' => ['label' => 'Traseira', 'icon' => '/assets/jeep/traseira.png'],
                                'lateral_dir' => ['label' => 'Lateral Direita', 'icon' => '/assets/jeep/lateral_dir.png'],
                                'lateral_esq' => ['label' => 'Lateral Esquerda', 'icon' => '/assets/jeep/lateral_esq.png'],
                                'motor' => ['label' => 'Motor', 'icon' => '/assets/jeep/motor.png'],
                                'porta_malas' => ['label' => 'Porta-Malas', 'icon' => '/assets/jeep/porta_malas.png'],
                                'teto' => ['label' => 'Teto', 'icon' => '/assets/jeep/teto.png'],
                                'interior' => ['label' => 'Interior', 'icon' => '/assets/jeep/interior.png'],
                            ];
                            foreach ($photoAngles as $key => $angle):
                            ?>
                                <div class="foto-cat-card" id="card_new_os_<?= $key ?>" onclick="triggerFileInput('file_new_os_<?= $key ?>')" style="cursor:pointer; position:relative; margin:0;">
                                    <div class="foto-cat-img">
                                        <img id="preview_new_os_<?= $key ?>" style="display:none; width:100%; height:100%; object-fit:cover;">
                                        <img id="wireframe_new_os_<?= $key ?>" src="<?= $angle['icon'] ?>" alt="<?= $angle['label'] ?>" class="wireframe-icon">
                                        <div class="foto-cat-badge" id="badge_new_os_<?= $key ?>" style="display:none;">✓</div>
                                        <div class="foto-cat-overlay"><span>📷</span></div>
                                    </div>
                                    <div class="foto-cat-label"><?= $angle['label'] ?></div>
                                    <div class="foto-cat-status" id="status_new_os_<?= $key ?>">Sem fotos</div>
                                    <input type="file" name="fotos[<?= $key ?>]" id="file_new_os_<?= $key ?>" accept="image/*" capture="environment" style="display:none;" onchange="handleNewOsPhotoChange(this, '<?= $key ?>')">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div style="display:flex; justify-content:space-between; margin-top:8px;">
                            <button type="button" onclick="goToStep(2)" class="btn-clear" style="padding:10px 20px;">Voltar</button>
                            <button type="submit" class="btn-filter" style="background:linear-gradient(135deg,#10b981,#059669); padding:10px 24px; border:none; border-radius:10px; color:#fff; font-weight:700; cursor:pointer;">🔧 Abrir OS</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <script>
        let currentStep = 1;

        function formatPhone(input) {
            if (!input) return;
            let v = input.value.replace(/\D/g, "");
            if (v.length > 11) v = v.substring(0, 11);
            if (v.length > 10) {
                input.value = v.replace(/^(\d{2})(\d{5})(\d{4})$/, "($1) $2-$3");
            } else if (v.length > 5) {
                input.value = v.replace(/^(\d{2})(\d{4})(\d{0,4})$/, "($1) $2-$3");
            } else if (v.length > 2) {
                input.value = v.replace(/^(\d{2})(\d{0,5})$/, "($1) $2");
            } else if (v.length > 0) {
                input.value = v.replace(/^(\d{0,2})$/, "($1");
            } else {
                input.value = '';
            }
        }

        function initInputs() {
            const phoneInput = document.getElementById('new_os_cliente_telefone');
            if (phoneInput) {
                phoneInput.addEventListener('input', function() {
                    formatPhone(this);
                });
                formatPhone(phoneInput);
            }

            const nameFields = ['new_os_cliente_nome', 'kbCliente', 'agCliente'];
            nameFields.forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.addEventListener('input', function() {
                        this.value = this.value.toUpperCase();
                    });
                }
            });
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initInputs);
        } else {
            initInputs();
        }

        function goToStep(step) {
            if (step === 2 && currentStep === 1) {
                // Validate required fields in step 1: placa, veiculo, cliente_nome, cod_vend, data_entrega
                const placa = document.getElementById('new_os_placa');
                const veiculo = document.getElementById('new_os_veiculo');
                const clienteNome = document.getElementById('new_os_cliente_nome');
                const codVend = document.getElementById('new_os_cod_vend');
                const dataEntrega = document.getElementById('new_os_data_entrega');
                if (!placa.reportValidity() || !veiculo.reportValidity() || !clienteNome.reportValidity() || !codVend.reportValidity() || !dataEntrega.reportValidity()) {
                    return;
                }
            }
            
            // Hide all steps
            document.getElementById('new_os_step_1').style.display = 'none';
            document.getElementById('new_os_step_2').style.display = 'none';
            document.getElementById('new_os_step_3').style.display = 'none';
            
            // Show active step
            document.getElementById('new_os_step_' + step).style.display = 'flex';
            
            // Update Indicators
            for (let i = 1; i <= 3; i++) {
                const ind = document.getElementById('step-indicator-' + i);
                if (i < step) {
                    ind.style.background = '#10b981';
                    ind.style.color = '#fff';
                    ind.style.borderColor = '#1e293b';
                    ind.innerHTML = '✓';
                } else if (i === step) {
                    ind.style.background = '#3b82f6';
                    ind.style.color = '#fff';
                    ind.style.borderColor = '#1e293b';
                    ind.innerHTML = i;
                } else {
                    ind.style.background = '#1e293b';
                    ind.style.color = '#94a3b8';
                    ind.style.borderColor = '#334155';
                    ind.innerHTML = i;
                }
            }
            currentStep = step;
        }

        function setStepInspecao(btn, status) {
            const parent = btn.parentElement;
            const btns = parent.querySelectorAll('.insp-btn');
            btns.forEach(b => {
                if (b.classList.contains('ok') || b.classList.contains('atencao') || b.classList.contains('reprovado')) {
                    b.classList.remove('active');
                }
            });
            btn.classList.add('active');
            
            const container = parent.parentElement;
            const hidden = container.querySelector('.insp-status-input');
            if (hidden) {
                hidden.value = status;
            }
        }

        function toggleStepInspObs(btn) {
            const item = btn.closest('.insp-item');
            const obsArea = item.querySelector('.insp-obs-area');
            if (obsArea) {
                const isHidden = obsArea.style.display === 'none';
                obsArea.style.display = isHidden ? 'block' : 'none';
                if (isHidden) {
                    btn.classList.add('has-obs');
                    const inp = obsArea.querySelector('input');
                    if (inp) inp.focus();
                } else {
                    btn.classList.remove('has-obs');
                }
            }
        }

        // Custom Visual Widgets Handlers for Step 2
        function toggleStepDashLight(el, itemName) {
            const isActive = el.classList.contains('active');
            const newStatus = isActive ? 'ok' : 'reprovado';
            if (isActive) {
                el.classList.remove('active');
            } else {
                el.classList.add('active');
            }
            const hidden = document.getElementById('new_os_dash_light_' + itemName);
            if (hidden) {
                hidden.value = newStatus;
            }
        }

        function selectStepFuelLevel(el, value) {
            const parent = el.closest('.fuel-selector');
            parent.querySelectorAll('.fuel-option').forEach(opt => opt.classList.remove('active'));
            el.classList.add('active');
            const hidden = document.getElementById('new_os_fuel_level');
            if (hidden) {
                hidden.value = value;
            }
        }

        function setStepTireStatus(btn, itemName, status) {
            const parent = btn.closest('.tire-status-btns');
            parent.querySelectorAll('.tire-status-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const hidden = document.getElementById('new_os_tire_' + itemName.replace(/\s+/g, '_'));
            if (hidden) {
                hidden.value = status;
            }
        }

        function setStepGlassStatus(btn, itemName, status) {
            const parent = btn.closest('.tire-status-btns');
            parent.querySelectorAll('.tire-status-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const hidden = document.getElementById('new_os_glass_' + itemName.replace(/\s+/g, '_'));
            if (hidden) {
                hidden.value = status;
            }
        }

        function triggerFileInput(id) {
            document.getElementById(id).click();
        }

        function handleNewOsPhotoChange(input, key) {
            const file = input.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('preview_new_os_' + key);
                    const wireframe = document.getElementById('wireframe_new_os_' + key);
                    const card = document.getElementById('card_new_os_' + key);
                    const badge = document.getElementById('badge_new_os_' + key);
                    const status = document.getElementById('status_new_os_' + key);
                    
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    wireframe.style.display = 'none';
                    card.classList.add('has-photos');
                    badge.style.display = 'block';
                    status.textContent = '1 foto';
                }
                reader.readAsDataURL(file);
            }
        }

        function openNewOsModal() {
            document.getElementById('formNewOs').reset();
            document.getElementById('new_os_cod_cli').value = '';
            document.getElementById('new_os_motor').value = '';
            document.getElementById('new_os_chassi').value = '';
            document.getElementById('new_os_box_id').value = '';
            document.getElementById('new_os_prisma_id').value = '';
            document.getElementById('new_os_alert').style.display = 'none';
            
            // Set today as default date for data_entrega
            const today = new Date();
            const yyyy = today.getFullYear();
            const mm = String(today.getMonth() + 1).padStart(2, '0');
            const dd = String(today.getDate()).padStart(2, '0');
            document.getElementById('new_os_data_entrega').value = `${yyyy}-${mm}-${dd}`;
            
            // Reset custom visual widgets
            // Dashboard lights
            const dashLights = document.querySelectorAll('#new_os_step_2 .dash-light');
            dashLights.forEach(dl => {
                dl.classList.remove('active');
            });
            const dashInputs = document.querySelectorAll('#new_os_step_2 input[id^="new_os_dash_light_"]');
            dashInputs.forEach(inp => {
                inp.value = 'ok';
            });
            
            // Fuel level
            const fuelOptions = document.querySelectorAll('#new_os_step_2 .fuel-option');
            fuelOptions.forEach(opt => {
                opt.classList.remove('active');
            });
            const fuelInput = document.getElementById('new_os_fuel_level');
            if (fuelInput) fuelInput.value = '';
            
            // Glass condition
            const glassCards = document.querySelectorAll('#new_os_step_2 input[id^="new_os_glass_"]');
            glassCards.forEach(inp => {
                inp.value = 'ok';
                const parent = inp.parentElement;
                const btns = parent.querySelectorAll('.tire-status-btn');
                btns.forEach(b => {
                    if (b.classList.contains('ok')) b.classList.add('active');
                    else b.classList.remove('active');
                });
            });
            
            // Tires condition
            const tireCards = document.querySelectorAll('#new_os_step_2 input[id^="new_os_tire_"]');
            tireCards.forEach(inp => {
                inp.value = 'ok';
                const parent = inp.parentElement;
                const btns = parent.querySelectorAll('.tire-status-btn');
                btns.forEach(b => {
                    if (b.classList.contains('ok')) b.classList.add('active');
                    else b.classList.remove('active');
                });
            });
            
            // Reset accordions (close all)
            const accordions = document.querySelectorAll('#new_os_step_2 .insp-accordion');
            accordions.forEach(acc => {
                acc.classList.remove('open');
            });
            
            // Reset inspection items to active 'ok' and no obs
            const items = document.querySelectorAll('#new_os_step_2 .insp-item');
            items.forEach(item => {
                const inpStatus = item.querySelector('.insp-status-input');
                if (inpStatus) inpStatus.value = 'ok';
                
                const btns = item.querySelectorAll('.insp-btn');
                btns.forEach(b => {
                    if (b.classList.contains('ok')) b.classList.add('active');
                    else b.classList.remove('active');
                    
                    if (b.classList.contains('obs-btn')) b.classList.remove('has-obs');
                });
                
                const obsArea = item.querySelector('.insp-obs-area');
                if (obsArea) obsArea.style.display = 'none';
                
                const obsInput = item.querySelector('.insp-obs-input');
                if (obsInput) obsInput.value = '';
            });
            
            // Reset photo previews
            const keys = ['frontal', 'traseira', 'lateral_dir', 'lateral_esq', 'motor', 'porta_malas', 'teto', 'interior'];
            keys.forEach(key => {
                const preview = document.getElementById('preview_new_os_' + key);
                const wireframe = document.getElementById('wireframe_new_os_' + key);
                const card = document.getElementById('card_new_os_' + key);
                const badge = document.getElementById('badge_new_os_' + key);
                const status = document.getElementById('status_new_os_' + key);
                
                preview.src = '';
                preview.style.display = 'none';
                wireframe.style.display = 'block';
                card.classList.remove('has-photos');
                badge.style.display = 'none';
                status.textContent = 'Sem fotos';
            });
            
            goToStep(1);
            document.getElementById('newOsModal').style.display = 'flex';
        }
        
        function closeNewOsModal() {
            document.getElementById('newOsModal').style.display = 'none';
        }

        async function scanLicensePlate(input) {
            const file = input.files[0];
            if (!file) return;

            const placaInput = document.getElementById('new_os_placa');
            const alertBox = document.getElementById('new_os_alert');
            const originalPlaceholder = placaInput.placeholder;
            const originalValue = placaInput.value;
            
            // Show loading state
            placaInput.value = '';
            placaInput.placeholder = 'Lendo placa...';
            placaInput.disabled = true;

            alertBox.style.display = 'block';
            alertBox.style.background = 'rgba(59,130,246,0.1)';
            alertBox.style.border = '1px solid #3b82f6';
            alertBox.style.color = '#60a5fa';
            alertBox.textContent = '📷 Lendo imagem da placa com OCR...';

            try {
                // Ensure Tesseract.js is loaded
                if (typeof Tesseract === 'undefined') {
                    await new Promise((resolve, reject) => {
                        const script = document.createElement('script');
                        script.src = 'https://unpkg.com/tesseract.js@5.1.0/dist/tesseract.min.js';
                        script.onload = resolve;
                        script.onerror = reject;
                        document.head.appendChild(script);
                    });
                }

                // Run OCR
                const result = await Tesseract.recognize(file, 'eng');
                const text = result.data.text || '';
                
                // Clean the text: uppercase, remove spaces, keep only alphanumeric and hyphens
                const cleanText = text.toUpperCase().replace(/[^A-Z0-9-]/g, '');
                
                // Regex for Brazilian plate patterns (old: AAA-1234 or AAA1234, Mercosul: AAA1A23)
                const plateRegex = /([A-Z]{3}-?[0-9][A-Z0-9][0-9]{2})|([A-Z]{3}-?[0-9]{4})/g;
                const matches = cleanText.match(plateRegex);
                
                if (matches && matches.length > 0) {
                    let foundPlate = matches[0].replace('-', '');
                    placaInput.value = foundPlate;
                    
                    // Trigger the lookup search
                    placaInput.focus();
                    placaInput.blur();
                } else {
                    // Try a looser match if nothing is found (e.g. 7 characters with letters and numbers)
                    const looseRegex = /[A-Z0-9]{7}/;
                    const looseMatches = cleanText.match(looseRegex);
                    if (looseMatches && looseMatches.length > 0) {
                        let foundPlate = looseMatches[0];
                        placaInput.value = foundPlate;
                        placaInput.focus();
                        placaInput.blur();
                    } else {
                        placaInput.value = originalValue;
                        alertBox.style.background = 'rgba(239,68,68,0.1)';
                        alertBox.style.border = '1px solid #ef4444';
                        alertBox.style.color = '#f87171';
                        alertBox.textContent = '⚠️ Não foi possível ler a placa. Digite manualmente.';
                    }
                }
            } catch (err) {
                console.error(err);
                placaInput.value = originalValue;
                alertBox.style.background = 'rgba(239,68,68,0.1)';
                alertBox.style.border = '1px solid #ef4444';
                alertBox.style.color = '#f87171';
                alertBox.textContent = '⚠️ Erro ao processar imagem da placa.';
            } finally {
                placaInput.placeholder = originalPlaceholder;
                placaInput.disabled = false;
                input.value = ''; // Reset input file
            }
        }

        // Plate Lookup Blur
        document.getElementById('new_os_placa').addEventListener('blur', function() {
            const plate = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
            if (plate.length < 5) return;
            
            const alertBox = document.getElementById('new_os_alert');
            alertBox.style.display = 'block';
            alertBox.style.background = 'rgba(59,130,246,0.1)';
            alertBox.style.border = '1px solid #3b82f6';
            alertBox.style.color = '#60a5fa';
            alertBox.textContent = '🔍 Consultando placa...';

            fetch('/api/vehicle/lookup?plate=' + plate)
                .then(r => r.json())
                .then(data => {
                    if (data.already_exists) {
                        document.getElementById('new_os_veiculo').value = data.veiculo;
                        document.getElementById('new_os_modelo').value = data.modelo;
                        document.getElementById('new_os_cliente_nome').value = data.cliente_nome;
                        document.getElementById('new_os_cod_cli').value = data.cod_cli || '';
                        document.getElementById('new_os_motor').value = data.motor || '';
                        document.getElementById('new_os_chassi').value = data.chassi || '';
                        const phoneInput = document.getElementById('new_os_cliente_telefone');
                        phoneInput.value = data.cliente_telefone || '';
                        formatPhone(phoneInput);
                        document.getElementById('new_os_birth_date').value = data.birth_date || '';
                        
                        alertBox.style.background = 'rgba(16,185,129,0.1)';
                        alertBox.style.border = '1px solid #10b981';
                        alertBox.style.color = '#34d399';
                        alertBox.innerHTML = '🚗 Veículo histórico encontrado! Cliente: <strong>' + data.cliente_nome + '</strong> <a href="#" onclick="clearClientForNewOwner(event)" style="color:#f59e0b; margin-left:12px; text-decoration:underline; font-size:12px; font-weight:600;">[Novo Proprietário?]</a>';
                        
                        if (data.cod_cli) {
                            fetchClientPhone(data.cod_cli);
                        }
                    } else {
                        if (data.veiculo) {
                            document.getElementById('new_os_veiculo').value = data.veiculo;
                            document.getElementById('new_os_modelo').value = data.modelo;
                            if (data.cor) {
                                document.getElementById('new_os_modelo').value += ' ' + data.cor;
                            }
                            if (data.motor) {
                                document.getElementById('new_os_motor').value = data.motor;
                            }
                            if (data.chassi) {
                                document.getElementById('new_os_chassi').value = data.chassi;
                            }
                            
                            alertBox.style.background = 'rgba(16,185,129,0.1)';
                            alertBox.style.border = '1px solid #10b981';
                            alertBox.style.color = '#34d399';
                            alertBox.textContent = '✅ Veículo novo detectado na APIBrasil. Preencha o cliente.';
                        } else {
                            alertBox.style.background = 'rgba(245,158,11,0.1)';
                            alertBox.style.border = '1px solid #f59e0b';
                            alertBox.style.color = '#fbbf24';
                            if (data.apibrasil_disabled) {
                                alertBox.textContent = 'ℹ️ Consulta automática desativada. Preencha os dados do veículo manualmente.';
                            } else {
                                alertBox.textContent = 'ℹ️ Veículo novo. Preencha os dados manualmente.';
                            }
                        }
                    }
                })
                .catch(err => {
                    console.error(err);
                    alertBox.style.background = 'rgba(239,68,68,0.1)';
                    alertBox.style.border = '1px solid #ef4444';
                    alertBox.style.color = '#f87171';
                    alertBox.textContent = '❌ Erro ao consultar placa. Insira os dados manualmente.';
                });
        });

        function clearClientForNewOwner(e) {
            if (e) e.preventDefault();
            document.getElementById('new_os_cliente_nome').value = '';
            const phoneInput = document.getElementById('new_os_cliente_telefone');
            phoneInput.value = '';
            formatPhone(phoneInput);
            document.getElementById('new_os_birth_date').value = '';
            document.getElementById('new_os_cod_cli').value = '';
            
            const alertBox = document.getElementById('new_os_alert');
            alertBox.style.background = 'rgba(245,158,11,0.15)';
            alertBox.style.border = '1px solid #d97706';
            alertBox.style.color = '#fbbf24';
            alertBox.textContent = '📝 Cadastrando novo proprietário para este veículo.';
            
            document.getElementById('new_os_cliente_nome').focus();
        }

        function fetchClientPhone(codCli) {
            fetch('/api/clientes/search?q=' + codCli)
                .then(r => r.json())
                .then(list => {
                    const exact = list.find(item => item.cod_cli == codCli);
                    const phoneInput = document.getElementById('new_os_cliente_telefone');
                    if (exact) {
                        phoneInput.value = exact.phone || '';
                        formatPhone(phoneInput);
                        document.getElementById('new_os_birth_date').value = exact.birth_date || '';
                    } else if (list.length > 0) {
                        phoneInput.value = list[0].phone || '';
                        formatPhone(phoneInput);
                        document.getElementById('new_os_birth_date').value = list[0].birth_date || '';
                    }
                });
        }

        // Client Autocomplete Logic
        const clientInput = document.getElementById('new_os_cliente_nome');
        const clientDropdown = document.getElementById('clientAutocompleteDropdown');

        clientInput.addEventListener('input', function() {
            document.getElementById('new_os_cod_cli').value = ''; // Reset cod_cli when typing manually
            const val = this.value;
            if (val.length < 2) {
                clientDropdown.style.display = 'none';
                return;
            }

            fetch('/api/clientes/search?q=' + encodeURIComponent(val))
                .then(r => r.json())
                .then(list => {
                    if (list.length === 0) {
                        clientDropdown.style.display = 'none';
                        return;
                    }
                    clientDropdown.innerHTML = '';
                    list.forEach(item => {
                        const div = document.createElement('div');
                        div.style.padding = '10px 12px';
                        div.style.cursor = 'pointer';
                        div.style.borderBottom = '1px solid rgba(255,255,255,0.04)';
                        div.style.color = '#e2e8f0';
                        div.style.fontSize = '13px';
                        div.innerHTML = '<strong>' + item.name + '</strong> ' + (item.phone ? '<span style="color:#64748b; font-size:11px;">(' + item.phone + ')</span>' : '');
                        
                        div.addEventListener('click', function() {
                            clientInput.value = item.name;
                            const phoneInput = document.getElementById('new_os_cliente_telefone');
                            phoneInput.value = item.phone || '';
                            formatPhone(phoneInput);
                            document.getElementById('new_os_birth_date').value = item.birth_date || '';
                            document.getElementById('new_os_cod_cli').value = item.cod_cli;
                            clientDropdown.style.display = 'none';
                        });
                        
                        div.addEventListener('mouseover', function() {
                            this.style.background = 'rgba(255,255,255,0.05)';
                        });
                        div.addEventListener('mouseout', function() {
                            this.style.background = 'transparent';
                        });
                        clientDropdown.appendChild(div);
                    });
                    clientDropdown.style.display = 'block';
                });
        });

        document.addEventListener('click', function(e) {
            if (e.target !== clientInput && e.target !== clientDropdown) {
                clientDropdown.style.display = 'none';
            }
        });
        </script>
    </div>
    <?php } ?>

    <?php elseif ($page === 'clientes'): ?>
    <?php
    $db = getDB();
    $tid = $tenant['id'];
    $search = trim($_GET['search'] ?? '');
    
    $where = ["tenant_id = ?"];
    $params = [$tid];
    if (!empty($search)) {
        $where[] = "(name ILIKE ? OR email ILIKE ? OR phone ILIKE ? OR CAST(cod_cli AS TEXT) ILIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    $whereSql = implode(" AND ", $where);
    $stmt = $db->prepare("SELECT * FROM clientes WHERE $whereSql ORDER BY name ASC");
    $stmt->execute($params);
    $clientesList = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <div class="card" style="padding: 24px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
            <h2 style="margin:0;color:#f8fafc;font-size:16px;font-weight:700;display:flex;align-items:center;gap:8px;">👥 Cadastro de Clientes</h2>
            <form method="GET" style="display:flex;gap:8px;max-width:400px;width:100%;">
                <input type="hidden" name="page" value="clientes">
                <input type="text" name="search" placeholder="Buscar por nome, código, e-mail ou telefone..." value="<?= htmlspecialchars($search) ?>" style="flex-grow:1;padding:10px 14px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:8px;color:#e2e8f0;font-size:13px;outline:none;" />
                <button type="submit" style="padding:10px 18px;background:#3b82f6;color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer;font-size:13px;">Buscar</button>
                <?php if (!empty($search)): ?>
                    <a href="/?page=clientes" style="padding:10px 14px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);color:#94a3b8;border-radius:8px;font-weight:600;text-decoration:none;font-size:13px;display:flex;align-items:center;justify-content:center;">Limpar</a>
                <?php endif; ?>
            </form>
        </div>

        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:13px;text-align:left;color:#e2e8f0;">
                <thead>
                    <tr style="border-bottom:2px solid rgba(255,255,255,.08);color:#94a3b8;font-weight:700;">
                        <th style="padding:12px;">Código</th>
                        <th style="padding:12px;">Nome</th>
                        <th style="padding:12px;">Telefone / WhatsApp</th>
                        <th style="padding:12px;">E-mail</th>
                        <th style="padding:12px;">Data de Cadastro</th>
                        <th style="padding:12px;text-align:right;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($clientesList)): ?>
                        <tr>
                            <td colspan="6" style="text-align:center;padding:40px;color:#64748b;">
                                <div style="font-size:32px;margin-bottom:10px;">📭</div>
                                <span>Nenhum cliente encontrado.</span>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clientesList as $c): ?>
                            <tr style="border-bottom:1px solid rgba(255,255,255,0.04);transition:background .15s;" onmouseover="this.style.background='rgba(255,255,255,0.02)'" onmouseout="this.style.background='transparent'">
                                <td style="padding:12px;font-weight:700;color:#60a5fa;">#<?= htmlspecialchars($c['cod_cli']) ?></td>
                                <td style="padding:12px;font-weight:600;color:#f8fafc;"><?= htmlspecialchars($c['name']) ?></td>
                                <td style="padding:12px;">
                                    <div style="display:flex;align-items:center;gap:8px;">
                                        <?php if (!empty($c['phone'])): ?>
                                            <span class="client-phone-text" style="background:rgba(16,185,129,0.1);color:#34d399;padding:4px 8px;border-radius:6px;font-family:monospace;font-size:12px;font-weight:500;">
                                                <?= htmlspecialchars($c['phone']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="client-phone-text" style="color:#64748b;">—</span>
                                        <?php endif; ?>
                                        <button type="button" onclick="editClientPhone(<?= intval($c['cod_cli']) ?>, '<?= htmlspecialchars(addslashes($c['phone'] ?? '')) ?>', this)" style="background:rgba(59,130,246,0.1);color:#60a5fa;border:1px solid rgba(59,130,246,0.2);padding:4px 8px;border-radius:6px;cursor:pointer;font-size:11px;font-weight:600;display:inline-flex;align-items:center;gap:4px;transition:all 0.15s;" onmouseover="this.style.background='rgba(59,130,246,0.2)'" onmouseout="this.style.background='rgba(59,130,246,0.1)'" title="Ajustar Telefone">
                                            ✏️ Editar
                                        </button>
                                    </div>
                                </td>
                                <td style="padding:12px;color:#cbd5e1;"><?= htmlspecialchars($c['email'] ?: '—') ?></td>
                                <td style="padding:12px;color:#94a3b8;"><?= $c['created_at'] ? date('d/m/Y H:i', strtotime($c['created_at'])) : '—' ?></td>
                                <td style="padding:12px;text-align:right;">
                                    <button type="button" onclick="showClientHistory(<?= intval($c['cod_cli']) ?>, '<?= htmlspecialchars(addslashes($c['name'])) ?>')" style="background:rgba(167,139,250,0.1);color:#a78bfa;border:1px solid rgba(167,139,250,0.2);padding:6px 12px;border-radius:6px;cursor:pointer;font-weight:600;font-size:12px;transition:all 0.15s;display:inline-flex;align-items:center;gap:6px;" onmouseover="this.style.background='rgba(167,139,250,0.2)'" onmouseout="this.style.background='rgba(167,139,250,0.1)'">
                                        📋 Ver Histórico
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
    async function editClientPhone(codCli, currentPhone, btn) {
        const phoneWrap = btn.closest('td').querySelector('.client-phone-text');
        const newPhone = prompt("Digite o novo número de telefone/WhatsApp para o cliente (DDD + Número, apenas números):", currentPhone);
        if (newPhone === null) return;
        
        const cleanPhone = newPhone.replace(/\D/g, '');
        
        const fd = new FormData();
        fd.append('cod_cli', codCli);
        fd.append('phone', cleanPhone);
        
        btn.disabled = true;
        try {
            const r = await fetch('/api/clientes/update-phone', {
                method: 'POST',
                body: fd
            });
            const j = await r.json();
            if (j.success) {
                if (cleanPhone) {
                    phoneWrap.textContent = cleanPhone;
                    phoneWrap.style.background = 'rgba(16,185,129,0.1)';
                    phoneWrap.style.color = '#34d399';
                    phoneWrap.style.padding = '4px 8px';
                    phoneWrap.style.borderRadius = '6px';
                } else {
                    phoneWrap.textContent = '—';
                    phoneWrap.style.background = 'none';
                    phoneWrap.style.color = '#64748b';
                    phoneWrap.style.padding = '0';
                }
                // Update onclick handler with the new phone
                btn.setAttribute('onclick', `editClientPhone(${codCli}, '${cleanPhone}', this)`);
                alert('Telefone atualizado com sucesso! Esta alteração será sincronizada automaticamente com o sistema local da oficina no próximo ciclo.');
            } else {
                alert('Erro ao atualizar: ' + (j.error || 'Erro desconhecido.'));
            }
        } catch(e) {
            alert('Erro de conexão com o servidor.');
        } finally {
            btn.disabled = false;
        }
    }
    </script>

    <?php elseif ($page === 'settings'): ?>

    <?php renderSettingsPage($tenant); ?>

    <?php elseif ($page === 'kanban'): ?>

    <?php renderKanbanPage($tenant); ?>

    <?php elseif ($page === 'agenda'): ?>

    <?php renderAgendaPage($tenant); ?>

    <?php elseif ($page === 'checklist'): ?>
    <!-- CHECKLIST DE INSPEÇÃO -->
    <?php
    $inspectionItems = [];
    try {
        $db = getDB();
        $itemsStmt = $db->query("SELECT * FROM inspection_items WHERE tenant_id = {$tenantId} AND active = true ORDER BY category, sort_order");
        $inspectionItems = $itemsStmt->fetchAll();
    } catch(Exception $e) {}
    $categories = [];
    foreach ($inspectionItems as $it) {
        $categories[$it['category']][] = $it;
    }

    // Get recent inspections
    $recentInsp = [];
    try {
        $db = getDB();
        $ri = $db->query("SELECT DISTINCT ON (oi.cod_ven) oi.cod_ven, v.placa, v.cliente_nome, v.veiculo, v.modelo, oi.updated_at, COUNT(oi2.id) as total_items, SUM(CASE WHEN oi2.status='ok' THEN 1 ELSE 0 END) as ok_items FROM os_inspections oi JOIN vendas v ON v.cod_ven=oi.cod_ven AND v.tenant_id=oi.tenant_id LEFT JOIN os_inspections oi2 ON oi2.cod_ven=oi.cod_ven AND oi2.tenant_id=oi.tenant_id WHERE oi.tenant_id = {$tenantId} GROUP BY oi.cod_ven, v.placa, v.cliente_nome, v.veiculo, v.modelo, oi.updated_at ORDER BY oi.cod_ven DESC, oi.updated_at DESC LIMIT 20");
        $recentInsp = $ri->fetchAll();
    } catch(Exception $e) {}
    ?>

    <div class="kpi-grid" style="margin-bottom:20px;grid-template-columns:repeat(3,1fr);">
        <div class="kpi-card blue">
            <div class="kpi-icon">📋</div>
            <div class="kpi-label">Itens no Checklist</div>
            <div class="kpi-value blue"><?= count($inspectionItems) ?></div>
        </div>
        <div class="kpi-card green">
            <div class="kpi-icon">📂</div>
            <div class="kpi-label">Categorias</div>
            <div class="kpi-value green"><?= count($categories) ?></div>
        </div>
        <div class="kpi-card orange">
            <div class="kpi-icon">🔍</div>
            <div class="kpi-label">Inspeções Realizadas</div>
            <div class="kpi-value orange"><?= count($recentInsp) ?></div>
        </div>
    </div>

    <!-- Category cards -->
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;margin-bottom:20px;">
    <?php foreach ($categories as $catName => $items): ?>
    <div class="card">
        <div class="card-header"><div class="card-title"><?= htmlspecialchars($catName) ?></div><span class="card-badge blue"><?= count($items) ?> itens</span></div>
        <div style="padding:12px;">
        <?php foreach ($items as $item): ?>
            <div style="display:flex;align-items:center;gap:8px;padding:6px 0;border-bottom:1px solid var(--border);">
                <span style="font-size:14px;">✅</span>
                <span style="font-size:13px;color:var(--text);"><?= htmlspecialchars($item['name']) ?></span>
            </div>
        <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
    </div>

    <!-- Recent Inspections -->
    <div class="card">
        <div class="card-header"><div class="card-title">🕐 Inspeções Recentes</div></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>#OS</th><th>Placa</th><th>Cliente</th><th>Veículo</th><th>Resultado</th><th>Data</th></tr></thead>
                <tbody>
                <?php foreach ($recentInsp as $ri): 
                    $pct = $ri['total_items'] > 0 ? round(($ri['ok_items'] / $ri['total_items']) * 100) : 0;
                    $pctColor = $pct >= 80 ? '#10b981' : ($pct >= 50 ? '#f59e0b' : '#ef4444');
                ?>
                    <tr style="cursor:pointer;" onclick="window.location='/?page=os&id=<?= intval($ri['cod_ven']) ?>'">
                        <td><span style="color:#60a5fa;font-weight:700;">#<?= $ri['cod_ven'] ?></span></td>
                        <td><span class="placa-code"><?= htmlspecialchars($ri['placa'] ?? '—') ?></span></td>
                        <td><?= htmlspecialchars($ri['cliente_nome'] ?? '—') ?></td>
                        <td><?= htmlspecialchars(trim(($ri['veiculo']??'').' '.($ri['modelo']??''))) ?: '—' ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:6px;">
                                <div style="flex:1;height:6px;background:rgba(255,255,255,0.1);border-radius:3px;overflow:hidden;"><div style="height:100%;width:<?= $pct ?>%;background:<?= $pctColor ?>;border-radius:3px;"></div></div>
                                <span style="font-size:12px;font-weight:700;color:<?= $pctColor ?>;"><?= $pct ?>%</span>
                            </div>
                        </td>
                        <td><?= $ri['updated_at'] ? date('d/m/Y H:i', strtotime($ri['updated_at'])) : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php elseif ($page === 'avaliacoes'): ?>
    <!-- AVALIAÇÕES -->
    <?php
    $avgRating = 0; $totalRatings = 0; $ratingDist = [1=>0,2=>0,3=>0,4=>0,5=>0];
    try {
        $db = getDB();
        $ar = $db->query("SELECT nota, COUNT(*) as cnt FROM avaliacoes WHERE tenant_id = {$tenantId} AND respondido_em IS NOT NULL GROUP BY nota ORDER BY nota DESC");
        foreach ($ar->fetchAll() as $r) { $ratingDist[(int)$r['nota']] = (int)$r['cnt']; $totalRatings += (int)$r['cnt']; }
        if ($totalRatings > 0) {
            $sum = 0; foreach ($ratingDist as $n => $c) $sum += $n * $c;
            $avgRating = round($sum / $totalRatings, 1);
        }
    } catch(Exception $e) {}

    $recentRatings = [];
    try {
        $db = getDB();
        $rr = $db->query("SELECT * FROM avaliacoes WHERE tenant_id = {$tenantId} AND respondido_em IS NOT NULL ORDER BY respondido_em DESC LIMIT 20");
        $recentRatings = $rr->fetchAll();
    } catch(Exception $e) {}
    ?>

    <div style="display:grid;grid-template-columns:1fr 2fr;gap:20px;margin-bottom:20px;">
        <!-- Rating Summary Card -->
        <div class="card" style="text-align:center;">
            <div style="padding:30px 20px;">
                <div style="font-size:56px;font-weight:800;color:#f59e0b;"><?= $avgRating > 0 ? $avgRating : '—' ?></div>
                <div style="font-size:28px;margin:8px 0;">
                    <?php for($s=1;$s<=5;$s++): ?><span style="color:<?= $s <= round($avgRating) ? '#f59e0b' : '#334155' ?>;"><?= $s <= round($avgRating) ? '★' : '☆' ?></span><?php endfor; ?>
                </div>
                <div style="font-size:14px;color:var(--text-muted);"><?= $totalRatings ?> avaliação(ões)</div>
            </div>
            <!-- Distribution bars -->
            <div style="padding:0 20px 20px;">
                <?php for($s=5;$s>=1;$s--): 
                    $cnt = $ratingDist[$s];
                    $pct = $totalRatings > 0 ? round(($cnt / $totalRatings) * 100) : 0;
                ?>
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
                    <span style="font-size:12px;color:var(--text-muted);width:14px;"><?= $s ?></span>
                    <span style="color:#f59e0b;font-size:12px;">★</span>
                    <div style="flex:1;height:8px;background:rgba(255,255,255,0.06);border-radius:4px;overflow:hidden;"><div style="height:100%;width:<?= $pct ?>%;background:#f59e0b;border-radius:4px;"></div></div>
                    <span style="font-size:11px;color:var(--text-muted);width:30px;text-align:right;"><?= $cnt ?></span>
                </div>
                <?php endfor; ?>
            </div>
        </div>
        <!-- Recent Ratings -->
        <div class="card">
            <div class="card-header"><div class="card-title">💬 Avaliações Recentes</div></div>
            <div style="padding:12px;max-height:400px;overflow-y:auto;">
            <?php if (empty($recentRatings)): ?>
                <div style="text-align:center;padding:40px;color:var(--text-muted);">📭 Nenhuma avaliação recebida ainda</div>
            <?php else: foreach ($recentRatings as $rv): ?>
                <div style="padding:14px;border-radius:10px;background:rgba(255,255,255,0.03);margin-bottom:10px;border:1px solid var(--border);">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                        <div style="font-weight:600;color:var(--text);font-size:14px;"><?= htmlspecialchars($rv['cliente_nome'] ?? 'Cliente') ?></div>
                        <div style="font-size:14px;">
                            <?php for($s=1;$s<=5;$s++): ?><span style="color:<?= $s <= (int)$rv['nota'] ? '#f59e0b' : '#334155' ?>;"><?= $s <= (int)$rv['nota'] ? '★' : '☆' ?></span><?php endfor; ?>
                        </div>
                    </div>
                    <?php if ($rv['comentario']): ?>
                    <div style="font-size:13px;color:var(--text-muted);font-style:italic;margin-bottom:6px;">"<?= htmlspecialchars($rv['comentario']) ?>"</div>
                    <?php endif; ?>
                    <div style="font-size:11px;color:var(--text-muted);">
                        OS #<?= $rv['cod_ven'] ?? '' ?> • <?= $rv['veiculo'] ?? '' ?> • <?= $rv['respondido_em'] ? date('d/m/Y H:i', strtotime($rv['respondido_em'])) : '' ?>
                    </div>
                </div>
            <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <?php elseif ($page === 'boxes'):
    // Load prismas
    $prismas = [];
    try {
        $prStmt = $db->prepare("SELECT * FROM prismas WHERE tenant_id=? ORDER BY CAST(NULLIF(regexp_replace(name, '\\D', '', 'g'), '') AS INTEGER) ASC, name ASC");
        $prStmt->execute([$tenantId]);
        $prismas = $prStmt->fetchAll();
    } catch(Exception $e) {}

    // Fetch OS waiting (open but not assigned to any box or prisma)
    $assignedOsIds = [];
    foreach ($data['boxes'] as $bx) {
        if (!empty($bx['current_os_id'])) $assignedOsIds[] = intval($bx['current_os_id']);
    }
    foreach ($prismas as $pr) {
        if (!empty($pr['current_os_id'])) $assignedOsIds[] = intval($pr['current_os_id']);
    }
    $waitingOS = [];
    try {
        $notIn = !empty($assignedOsIds) ? 'AND cod_ven NOT IN (' . implode(',', $assignedOsIds) . ')' : '';
        $wStmt = $db->query("SELECT cod_ven, cliente_nome, veiculo, modelo, placa, data_hora_ven, status_os FROM vendas WHERE tenant_id = {$tenantId} AND UPPER(TRIM(COALESCE(status_os,''))) NOT IN ('F','C') {$notIn} ORDER BY data_hora_ven ASC LIMIT 30");
        $waitingOS = $wStmt->fetchAll();
    } catch(Exception $e) {}
    $countWaiting = count($waitingOS);
    $countFree = 0;
    $countBusy = 0;
    foreach ($data['boxes'] as $bx) {
        if (($bx['status'] ?? 'free') === 'free') $countFree++;
        else $countBusy++;
    }
    ?>

    <!-- Summary Stats -->
    <?php
    $countPrismaFree = 0; $countPrismaBusy = 0;
    foreach ($prismas as $pr) {
        if (($pr['status'] ?? 'free') === 'free') $countPrismaFree++;
        else $countPrismaBusy++;
    }
    ?>
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px;">
        <div class="card" style="padding:16px;text-align:center;">
            <div style="font-size:28px;font-weight:800;color:#10b981;"><?= $countFree ?></div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;margin-top:4px;">Boxes Livres</div>
        </div>
        <div class="card" style="padding:16px;text-align:center;">
            <div style="font-size:28px;font-weight:800;color:#f59e0b;"><?= $countBusy ?></div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;margin-top:4px;">Boxes Ocupados</div>
        </div>
        <div class="card" style="padding:16px;text-align:center;border:1px solid rgba(239,68,68,.15);">
            <div style="font-size:28px;font-weight:800;color:#ef4444;"><?= $countPrismaFree ?></div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;margin-top:4px;">Prismas Livres</div>
        </div>
        <div class="card" style="padding:16px;text-align:center;border:1px solid rgba(139,92,246,.15);">
            <div style="font-size:28px;font-weight:800;color:#8b5cf6;"><?= $countPrismaBusy ?></div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;margin-top:4px;">Prismas Ocupados</div>
        </div>
    </div>

    <!-- PRISMAS MAP -->
    <?php if (!empty($prismas)): ?>
    <div class="card" style="margin-bottom:20px;border:1px solid rgba(239,68,68,.2);">
        <div class="card-header">
            <div class="card-title" style="color:#ef4444;">🚩 Prismas — Recepção / Triagem</div>
            <span class="card-badge" style="background:rgba(239,68,68,.12);color:#ef4444;border-color:rgba(239,68,68,.3);"><?= count($prismas) ?> prismas</span>
        </div>
        <div class="boxes-grid">
            <?php foreach ($prismas as $pr):
                $pst = $pr['status'] ?? 'free';
                $pstLabel = ['free' => 'Livre', 'busy' => 'Recebendo', 'waiting' => 'Aguard.', 'maintenance' => 'Bloqueado'][$pst] ?? $pst;
                $pstDot = ['free' => '🟢', 'busy' => '🔴', 'waiting' => '🟡', 'maintenance' => '⚫'][$pst] ?? '⚪';
                
                $osColor = '';
                $osCard = null;
                if ($pr['current_os_id']) {
                    try {
                        $stCard = $db->prepare("SELECT * FROM kanban_cards WHERE tenant_id = ? AND cod_ven = ? LIMIT 1");
                        $stCard->execute([$tenantId, $pr['current_os_id']]);
                        $osCard = $stCard->fetch();
                        if ($osCard) {
                            $osColor = $osCard['cor'];
                        }
                    } catch(Exception $e) {}
                    
                    if (!$osCard) {
                        try {
                            $stVenda = $db->prepare("SELECT cod_ven, cliente_nome, veiculo, modelo, placa, total_geral FROM vendas WHERE tenant_id = ? AND cod_ven = ? LIMIT 1");
                            $stVenda->execute([$tenantId, $pr['current_os_id']]);
                            $venda = $stVenda->fetch();
                            if ($venda) {
                                $osCard = [
                                    'cod_ven' => $venda['cod_ven'],
                                    'cliente_nome' => $venda['cliente_nome'],
                                    'veiculo' => formatVehicleName($venda['veiculo'] ?? '', $venda['modelo'] ?? ''),
                                    'placa' => $venda['placa'],
                                    'stage' => 'entrada',
                                    'prioridade' => 'normal',
                                    'cor' => '#3b82f6',
                                    'total' => $venda['total_geral']
                                ];
                                $osColor = '#3b82f6';
                            }
                        } catch(Exception $e) {}
                    }
                }
                if (empty($osColor) && $pst !== 'free') {
                    $osColor = '#fbbf24'; // fallback yellow
                }
                $styleAttr = '';
                if ($osColor) {
                    $styleAttr = 'style="border-color: ' . $osColor . '55; background: ' . $osColor . '0a;"';
                }
            ?>
            <div class="box-card <?= htmlspecialchars($pst) ?>" id="prisma-<?= $pr['id'] ?>" <?= $styleAttr ?>>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;gap:8px;flex-wrap:nowrap;">
                    <div class="box-name" style="color:<?= $osColor ?: '#ef4444' ?>;font-weight:800;font-size:16px;white-space:nowrap;flex-shrink:0;"><?= htmlspecialchars($pr['name']) ?></div>
                    <span class="box-badge <?= htmlspecialchars($pst) ?>" style="white-space:nowrap;flex-shrink:0;<?= $osColor ? 'background: ' . $osColor . '22; color: ' . $osColor . '; border-color: ' . $osColor . '33;' : '' ?>"><?= $pstDot ?> <?= htmlspecialchars($pstLabel) ?></span>
                </div>
                
                <div class="box-os" style="margin-top:8px; font-size:13px; display:flex; flex-direction:column; gap:4px;">
                    <?php if ($pr['current_os_id']): ?>
                        <div>OS vinculada: <strong>#<?= htmlspecialchars($pr['current_os_id']) ?></strong></div>
                        <?php if ($osCard): 
                            $cVeiculo = $osCard['veiculo'] ?? 'Sem veículo';
                            $cPlaca = $osCard['placa'] ?? '';
                        ?>
                            <div style="font-size:12px; color:var(--text-muted); display:flex; align-items:center; flex-wrap:wrap; gap:6px; margin-top:2px;">
                                <span>🚗 <?= htmlspecialchars($cVeiculo) ?></span>
                                <?php if ($cPlaca): ?>
                                <span style="font-family:monospace; background:rgba(255,255,255,0.06); padding:2px 6px; border-radius:4px; font-weight:700; font-size:11px; letter-spacing:1px; color:#f8fafc; border:1px solid rgba(255,255,255,0.1); margin-left:2px;"><?= htmlspecialchars($cPlaca) ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <span style="color:var(--text-muted);">Disponível</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- BOXES MAP -->
    <div class="card" style="margin-bottom:0;">
        <div class="card-header">
            <div class="card-title">🗺️ Mapa de Boxes Físicos</div>
            <span class="card-badge blue"><?= count($data['boxes']) ?> boxes</span>
        </div>
        <div class="boxes-grid">
            <?php foreach ($data['boxes'] as $box):
                $st = $box['status'] ?? 'free';
                $stLabel = ['free' => 'Livre', 'busy' => 'Ocupado', 'waiting' => 'Aguard. Peça', 'maintenance' => 'Manutenção'][$st] ?? $st;
                $stDot = ['free' => '🟢', 'busy' => '🟡', 'waiting' => '🔵', 'maintenance' => '🔴'][$st] ?? '⚪';
                
                $osColor = '';
                $osCard = null;
                if ($box['current_os_id']) {
                    try {
                        $stCard = $db->prepare("SELECT * FROM kanban_cards WHERE tenant_id = ? AND cod_ven = ? LIMIT 1");
                        $stCard->execute([$tenantId, $box['current_os_id']]);
                        $osCard = $stCard->fetch();
                        if ($osCard) {
                            $osColor = $osCard['cor'];
                        }
                    } catch(Exception $e) {}
                    
                    if (!$osCard) {
                        try {
                            $stVenda = $db->prepare("SELECT cod_ven, cliente_nome, veiculo, modelo, placa, total_geral FROM vendas WHERE tenant_id = ? AND cod_ven = ? LIMIT 1");
                            $stVenda->execute([$tenantId, $box['current_os_id']]);
                            $venda = $stVenda->fetch();
                            if ($venda) {
                                $osCard = [
                                    'cod_ven' => $venda['cod_ven'],
                                    'cliente_nome' => $venda['cliente_nome'],
                                    'veiculo' => formatVehicleName($venda['veiculo'] ?? '', $venda['modelo'] ?? ''),
                                    'placa' => $venda['placa'],
                                    'stage' => 'entrada',
                                    'prioridade' => 'normal',
                                    'cor' => '#3b82f6',
                                    'total' => $venda['total_geral']
                                ];
                                $osColor = '#3b82f6';
                            }
                        } catch(Exception $e) {}
                    }
                }
                if (empty($osColor) && $st !== 'free') {
                    $osColor = '#fbbf24'; // fallback yellow
                }
                $styleAttr = '';
                if ($osColor) {
                    $styleAttr = 'style="border-color: ' . $osColor . '55; background: ' . $osColor . '0a;"';
                }
            ?>
            <div class="box-card <?= htmlspecialchars($st) ?>" id="box-<?= $box['id'] ?>" <?= $styleAttr ?>>
                <?php if ($osCard): ?>
                    <!-- Color bar on the left edge of the Box card -->
                    <div style="position:absolute; left:0; top:0; bottom:0; width:6px; background:<?= htmlspecialchars($osCard['cor'] ?: '#3b82f6') ?>;"></div>
                <?php endif; ?>

                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;gap:8px;flex-wrap:nowrap;">
                    <div class="box-name" style="color:<?= $osColor ?: '#3b82f6' ?>;font-weight:800;font-size:16px;white-space:nowrap;flex-shrink:0;"><?= htmlspecialchars($box['name']) ?></div>
                    <span class="box-badge <?= htmlspecialchars($st) ?>" style="white-space:nowrap;flex-shrink:0;<?= $osColor ? 'background: ' . $osColor . '22; color: ' . $osColor . '; border-color: ' . $osColor . '33;' : '' ?>"><?= $stDot ?> <?= htmlspecialchars($stLabel) ?></span>
                </div>
                
                <?php if ($osCard): 
                    $cNome = $osCard['cliente_nome'] ?? 'Sem nome';
                    $cVeiculo = $osCard['veiculo'] ?? 'Sem veículo';
                    $cPlaca = $osCard['placa'] ?? '';
                    $cMec = $osCard['mecanico'] ?? '';
                    $cPrio = $osCard['prioridade'] ?? 'normal';
                    $pc = match($cPrio) {
                        'alta' => '#ef4444',
                        'media' => '#f59e0b',
                        default => '#10b981'
                    };
                ?>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                        <span style="font-size:13px; font-weight:800; color:#60a5fa;">#<?= htmlspecialchars($osCard['cod_ven']) ?></span>
                        <span style="background:<?= $pc ?>22;color:<?= $pc ?>;border:1px solid <?= $pc ?>44;border-radius:4px;padding:2px 6px;font-size:9px;font-weight:700;"><?= ucfirst($cPrio) ?></span>
                    </div>
                    
                    <div style="font-size:14px; font-weight:700; color:#f1f5f9; margin-bottom:6px; line-height:1.3;" title="<?= htmlspecialchars($cNome) ?>">
                        <?= htmlspecialchars(mb_substr($cNome, 0, 28)) ?><?= mb_strlen($cNome)>28?'...':'' ?>
                    </div>
                    
                    <div style="font-size:12px; color:var(--text-muted); display:flex; align-items:center; flex-wrap:wrap; gap:6px; margin-bottom:12px;">
                        <span>🚗 <?= htmlspecialchars($cVeiculo) ?></span>
                        <?php if ($cPlaca): ?>
                        <span style="font-family:monospace; background:rgba(255,255,255,0.06); padding:2px 6px; border-radius:4px; font-weight:700; font-size:11px; letter-spacing:1px; color:#f8fafc; border:1px solid rgba(255,255,255,0.1); margin-left:2px;"><?= htmlspecialchars($cPlaca) ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div style="margin-top:12px; padding-top:12px; border-top:1px solid rgba(255,255,255,0.06); display:flex; justify-content:flex-start;">
                        <?php if (isset($osCard['stage'])): ?>
                        <select onchange="updateSpotKanbanStage(<?= intval($osCard['cod_ven']) ?>, this.value)" style="font-size:10px; background:rgba(255,255,255,0.08); color:var(--text); padding:4px 8px; border-radius:6px; border:1px solid rgba(255,255,255,0.12); cursor:pointer; outline:none; font-weight:600;">
                            <?php 
                            $stageLabels = [
                                'entrada'=>'Entrada',
                                'diagnostico'=>'Diagnóstico',
                                'aprovado'=>'Aprovado',
                                'execucao'=>'Execução',
                                'aguard_peca'=>'Aguard. Peça',
                                'pronto'=>'Pronto',
                                'entregue'=>'Entregue'
                            ];
                            foreach ($stageLabels as $k => $lbl):
                            ?>
                                <option value="<?= $k ?>" <?= ($osCard['stage'] === $k) ? 'selected' : '' ?> style="background:#1e293b;color:#f8fafc;"><?= htmlspecialchars($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div style="padding:24px 16px;text-align:center;color:var(--text-muted);border:1px dashed rgba(255,255,255,0.06);border-radius:12px;font-size:13px;margin-top:8px;width:100%;">
                        🛟 Vaga Disponível
                    </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <style>
    .queue-card{background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.08);border-radius:14px;padding:14px;cursor:pointer;transition:all .2s;position:relative;overflow:hidden;}
    .queue-card:hover{background:rgba(59,130,246,.08);border-color:rgba(59,130,246,.3);transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,0,0,.3);}
    .queue-card-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;}
    .queue-os{font-size:15px;font-weight:800;color:#f8fafc;}
    .queue-timer{font-size:11px;font-weight:600;}
    .queue-client{font-size:13px;font-weight:600;color:#e2e8f0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-bottom:4px;}
    .queue-vehicle{font-size:11px;color:#94a3b8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-bottom:4px;}
    .queue-plate{display:inline-block;font-size:11px;font-weight:700;color:#f8fafc;background:rgba(59,130,246,.15);border:1px solid rgba(59,130,246,.3);padding:2px 8px;border-radius:6px;margin-bottom:6px;letter-spacing:1px;}
    .queue-status{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;}
    .queue-urgency{position:absolute;bottom:0;left:0;right:0;height:3px;border-radius:0 0 14px 14px;opacity:.7;}
    </style>

    <script>
    function updateSpotKanbanStage(cod_ven, value) {
        fetch('/api/os/quick-update', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ cod_ven: cod_ven, type: 'kanban', value: value })
        }).then(r => r.json()).then(data => {
            if(data.error) alert(data.error);
            else window.location.reload();
        }).catch(e => {
            console.error(e);
            alert('Erro ao atualizar a etapa.');
        });
    }
    
    function assignToBox(osId) {
        const freeBoxes = document.querySelectorAll('.box-card.free');
        if (freeBoxes.length === 0) {
            alert('Nenhum box livre disponível!');
            return;
        }
        const boxNames = [];
        freeBoxes.forEach(b => boxNames.push(b.querySelector('.box-name').textContent.trim()));
        const selected = prompt('Atribuir OS #' + osId + ' a qual box?\n\nBoxes livres: ' + boxNames.join(', ') + '\n\nDigite o nome do box:');
        if (!selected) return;
        
        let foundBoxId = null;
        freeBoxes.forEach(box => {
            if (box.querySelector('.box-name').textContent.trim().toLowerCase() === selected.trim().toLowerCase()) {
                const parts = box.id.split('-');
                foundBoxId = parts[parts.length - 1];
            }
        });
        
        if (foundBoxId) {
            fetch('/api/os/quick-update', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ cod_ven: osId, type: 'box', value: foundBoxId })
            }).then(r => r.json()).then(data => {
                if(data.error) alert(data.error);
                else window.location.reload();
            }).catch(e => {
                console.error(e);
                alert('Erro ao atribuir ao box.');
            });
        } else {
            alert('Box "' + selected + '" não encontrado ou não está livre.');
        }
    }
    </script>

    <?php endif; ?>

    </div><!-- /content -->
</main>
</div><!-- /app -->

<script>
document.addEventListener('DOMContentLoaded', function () {
    Chart.defaults.color = '#64748b';
    Chart.defaults.font.family = 'Inter, sans-serif';

    <?php if ($page === 'dashboard' || $page === '' || $page === 'analiticos'): ?>
    // ── Faturamento Chart ──
    const ctxFat = document.getElementById('chartFaturamento');
    if (ctxFat) {
        new Chart(ctxFat, {
            type: 'bar',
            data: {
                labels: <?= $chartLabels ?>,
                datasets: [
                    {
                        label: 'Peças',
                        data: <?= $chartProd ?>,
                        backgroundColor: 'rgba(16,185,129,0.7)',
                        borderColor: '#10b981',
                        borderWidth: 1,
                        borderRadius: 4,
                        stack: 'a'
                    },
                    {
                        label: 'Serviços',
                        data: <?= $chartServ ?>,
                        backgroundColor: 'rgba(245,158,11,0.7)',
                        borderColor: '#f59e0b',
                        borderWidth: 1,
                        borderRadius: 4,
                        stack: 'a'
                    },
                    {
                        label: 'Total',
                        data: <?= $chartTotal ?>,
                        type: 'line',
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59,130,246,0.1)',
                        borderWidth: 2,
                        pointBackgroundColor: '#3b82f6',
                        pointRadius: 4,
                        fill: false,
                        tension: 0.3,
                        yAxisID: 'y'
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top', labels: { color: '#94a3b8', boxWidth: 12 } },
                    tooltip: {
                        callbacks: {
                            label: ctx => ' R$ ' + ctx.raw.toLocaleString('pt-BR', {minimumFractionDigits: 2})
                        }
                    }
                },
                scales: {
                    x: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { color: '#64748b' } },
                    y: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { color: '#64748b', callback: v => 'R$ ' + v.toLocaleString('pt-BR') } }
                }
            }
        });
    }

    // ── Status Donut ──
    const ctxStatus = document.getElementById('chartStatus');
    if (ctxStatus) {
        const colors = ['#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4','#f97316','#ec4899'];
        new Chart(ctxStatus, {
            type: 'doughnut',
            data: {
                labels: <?= $donutLabels ?>,
                datasets: [{
                    data: <?= $donutValues ?>,
                    backgroundColor: colors,
                    borderColor: 'rgba(0,0,0,0.2)',
                    borderWidth: 2,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                cutout: '65%',
                plugins: {
                    legend: { position: 'right', labels: { color: '#94a3b8', boxWidth: 12, padding: 14 } }
                }
            }
        });
    }
    <?php endif; ?>
});
</script>
<?php if ($dashRefreshInterval > 0): ?>
<script>
(function() {
    var timerWrap = document.getElementById('dashTimerWrap');
    if (!timerWrap) return;

    var maxTime = <?= intval($dashRefreshInterval) ?>;
    var timeLeft = maxTime;
    var timerEl = document.getElementById('dashTimerSeconds');
    var progressEl = document.getElementById('dashTimerProgress');
    
    console.log("[DashTimer] Inicializando timer global no final do manager dashboard. maxTime =", maxTime);

    var intervalId = setInterval(function() {
        var modalOpen = false;
        var overlays = document.querySelectorAll('.modal-overlay');
        for (var i = 0; i < overlays.length; i++) {
            var styleDisp = overlays[i].style.display;
            var hasOpenClass = overlays[i].classList.contains('open');
            if (hasOpenClass || styleDisp === 'flex' || styleDisp === 'block') {
                console.log("[DashTimer] Modal aberto detectado no overlay. ID:", overlays[i].id, "Class:", overlays[i].className, "StyleDisplay:", styleDisp);
                modalOpen = true;
                break;
            }
        }
        var textModal = document.getElementById('textModal');
        if (textModal && (textModal.style.display === 'flex' || textModal.style.display === 'block')) {
            console.log("[DashTimer] Defeito/Obs modal detectado como aberto.");
            modalOpen = true;
        }

        if (modalOpen) {
            timeLeft = maxTime;
            if (timerEl) timerEl.textContent = timeLeft + 's';
            if (progressEl) progressEl.setAttribute('stroke-dashoffset', '0');
            return;
        }
        
        timeLeft--;
        console.log("[DashTimer] Decrementando tempo. Restam:", timeLeft, "segundos.");
        if (timerEl) {
            timerEl.textContent = timeLeft + 's';
        }
        if (progressEl) {
            var offset = 50.27 * (1 - timeLeft / maxTime);
            progressEl.setAttribute('stroke-dashoffset', offset);
        }
        
        if (timeLeft <= 0) {
            console.log("[DashTimer] Tempo esgotado. Recarregando página...");
            clearInterval(intervalId);
            window.location.reload();
        }
    }, 1000);
})();

window.closeHistoryModal = function() {
    document.getElementById('historyModal').style.display = 'none';
};

window.toggleHistoryAccordion = function(mainTr, codVen) {
    const detailTr = document.getElementById(`history-detail-${codVen}`);
    if (!detailTr) return;
    
    const arrow = mainTr.querySelector('.accordion-arrow');
    const isExpanded = detailTr.style.display !== 'none';
    
    if (isExpanded) {
        detailTr.style.display = 'none';
        if (arrow) arrow.style.transform = 'rotate(0deg)';
    } else {
        // Fechar outras abertas para manter o comportamento sanfona limpo
        const siblingDetails = detailTr.parentNode.querySelectorAll('tr[id^="history-detail-"]');
        siblingDetails.forEach(sd => {
            if (sd !== detailTr) {
                sd.style.display = 'none';
                const parentId = sd.id.replace('history-detail-', '');
                const parentTr = sd.parentNode.querySelector(`tr[onclick*="${parentId}"]`);
                if (parentTr) {
                    const sdArrow = parentTr.querySelector('.accordion-arrow');
                    if (sdArrow) sdArrow.style.transform = 'rotate(0deg)';
                }
            }
        });

        detailTr.style.display = 'table-row';
        if (arrow) arrow.style.transform = 'rotate(90deg)';
        
        const loadedDiv = detailTr.querySelector('.detail-loaded');
        const loadingDiv = detailTr.querySelector('.detail-loading');
        if (loadedDiv.dataset.loaded !== 'true') {
            fetch(`/api/history-os-details?cod_ven=${codVen}`)
                .then(res => res.json())
                .then(data => {
                    loadingDiv.style.display = 'none';
                    loadedDiv.style.display = 'block';
                    loadedDiv.dataset.loaded = 'true';
                    
                    let html = '';
                    
                    // Serviços
                    if (data.servicos && data.servicos.length > 0) {
                        html += '<div style="margin-bottom:12px;">';
                        html += '<h4 style="color:#e2e8f0;font-size:12px;margin:0 0 6px 0;font-weight:700;display:flex;align-items:center;gap:4px;">🛠️ Serviços</h4>';
                        html += '<div style="display:flex;flex-direction:column;gap:4px;padding-left:14px;">';
                        data.servicos.forEach(s => {
                            const priceStr = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(s.total || 0);
                            const qtyStr = parseFloat(s.qtd) > 1 ? ` (x${parseFloat(s.qtd)})` : '';
                            const tecStr = s.tecnico_nome ? ` <span style="color:#64748b;font-size:11px;">[Téc: ${s.tecnico_nome}]</span>` : '';
                            html += `<div style="display:flex;justify-content:space-between;border-bottom:1px dashed rgba(255,255,255,0.02);padding:2px 0;">
                                <span>${s.descricao || 'Serviço'}${qtyStr}${tecStr}</span>
                                <span style="font-weight:600;color:#f8fafc;">${priceStr}</span>
                            </div>`;
                        });
                        html += '</div></div>';
                    }
                    
                    // Produtos / Peças
                    if (data.itens && data.itens.length > 0) {
                        html += '<div>';
                        html += '<h4 style="color:#e2e8f0;font-size:12px;margin:0 0 6px 0;font-weight:700;display:flex;align-items:center;gap:4px;">📦 Peças / Itens</h4>';
                        html += '<div style="display:flex;flex-direction:column;gap:4px;padding-left:14px;">';
                        data.itens.forEach(i => {
                            const itemTotal = (parseFloat(i.quant) * parseFloat(i.valor)) - parseFloat(i.desconto || 0);
                            const itemTotalStr = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(itemTotal);
                            const qtyStr = parseFloat(i.quant) > 1 ? ` (x${parseFloat(i.quant)})` : '';
                            html += `<div style="display:flex;justify-content:space-between;border-bottom:1px dashed rgba(255,255,255,0.02);padding:2px 0;">
                                <span>${i.descricao || 'Item'}${qtyStr}</span>
                                <span style="font-weight:600;color:#f8fafc;">${itemTotalStr}</span>
                            </div>`;
                        });
                        html += '</div></div>';
                    }
                    
                    if (!html) {
                        html = '<div style="color:#64748b;font-style:italic;">Nenhuma peça ou serviço detalhado nesta Ordem de Serviço.</div>';
                    }
                    
                    loadedDiv.innerHTML = html;
                })
                .catch(err => {
                    console.error(err);
                    loadingDiv.innerHTML = '<span style="color:#ef4444;">Erro ao carregar detalhes.</span>';
                });
        }
    }
};

window.showVehicleHistory = function(placa) {
    const modal = document.getElementById('historyModal');
    const title = document.getElementById('historyModalTitle');
    const loading = document.getElementById('historyModalLoading');
    const content = document.getElementById('historyModalContent');
    const empty = document.getElementById('historyModalEmpty');
    const tbody = document.getElementById('historyModalTableBody');
    
    title.innerHTML = `🚗 Histórico do Veículo (Placa: ${placa})`;
    tbody.innerHTML = '';
    
    loading.style.display = 'block';
    content.style.display = 'none';
    empty.style.display = 'none';
    modal.style.display = 'flex';
    
    fetch(`/api/history-vehicle?placa=${encodeURIComponent(placa)}`)
        .then(res => res.json())
        .then(data => {
            loading.style.display = 'none';
            if (!data || data.length === 0) {
                empty.style.display = 'block';
                return;
            }
            
            data.forEach(row => {
                const tr = document.createElement('tr');
                tr.style.borderBottom = '1px solid rgba(255,255,255,0.04)';
                tr.style.cursor = 'pointer';
                tr.setAttribute('onclick', `if(event.target.tagName !== 'A' && !event.target.closest('a')) toggleHistoryAccordion(this, ${row.cod_ven})`);
                
                let dateStr = '—';
                if (row.data_ven) {
                    const d = new Date(row.data_ven);
                    dateStr = d.toLocaleDateString('pt-BR');
                }
                
                const totalStr = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(row.total_geral || 0);
                
                let statusBadge = `<span style="background:rgba(251,191,36,0.15);color:#fbbf24;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:700;">${row.status_desc || 'Aberto'}</span>`;
                if (String(row.status_os).toUpperCase() === 'F') {
                    statusBadge = `<span style="background:rgba(16,185,129,0.15);color:#34d399;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:700;">Faturado</span>`;
                } else if (String(row.status_os).toUpperCase() === 'C') {
                    statusBadge = `<span style="background:rgba(239,68,68,0.15);color:#f87171;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:700;">Cancelado</span>`;
                }
                
                tr.innerHTML = `
                    <td style="padding:10px 12px;font-weight:700;color:#60a5fa;"><span class="accordion-arrow" style="display:inline-block;transition:transform .2s;margin-right:6px;">▶</span>#${row.cod_ven}</td>
                    <td style="padding:10px 12px;">${dateStr}</td>
                    <td style="padding:10px 12px;">${row.veiculo || ''} ${row.modelo || ''}</td>
                    <td style="padding:10px 12px;"><span style="background:rgba(255,255,255,.05);padding:2px 6px;border-radius:4px;font-family:monospace;font-size:11px;">${row.placa || ''}</span></td>
                    <td style="padding:10px 12px;">${row.km !== null ? row.km + ' KM' : '—'}</td>
                    <td style="padding:10px 12px;font-weight:600;">${totalStr}</td>
                    <td style="padding:10px 12px;">${statusBadge}</td>
                    <td style="padding:10px 12px;text-align:right;">
                        <a href="/?page=os&id=${row.cod_ven}" target="_blank" style="color:#60a5fa;text-decoration:none;font-weight:600;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">Visualizar ↗</a>
                    </td>
                `;
                
                const detailTr = document.createElement('tr');
                detailTr.id = `history-detail-${row.cod_ven}`;
                detailTr.style.display = 'none';
                detailTr.style.background = 'rgba(15,23,42,0.4)';
                detailTr.style.borderBottom = '1px solid rgba(255,255,255,0.04)';
                detailTr.innerHTML = `
                    <td colspan="8" style="padding:16px 24px;">
                        <div class="detail-container" style="display:flex;flex-direction:column;gap:12px;color:#94a3b8;">
                            <div class="detail-loading" style="display:flex;align-items:center;gap:8px;font-size:12px;">
                                <div style="width:12px;height:12px;border:2px solid rgba(255,255,255,.1);border-top-color:#3b82f6;border-radius:50%;animation:spin 1s linear infinite;"></div>
                                <span>Carregando detalhes da OS...</span>
                            </div>
                            <div class="detail-loaded" style="display:none;font-size:12px;"></div>
                        </div>
                    </td>
                `;
                
                tbody.appendChild(tr);
                tbody.appendChild(detailTr);
            });
            content.style.display = 'block';
        })
        .catch(err => {
            console.error(err);
            loading.style.display = 'none';
            empty.style.display = 'block';
        });
};

window.showClientHistory = function(codCli, nomeCliente) {
    const modal = document.getElementById('historyModal');
    const title = document.getElementById('historyModalTitle');
    const loading = document.getElementById('historyModalLoading');
    const content = document.getElementById('historyModalContent');
    const empty = document.getElementById('historyModalEmpty');
    const tbody = document.getElementById('historyModalTableBody');
    
    title.innerHTML = `👤 Histórico do Cliente: ${nomeCliente} (Cód: ${codCli})`;
    tbody.innerHTML = '';
    
    loading.style.display = 'block';
    content.style.display = 'none';
    empty.style.display = 'none';
    modal.style.display = 'flex';
    
    fetch(`/api/history-client?cod_cli=${codCli}`)
        .then(res => res.json())
        .then(data => {
            loading.style.display = 'none';
            if (!data || data.length === 0) {
                empty.style.display = 'block';
                return;
            }
            
            data.forEach(row => {
                const tr = document.createElement('tr');
                tr.style.borderBottom = '1px solid rgba(255,255,255,0.04)';
                tr.style.cursor = 'pointer';
                tr.setAttribute('onclick', `if(event.target.tagName !== 'A' && !event.target.closest('a')) toggleHistoryAccordion(this, ${row.cod_ven})`);
                
                let dateStr = '—';
                if (row.data_ven) {
                    const d = new Date(row.data_ven);
                    dateStr = d.toLocaleDateString('pt-BR');
                }
                
                const totalStr = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(row.total_geral || 0);
                
                let statusBadge = `<span style="background:rgba(251,191,36,0.15);color:#fbbf24;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:700;">${row.status_desc || 'Aberto'}</span>`;
                if (String(row.status_os).toUpperCase() === 'F') {
                    statusBadge = `<span style="background:rgba(16,185,129,0.15);color:#34d399;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:700;">Faturado</span>`;
                } else if (String(row.status_os).toUpperCase() === 'C') {
                    statusBadge = `<span style="background:rgba(239,68,68,0.15);color:#f87171;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:700;">Cancelado</span>`;
                }
                
                tr.innerHTML = `
                    <td style="padding:10px 12px;font-weight:700;color:#60a5fa;"><span class="accordion-arrow" style="display:inline-block;transition:transform .2s;margin-right:6px;">▶</span>#${row.cod_ven}</td>
                    <td style="padding:10px 12px;">${dateStr}</td>
                    <td style="padding:10px 12px;">${row.veiculo || ''} ${row.modelo || ''}</td>
                    <td style="padding:10px 12px;"><span style="background:rgba(255,255,255,.05);padding:2px 6px;border-radius:4px;font-family:monospace;font-size:11px;">${row.placa || ''}</span></td>
                    <td style="padding:10px 12px;">${row.km !== null ? row.km + ' KM' : '—'}</td>
                    <td style="padding:10px 12px;font-weight:600;">${totalStr}</td>
                    <td style="padding:10px 12px;">${statusBadge}</td>
                    <td style="padding:10px 12px;text-align:right;">
                        <a href="/?page=os&id=${row.cod_ven}" target="_blank" style="color:#60a5fa;text-decoration:none;font-weight:600;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">Visualizar ↗</a>
                    </td>
                `;
                
                const detailTr = document.createElement('tr');
                detailTr.id = `history-detail-${row.cod_ven}`;
                detailTr.style.display = 'none';
                detailTr.style.background = 'rgba(15,23,42,0.4)';
                detailTr.style.borderBottom = '1px solid rgba(255,255,255,0.04)';
                detailTr.innerHTML = `
                    <td colspan="8" style="padding:16px 24px;">
                        <div class="detail-container" style="display:flex;flex-direction:column;gap:12px;color:#94a3b8;">
                            <div class="detail-loading" style="display:flex;align-items:center;gap:8px;font-size:12px;">
                                <div style="width:12px;height:12px;border:2px solid rgba(255,255,255,.1);border-top-color:#3b82f6;border-radius:50%;animation:spin 1s linear infinite;"></div>
                                <span>Carregando detalhes da OS...</span>
                            </div>
                            <div class="detail-loaded" style="display:none;font-size:12px;"></div>
                        </div>
                    </td>
                `;
                
                tbody.appendChild(tr);
                tbody.appendChild(detailTr);
            });
            content.style.display = 'block';
        })
        .catch(err => {
            console.error(err);
            loading.style.display = 'none';
            empty.style.display = 'block';
        });
};
</script>
<?php endif; ?>

<!-- Modal de Histórico (Veículo / Cliente) -->
<div id="historyModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.85);backdrop-filter:blur(4px);align-items:center;justify-content:center;" onclick="if(event.target===this)closeHistoryModal()">
    <div style="width:90%;max-width:900px;max-height:85vh;background:#1e293b;border-radius:16px;border:1px solid rgba(255,255,255,.1);box-shadow:0 24px 48px rgba(0,0,0,.5);display:flex;flex-direction:column;overflow:hidden;">
        <!-- Header -->
        <div style="padding:16px 20px;border-bottom:1px solid rgba(255,255,255,.08);display:flex;justify-content:space-between;align-items:center;">
            <h3 id="historyModalTitle" style="margin:0;font-size:16px;color:#f8fafc;display:flex;align-items:center;gap:8px;">📋 Histórico</h3>
            <button onclick="closeHistoryModal()" style="background:none;border:none;color:#94a3b8;cursor:pointer;font-size:20px;padding:4px 8px;transition:color .15s;" onmouseover="this.style.color='#f8fafc'" onmouseout="this.style.color='#94a3b8'">✕</button>
        </div>
        <!-- Body -->
        <div id="historyModalBody" style="padding:20px;overflow-y:auto;flex-grow:1;">
            <!-- Loading -->
            <div id="historyModalLoading" style="text-align:center;padding:40px;color:#94a3b8;">
                <div class="spinner" style="width:24px;height:24px;border:3px solid rgba(255,255,255,.1);border-top-color:#3b82f6;border-radius:50%;animation:spin 1s linear infinite;margin:0 auto 10px;"></div>
                <span>Carregando histórico...</span>
            </div>
            <!-- Content -->
            <div id="historyModalContent" style="display:none;">
                <table style="width:100%;border-collapse:collapse;font-size:13px;color:#e2e8f0;text-align:left;">
                    <thead>
                        <tr style="border-bottom:2px solid rgba(255,255,255,.08);color:#94a3b8;font-weight:700;">
                            <th style="padding:10px 12px;">OS</th>
                            <th style="padding:10px 12px;">Data</th>
                            <th style="padding:10px 12px;">Veículo</th>
                            <th style="padding:10px 12px;">Placa</th>
                            <th style="padding:10px 12px;">KM</th>
                            <th style="padding:10px 12px;">Total</th>
                            <th style="padding:10px 12px;">Status</th>
                            <th style="padding:10px 12px;text-align:right;">Ações</th>
                        </tr>
                    </thead>
                    <tbody id="historyModalTableBody"></tbody>
                </table>
            </div>
            <!-- Empty state -->
            <div id="historyModalEmpty" style="display:none;text-align:center;padding:40px;color:#64748b;">
                <div style="font-size:32px;margin-bottom:10px;">📭</div>
                <span>Nenhuma Ordem de Serviço encontrada.</span>
            </div>
        </div>
    </div>
</div>
<style>
@keyframes spin { to { transform: rotate(360deg); } }
</style>
</body>
</html>
<?php
}

// ============================================================
// 8. RENDER: Master Dashboard (TMA Admin)
// ============================================================
function renderMasterDashboard() {
    $db = getDB();
    $errorMsg = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'new_tenant') {
        $name    = trim($_POST['name'] ?? '');
        $sub     = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $_POST['subdomain'] ?? ''));
        $cnpj    = trim($_POST['cnpj'] ?? '');
        $apiKey  = bin2hex(random_bytes(16));
        try {
            $db->prepare("INSERT INTO tenants (name, subdomain, cnpj, api_key, status) VALUES (?, ?, ?, ?, 'active')")
               ->execute([$name, $sub, $cnpj, $apiKey]);
            header("Location: /"); exit;
        } catch (Exception $e) {
            $errorMsg = "Erro ao cadastrar: " . $e->getMessage();
        }
    }

    $tenants = $db->query("
        SELECT t.*,
               (SELECT COUNT(*) FROM vendas v WHERE v.tenant_id = t.id) as os_count,
               (SELECT MAX(created_at) FROM backups b WHERE b.tenant_id = t.id AND b.status='success') as last_sync
        FROM tenants t ORDER BY t.created_at DESC
    ")->fetchAll();

    $masterName = htmlspecialchars($_SESSION['user_name'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TMA Tecnologia · Painel Master</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--sidebar:#0f172a;--bg:#0d1117;--bg-card:rgba(22,33,62,0.6);--border:rgba(255,255,255,0.07);--text:#e2e8f0;--text-muted:#64748b;--primary:#3b82f6;--green:#10b981;--red:#ef4444;}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;font-size:14px;}
a{text-decoration:none;color:inherit;}
.app{display:flex;min-height:100vh;}
.sidebar{width:250px;background:var(--sidebar);border-right:1px solid var(--border);display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;}
.sidebar-logo{padding:24px 20px;border-bottom:1px solid var(--border);}
.brand{display:flex;align-items:center;gap:12px;}
.brand-icon{width:38px;height:38px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;}
.brand-text{font-size:15px;font-weight:800;color:#f8fafc;}
.brand-sub{font-size:11px;color:var(--text-muted);}
.sidebar-nav{flex:1;padding:16px 12px;}
.nav-item{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:#94a3b8;font-size:13px;font-weight:500;margin-bottom:2px;transition:all 0.15s;}
.nav-item.active{background:rgba(59,130,246,0.15);color:#3b82f6;}
.sidebar-footer{padding:16px 12px;border-top:1px solid var(--border);}
.user-card{display:flex;align-items:center;gap:10px;padding:10px 12px;background:rgba(255,255,255,0.04);border-radius:10px;}
.user-av{width:32px;height:32px;background:linear-gradient(135deg,#f59e0b,#d97706);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;color:#fff;}
.user-name{font-size:13px;font-weight:600;}
.user-role{font-size:11px;color:var(--text-muted);}
.btn-logout{display:block;margin-top:8px;padding:8px 12px;background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.2);border-radius:8px;color:#fca5a5;font-size:12px;font-weight:600;text-align:center;transition:all 0.15s;}
.btn-logout:hover{background:rgba(239,68,68,0.2);}
.main{margin-left:250px;flex:1;display:flex;flex-direction:column;}
.topbar{padding:20px 28px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--border);}
.topbar-title{font-size:20px;font-weight:700;color:#f8fafc;}
.topbar-sub{font-size:13px;color:var(--text-muted);margin-top:2px;}
.content{padding:24px 28px;flex:1;display:grid;grid-template-columns:2fr 1fr;gap:24px;align-items:start;}
.card{background:var(--bg-card);border:1px solid var(--border);border-radius:16px;padding:24px;}
.card-title{font-size:15px;font-weight:700;color:#f8fafc;margin-bottom:20px;}
table.data-table{width:100%;border-collapse:collapse;}
table.data-table th{padding:10px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid var(--border);}
table.data-table td{padding:12px 14px;border-bottom:1px solid rgba(255,255,255,0.04);font-size:13px;vertical-align:middle;}
table.data-table tr:last-child td{border-bottom:none;}
.badge-green{display:inline-flex;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700;background:rgba(16,185,129,0.15);color:#34d399;}
.badge-gray{display:inline-flex;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:700;background:rgba(100,116,139,0.15);color:#94a3b8;}
.form-group{margin-bottom:16px;}
.form-group label{display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:6px;}
.form-group input{width:100%;padding:11px 14px;background:rgba(255,255,255,0.05);border:1px solid var(--border);border-radius:10px;color:var(--text);font-family:inherit;font-size:13px;outline:none;transition:all 0.2s;}
.form-group input:focus{border-color:#3b82f6;background:rgba(59,130,246,0.07);}
.btn-submit{width:100%;padding:12px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:none;border-radius:10px;color:#fff;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;transition:all 0.2s;}
.btn-submit:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(59,130,246,0.3);}
.alert-error{background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);color:#fca5a5;padding:12px 16px;border-radius:10px;font-size:13px;margin-bottom:20px;}
code.api-key{background:rgba(255,255,255,0.07);padding:3px 7px;border-radius:6px;font-size:11px;font-family:monospace;color:#94a3b8;}
</style>
</head>
<body>
<div class="app">
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="brand">
            <div class="brand-icon">⚙️</div>
            <div>
                <div class="brand-text">TMA Tecnologia</div>
                <div class="brand-sub">Painel Master</div>
            </div>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-item active">🏢 Clientes / Tenants</div>
    </nav>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-av"><?= strtoupper(substr($masterName, 0, 1)) ?></div>
            <div>
                <div class="user-name"><?= htmlspecialchars($masterName) ?></div>
                <div class="user-role">Master Admin</div>
            </div>
        </div>
        <a href="/logout" class="btn-logout">⬅ Sair</a>
    </div>
</aside>
<main class="main">
    <div class="topbar">
        <div>
            <div class="topbar-title">🏢 Gestão de Clientes</div>
            <div class="topbar-sub">Oficinas cadastradas no sistema SaaS</div>
        </div>
    </div>
    <div class="content">
        <!-- Tenants Table -->
        <div class="card">
            <div class="card-title">Empresas Cadastradas (<?= count($tenants) ?>)</div>
            <?php if ($errorMsg): ?><div class="alert-error">⚠️ <?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>
            <div style="overflow-x:auto;">
            <table class="data-table">
                <thead><tr>
                    <th>#</th><th>Nome</th><th>Subdomínio</th><th>CNPJ</th>
                    <th>API Key</th><th>OS</th><th>Último Sync</th><th>Status</th>
                </tr></thead>
                <tbody>
                <?php if (empty($tenants)): ?>
                    <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:30px;">Nenhuma empresa cadastrada.</td></tr>
                <?php else: ?>
                    <?php foreach ($tenants as $t): ?>
                    <tr>
                        <td><?= $t['id'] ?></td>
                        <td><strong><?= htmlspecialchars($t['name']) ?></strong></td>
                        <td><a href="http://<?= $t['subdomain'] ?>.tmatecnologia.com" target="_blank" style="color:#60a5fa;font-weight:600;"><?= $t['subdomain'] ?>.tmatecnologia.com</a></td>
                        <td><?= htmlspecialchars($t['cnpj'] ?? '—') ?></td>
                        <td><code class="api-key"><?= htmlspecialchars($t['api_key']) ?></code></td>
                        <td><?= number_format((int)$t['os_count']) ?></td>
                        <td><?= $t['last_sync'] ? date('d/m H:i', strtotime($t['last_sync'])) : '—' ?></td>
                        <td><span class="<?= $t['status'] === 'active' ? 'badge-green' : 'badge-gray' ?>"><?= htmlspecialchars($t['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>

        <!-- New Tenant Form -->
        <div class="card">
            <div class="card-title">➕ Cadastrar Nova Empresa</div>
            <form method="POST">
                <input type="hidden" name="action" value="new_tenant" />
                <div class="form-group">
                    <label>Nome Fantasia</label>
                    <input type="text" name="name" placeholder="Ex: Mecânica do João" required />
                </div>
                <div class="form-group">
                    <label>Subdomínio (sem espaços)</label>
                    <input type="text" name="subdomain" placeholder="Ex: mecanicajoao" required />
                </div>
                <div class="form-group">
                    <label>CNPJ (opcional)</label>
                    <input type="text" name="cnpj" placeholder="00.000.000/0001-00" />
                </div>
                <button type="submit" class="btn-submit">Cadastrar e Gerar API Key →</button>
            </form>
        </div>
    </div>
</main>
</div>
</body>
</html>
<?php
}

// ============================================================
// 9. RENDER: Public Client Portal
// ============================================================
function renderClientPortal($tenant, $searchQuery, $searchResults, $selectedOS, $osItens, $osServicos, $osInspecaoClient = [], $osFotos = [], $osMessages = [], $osAvaliacao = null, $kanbanStage = 'entrada', $hasInspection = false, $osInspecaoClientAll = []) {
    $db = getDB();
    $tenantId = $tenant['id'];
    $useHorizontalTimeline = true; // Altere para false para voltar ao modelo vertical dentro da aba
    $tenantName = htmlspecialchars($tenant['name']);
    $hasSearch  = $searchResults !== null;
    $hasOS      = $selectedOS !== null && $selectedOS !== false;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Acompanhe sua OS · <?= $tenantName ?></title>
<meta name="description" content="Consulte o status da sua Ordem de Serviço na <?= $tenantName ?>. Busque pela placa do veículo ou nome do cliente.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--bg:#0d1117;--bg-card:rgba(22,33,62,0.7);--border:rgba(255,255,255,0.07);--text:#e2e8f0;--text-muted:#64748b;--primary:#3b82f6;--green:#10b981;--orange:#f59e0b;--red:#ef4444;--purple:#8b5cf6;}
*{box-sizing:border-box;margin:0;padding:0;}
html{scroll-behavior:smooth;}
body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;font-size:14px;line-height:1.6;}
    /* Dashboard & Visual Inspection Widget Styles */
    .dash-layout-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-top: 16px;
    }
    @media (max-width: 992px) {
        .dash-layout-grid {
            grid-template-columns: 1fr;
        }
    }
    .dash-column {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .dash-panel {
        background: rgba(255,255,255,0.02);
        border: 1px solid rgba(255,255,255,0.06);
        border-radius: 16px;
        padding: 20px;
        margin-bottom: 0; /* managed by column gap */
    }
    .dash-panel-title {
        font-size: 12px;
        color: var(--text-muted);
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .dash-lights-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 8px;
    }
    .dash-light {
        width: 100%;
        aspect-ratio: 1.35;
        background: rgba(255,255,255,0.02);
        border: 1.5px solid rgba(255,255,255,0.05);
        border-radius: 12px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s;
        user-select: none;
        padding: 4px;
        position: relative;
    }
    .glass-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
    @media (max-width: 480px) {
        .glass-grid {
            grid-template-columns: 1fr;
        }
    }
    .dash-light-icon {
        width: 24px;
        height: 24px;
        color: #475569;
        transition: all 0.2s;
        display: block;
        margin: 0 auto;
    }
    .dash-light-label {
        font-size: 8px;
        color: #64748b;
        margin-top: 4px;
        text-align: center;
        font-weight: 600;
        text-transform: uppercase;
    }
    /* Glowing States */
    .dash-light.active.engine { background: rgba(245,158,11,0.08); border-color: #f59e0b; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
    .dash-light.active.engine .dash-light-icon { color: #f59e0b; filter: drop-shadow(0 0 4px #f59e0b); }
    .dash-light.active.airbag { background: rgba(239,68,68,0.08); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }
    .dash-light.active.airbag .dash-light-icon { color: #ef4444; filter: drop-shadow(0 0 4px #ef4444); }
    .dash-light.active.tracao { background: rgba(245,158,11,0.08); border-color: #f59e0b; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
    .dash-light.active.tracao .dash-light-icon { color: #f59e0b; filter: drop-shadow(0 0 4px #f59e0b); }
    .dash-light.active.bateria { background: rgba(239,68,68,0.08); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }
    .dash-light.active.bateria .dash-light-icon { color: #ef4444; filter: drop-shadow(0 0 4px #ef4444); }
    .dash-light.active.vela { background: rgba(245,158,11,0.08); border-color: #f59e0b; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
    .dash-light.active.vela .dash-light-icon { color: #f59e0b; filter: drop-shadow(0 0 4px #f59e0b); }
    .dash-light.active.oleo { background: rgba(239,68,68,0.08); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }
    .dash-light.active.oleo .dash-light-icon { color: #ef4444; filter: drop-shadow(0 0 4px #ef4444); }
    .dash-light.active.temp { background: rgba(239,68,68,0.08); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }
    .dash-light.active.temp .dash-light-icon { color: #ef4444; filter: drop-shadow(0 0 4px #ef4444); }
    .dash-light.active.abs { background: rgba(245,158,11,0.08); border-color: #f59e0b; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
    .dash-light.active.abs .dash-light-icon { color: #f59e0b; filter: drop-shadow(0 0 4px #f59e0b); }
    .dash-light.active.tpms { background: rgba(245,158,11,0.08); border-color: #f59e0b; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
    .dash-light.active.tpms .dash-light-icon { color: #f59e0b; filter: drop-shadow(0 0 4px #f59e0b); }
    .dash-light.active.freio { background: rgba(239,68,68,0.08); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }
    .dash-light.active.freio .dash-light-icon { color: #ef4444; filter: drop-shadow(0 0 4px #ef4444); }

    /* Fuel Level Selector */
    .fuel-selector {
        display: flex;
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.06);
        border-radius: 12px;
        overflow: hidden;
    }
    .fuel-option {
        flex: 1;
        text-align: center;
        padding: 12px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 700;
        color: #64748b;
        border-right: 1px solid rgba(255,255,255,0.05);
        transition: all 0.2s;
    }
    .fuel-option:last-child {
        border-right: none;
    }
    .fuel-option.active {
        background: linear-gradient(135deg, rgba(59,130,246,0.15), rgba(16,185,129,0.1));
        color: #34d399;
    }

    /* Tire Map Selector */
    .tire-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
    @media (max-width: 480px) {
        .tire-grid {
            grid-template-columns: 1fr;
        }
    }
    .tire-card {
        background: rgba(255,255,255,0.02);
        border: 1px solid rgba(255,255,255,0.06);
        border-radius: 12px;
        padding: 12px;
        width: 100%;
        box-sizing: border-box;
    }
    .tire-card.estepe {
        grid-column: span 2;
    }
    @media (max-width: 480px) {
        .tire-card.estepe {
            grid-column: span 1;
        }
    }
    .tire-title {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--text-muted);
        margin-bottom: 8px;
    }
    .tire-status-btns {
        display: flex;
        gap: 6px;
    }
    .tire-status-btn {
        flex: 1;
        border: 1px solid rgba(255,255,255,0.06);
        border-radius: 6px;
        padding: 6px;
        font-size: 10px;
        font-weight: 700;
        cursor: pointer;
        background: rgba(255,255,255,0.02);
        color: #64748b;
        transition: all 0.15s;
        text-align: center;
    }
    .tire-status-btn.active.ok { background: rgba(16,185,129,0.15); color: #34d399; border-color: #10b981; }
    .tire-status-btn.active.atencao { background: rgba(245,158,11,0.15); color: #fbbf24; border-color: #f59e0b; }
    .tire-status-btn.active.reprovado { background: rgba(239,68,68,0.15); color: #f87171; border-color: #ef4444; }

a{text-decoration:none;color:inherit;}

/* ── Hero ── */
.hero{padding:60px 24px 40px;text-align:center;position:relative;overflow:hidden;}
.hero::before{content:'';position:fixed;inset:0;background:radial-gradient(ellipse at 50% 0%,rgba(59,130,246,0.12) 0%,transparent 60%);pointer-events:none;}
.hero-badge{display:inline-flex;align-items:center;gap:8px;background:rgba(59,130,246,0.1);border:1px solid rgba(59,130,246,0.2);color:#60a5fa;padding:6px 16px;border-radius:20px;font-size:12px;font-weight:600;margin-bottom:20px;}
.hero h1{font-size:clamp(28px,5vw,48px);font-weight:800;color:#f8fafc;letter-spacing:-1px;line-height:1.2;margin-bottom:12px;}
.hero p{font-size:16px;color:var(--text-muted);max-width:500px;margin:0 auto 36px;}

/* ── Search ── */
.search-wrap{max-width:620px;margin:0 auto;}
.search-hint{font-size:12px;color:var(--text-muted);margin-top:16px;text-align:center;}

/* ── Placa Mercosul ── */
.placa-container{display:flex;flex-direction:column;align-items:center;gap:20px;}
.placa-mercosul{width:380px;max-width:90vw;background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 8px 40px rgba(0,0,0,0.5),0 0 0 3px #c8c8c8;position:relative;cursor:text;transition:transform 0.2s,box-shadow 0.2s;}
.placa-mercosul:hover{transform:scale(1.02);box-shadow:0 12px 50px rgba(0,0,0,0.6),0 0 0 3px #c8c8c8;}
.placa-mercosul:focus-within{transform:scale(1.03);box-shadow:0 12px 50px rgba(59,130,246,0.3),0 0 0 3px #3b82f6;}
.placa-top{background:linear-gradient(135deg,#003399,#0044cc);height:32px;display:flex;align-items:center;justify-content:space-between;padding:0 16px;position:relative;}
.placa-top::after{content:'';position:absolute;bottom:0;left:0;right:0;height:1px;background:rgba(255,255,255,0.15);}
.placa-country{display:flex;align-items:center;gap:6px;}
.placa-flag{width:22px;height:16px;border-radius:2px;background:linear-gradient(180deg,#009c3b 0%,#009c3b 33%,#ffdf00 33%,#ffdf00 66%,#002776 66%,#002776 100%);position:relative;}
.placa-flag::after{content:'';position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:8px;height:8px;border-radius:50%;border:1px solid #009c3b;}
.placa-country-text{font-size:10px;font-weight:800;color:#fff;letter-spacing:2px;text-transform:uppercase;}
.placa-mercosur-logo{font-size:9px;color:rgba(255,255,255,0.7);font-weight:600;letter-spacing:1px;}
.placa-body{padding:10px 16px 14px;display:flex;align-items:center;justify-content:center;min-height:72px;position:relative;}
.placa-input-wrap{position:relative;width:100%;text-align:center;}
.placa-input{width:100%;text-align:center;font-family:'FE-Schrift',Oswald,Impact,'Arial Black',sans-serif;font-size:clamp(42px,10vw,58px);font-weight:700;color:#1a1a1a;letter-spacing:10px;text-transform:uppercase;background:none;border:none;outline:none;padding:0;caret-color:#3b82f6;}
.placa-input::placeholder{color:#d1d5db;letter-spacing:8px;font-size:clamp(28px,6vw,36px);}
.placa-input::-ms-input-placeholder{color:#d1d5db;}
.placa-dots{display:flex;justify-content:center;gap:6px;margin-top:4px;}
.placa-dot{width:6px;height:6px;border-radius:50%;background:#e2e8f0;transition:background 0.2s,transform 0.2s;}
.placa-dot.filled{background:#3b82f6;transform:scale(1.2);}
.placa-dot.active{background:#f59e0b;animation:dotPulse 0.8s ease-in-out infinite;}
@keyframes dotPulse{0%,100%{transform:scale(1);}50%{transform:scale(1.4);}}
.placa-search-btn{padding:16px 40px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:none;color:#fff;font-family:inherit;font-size:15px;font-weight:700;cursor:pointer;border-radius:12px;transition:all 0.2s;box-shadow:0 4px 20px rgba(59,130,246,0.3);display:flex;align-items:center;gap:8px;}
.placa-search-btn:hover{background:linear-gradient(135deg,#2563eb,#1d4ed8);transform:translateY(-1px);box-shadow:0 6px 24px rgba(59,130,246,0.4);}
.placa-search-btn:disabled{opacity:0.5;cursor:not-allowed;transform:none;}
@media(max-width:420px){.placa-mercosul{width:100%;}.placa-input{letter-spacing:6px;font-size:36px;}}

/* ── Content ── */
.container{max-width:960px;margin:0 auto;padding:0 24px 60px;}

/* ── Results ── */
.results-grid{display:grid;gap:16px;margin-top:32px;}
.result-card{background:var(--bg-card);border:1px solid var(--border);border-radius:16px;padding:20px;display:flex;align-items:center;justify-content:space-between;gap:16px;transition:all 0.2s;cursor:pointer;}
.result-card:hover{border-color:rgba(59,130,246,0.3);background:rgba(30,43,74,0.8);transform:translateY(-1px);}
.result-left{display:flex;align-items:center;gap:16px;}
.result-icon{width:48px;height:48px;border-radius:12px;background:rgba(59,130,246,0.1);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
.result-os{font-size:18px;font-weight:800;color:#f8fafc;}
.result-name{font-size:14px;color:var(--text-muted);margin-top:2px;}
.result-vehicle{font-size:12px;color:#475569;margin-top:2px;}
.result-right{display:flex;align-items:center;gap:20px;}
.result-placa{font-family:monospace;background:rgba(255,255,255,0.08);padding:6px 12px;border-radius:8px;font-size:14px;font-weight:700;letter-spacing:2px;}
/* ── Miniature Plate and Rating Badge ── */
.mini-placa-mercosul {
    width: 90px;
    background: #fff;
    border-radius: 6px;
    border: 1.5px solid #cbd5e1;
    overflow: hidden;
    display: inline-flex;
    flex-direction: column;
    align-items: center;
    box-shadow: 0 4px 10px rgba(0,0,0,0.3);
    margin-right: 4px;
}
.mini-placa-top {
    width: 100%;
    background: #0022a0;
    height: 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 4px;
}
.mini-placa-country {
    font-size: 5px;
    font-weight: 800;
    color: #fff;
    transform: scale(0.8);
    transform-origin: left center;
}
.mini-placa-mercosur {
    font-size: 4px;
    font-weight: 600;
    color: #fff;
    transform: scale(0.8);
    transform-origin: right center;
}
.mini-placa-value {
    font-family: monospace;
    font-size: 11px;
    font-weight: 900;
    color: #0f172a;
    letter-spacing: 0.5px;
    padding: 1px 0;
    line-height: 1.1;
}
@keyframes pulse-yellow {
    0%, 100% { box-shadow: 0 0 4px rgba(245,158,11,0.3); transform: scale(1); }
    50% { box-shadow: 0 0 12px rgba(245,158,11,0.6); transform: scale(1.05); }
}
.result-total{font-size:16px;font-weight:700;color:var(--green);}
.btn-view{padding:8px 18px;background:rgba(59,130,246,0.15);border:1px solid rgba(59,130,246,0.3);border-radius:10px;color:#60a5fa;font-size:13px;font-weight:600;cursor:pointer;transition:all 0.15s;white-space:nowrap;}
.btn-view:hover{background:rgba(59,130,246,0.25);}

/* ── OS Detail ── */
.os-detail{background:var(--bg-card);border:1px solid var(--border);border-radius:20px;overflow:hidden;margin-top:32px;}
.os-header{background:linear-gradient(135deg,rgba(30,43,74,0.9),rgba(15,23,42,0.9));padding:28px 80px 28px 32px;border-bottom:1px solid var(--border);position:relative;}
.os-header-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;gap:12px;}
.os-number{font-size:28px;font-weight:800;color:#f8fafc;}
.os-header-info{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:16px;}
.os-info-item .label{font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;letter-spacing:0.5px;}
.os-info-item .value{font-size:14px;font-weight:600;color:var(--text);margin-top:3px;}
.os-body{padding:28px 32px;}
.os-grid{display:grid;grid-template-columns:1.2fr 2fr;gap:32px;}

/* ── Timeline ── */
.timeline{position:relative;padding-left:28px;}
.timeline::before{content:'';position:absolute;left:10px;top:6px;bottom:6px;width:2px;background:rgba(255,255,255,0.1);}
.tl-item{position:relative;margin-bottom:20px;padding-bottom:0;}
.tl-dot{position:absolute;left:-23px;top:4px;width:14px;height:14px;border-radius:50%;background:rgba(255,255,255,0.1);border:2px solid rgba(255,255,255,0.2);transition:all 0.3s;}
.tl-item.done .tl-dot{background:var(--green);border-color:var(--green);box-shadow:0 0 10px rgba(16,185,129,0.4);}
.tl-item.current .tl-dot{background:var(--orange);border-color:var(--orange);box-shadow:0 0 10px rgba(245,158,11,0.4);animation:pulse-dot 2s infinite;}
@keyframes pulse-dot{0%,100%{box-shadow:0 0 6px rgba(245,158,11,0.3);}50%{box-shadow:0 0 14px rgba(245,158,11,0.6);}}
.tl-title{font-size:13px;font-weight:700;color:var(--text);}
.tl-sub{font-size:11px;color:var(--text-muted);margin-top:2px;}
.tl-time{font-size:11px;color:var(--text-muted);margin-top:4px;}
/* ── Horizontal Timeline ── */
.hz-timeline {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    margin-bottom: 28px;
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 24px 20px;
    overflow-x: auto;
    scrollbar-width: none; /* Hide scrollbar for Firefox */
}
.hz-timeline::-webkit-scrollbar {
    display: none; /* Hide scrollbar for Chrome/Safari */
}
.hz-item {
    flex: 1;
    min-width: 130px;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    position: relative;
}
/* Horizontal line connecting dots */
.hz-item::after {
    content: '';
    position: absolute;
    top: 9px;
    left: 50%;
    width: 100%;
    height: 2px;
    background: rgba(255, 255, 255, 0.08);
    z-index: 1;
}
.hz-item:last-child::after {
    display: none;
}
/* Active line color */
.hz-item.done::after {
    background: var(--green);
}
.hz-item.current::after {
    background: linear-gradient(to right, var(--orange), rgba(255,255,255,0.08));
}
.hz-dot {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.05);
    border: 3px solid rgba(255, 255, 255, 0.12);
    margin-bottom: 12px;
    z-index: 2;
    transition: all 0.3s;
}
.hz-item.done .hz-dot {
    background: var(--green);
    border-color: rgba(16, 185, 129, 0.3);
    box-shadow: 0 0 10px rgba(16, 185, 129, 0.4);
}
.hz-item.current .hz-dot {
    background: var(--orange);
    border-color: rgba(245, 158, 11, 0.3);
    box-shadow: 0 0 14px rgba(245, 158, 11, 0.6);
    animation: hz-pulse-dot 2s infinite;
}
@keyframes hz-pulse-dot {
    0%, 100% { transform: scale(1); box-shadow: 0 0 6px rgba(245, 158, 11, 0.3); }
    50% { transform: scale(1.15); box-shadow: 0 0 16px rgba(245, 158, 11, 0.6); }
}
.hz-title {
    font-size: 12px;
    font-weight: 700;
    color: var(--text);
    margin-bottom: 4px;
    line-height: 1.3;
}
.hz-sub {
    font-size: 10px;
    color: var(--text-muted);
    line-height: 1.3;
}
.hz-time {
    font-size: 9px;
    color: var(--text-muted);
    margin-top: 4px;
    font-family: monospace;
}

/* ── Status Badge Big ── */
.status-badge-big{display:inline-flex;align-items:center;gap:8px;padding:6px 16px;border-radius:20px;font-size:13px;font-weight:700;}
.status-badge-big.open{background:rgba(245,158,11,0.15);color:#fbbf24;border:1px solid rgba(245,158,11,0.2);}
.status-badge-big.progress{background:rgba(59,130,246,0.15);color:#60a5fa;border:1px solid rgba(59,130,246,0.2);}
.status-badge-big.done{background:rgba(16,185,129,0.15);color:#34d399;border:1px solid rgba(16,185,129,0.2);}
.status-badge-big.unknown{background:rgba(100,116,139,0.15);color:#94a3b8;border:1px solid rgba(100,116,139,0.2);}

/* ── Items Table ── */
.section-title{font-size:14px;font-weight:700;color:#f8fafc;margin-bottom:12px;display:flex;align-items:center;gap:8px;}
table.items-table{width:100%;border-collapse:collapse;margin-bottom:24px;}
table.items-table th{padding:9px 12px;text-align:left;font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.4px;border-bottom:1px solid var(--border);}
table.items-table td{padding:10px 12px;border-bottom:1px solid rgba(255,255,255,0.04);font-size:13px;color:var(--text);vertical-align:middle;}
table.items-table tr:last-child td{border-bottom:none;}

/* Total box */
.total-box{background:linear-gradient(135deg,rgba(59,130,246,0.15),rgba(16,185,129,0.1));border:1px solid rgba(59,130,246,0.2);border-radius:14px;padding:20px 24px;display:flex;justify-content:space-between;align-items:center;margin-top:24px;}
.total-label{font-size:13px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;}
.total-value{font-size:28px;font-weight:800;color:#f8fafc;}

/* Obs card */
.obs-card{background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:12px;padding:16px;margin-top:16px;}
.obs-title{font-size:12px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px;}
.obs-text{font-size:13px;color:var(--text);white-space:pre-wrap;}

/* ── Footer ── */
.footer{text-align:center;padding:32px 24px;border-top:1px solid var(--border);color:var(--text-muted);font-size:12px;}

/* ── Responsive ── */
@media(max-width:768px){
    .os-grid{grid-template-columns:1fr;}
    .result-card{flex-direction:column;align-items:flex-start;}
    .result-right{justify-content:space-between;width:100%;}
}

/* ── Modal Overlay for OS Details ── */
.modal-overlay{
    position: fixed;
    inset: 0;
    background: rgba(10, 14, 26, 0.85);
    backdrop-filter: blur(12px);
    z-index: 1000;
    overflow-y: auto;
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding: 40px 24px;
    animation: fadeInModal 0.2s ease-out;
}
@keyframes fadeInModal {
    from { opacity: 0; }
    to { opacity: 1; }
}
.os-detail.modal-content{
    position: relative;
    width: 100%;
    max-width: 960px;
    margin-top: 0;
    box-shadow: 0 20px 50px rgba(0,0,0,0.6);
    border: 1px solid rgba(255,255,255,0.1);
    animation: slideUpModal 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes slideUpModal {
    from { transform: translateY(30px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
.modal-close-btn{
    position: absolute;
    top: 20px;
    right: 24px;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: rgba(255,255,255,0.06);
    border: 1px solid rgba(255,255,255,0.1);
    color: #f8fafc;
    font-size: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
    z-index: 10;
    text-decoration: none;
    line-height: 1;
}
.modal-close-btn:hover{
    background: rgba(239,68,68,0.2);
    border-color: rgba(239,68,68,0.3);
    color: #ef4444;
    transform: scale(1.05);
}

/* ── Print Media Styles ── */
@media print {
    body { background: #fff !important; color: #000 !important; font-size: 12px; }
    .hero, .footer, .placa-container, .search-hint, .chat-form, .rating-form, .btn-print, .placa-mercosul, .results-grid, #clientChatFormBlock, .modal-close-btn, .client-tabs-nav { display: none !important; }
    .client-tab-content { display: block !important; }
    .modal-overlay {
        position: static !important;
        background: none !important;
        backdrop-filter: none !important;
        padding: 0 !important;
        z-index: auto !important;
        overflow: visible !important;
        display: block !important;
    }
    .container { max-width: 100% !important; padding: 0 !important; margin: 0 !important; }
    .os-detail.modal-content { border: none !important; background: none !important; box-shadow: none !important; margin-top: 0 !important; max-width: 100% !important; }
    .os-header { background: none !important; border-bottom: 2px solid #000 !important; color: #000 !important; padding: 0 0 15px !important; }
    .os-number { color: #000 !important; }
    .os-info-item .value { color: #000 !important; }
    .os-body { padding: 15px 0 !important; }
    .os-grid { grid-template-columns: 1fr !important; gap: 20px !important; }
    .section-title { color: #000 !important; border-bottom: 1px solid #ccc !important; padding-bottom: 5px !important; margin-top: 20px !important; }
    .items-table th { color: #000 !important; border-bottom: 1px solid #000 !important; }
    .items-table td { color: #000 !important; border-bottom: 1px solid #ddd !important; }
    .total-box { border: 2px solid #000 !important; background: none !important; color: #000 !important; margin-top: 15px !important; }
    .total-value { color: #000 !important; }
    .timeline::before { background: #ccc !important; }
    .tl-dot { border-color: #000 !important; }
    .tl-item.done .tl-dot { background: #000 !important; }
    .tl-title { color: #000 !important; }
    .tl-sub { color: #555 !important; }
    .obs-card { border: 1px solid #ccc !important; background: none !important; color: #000 !important; }
    .obs-title { color: #333 !important; }
    .obs-text { color: #000 !important; }
    .os-photo-link img { border: 1px solid #000 !important; }
}
</style>
</head>
<body>

<!-- Hero / Search Section -->
<div class="hero">
    <div class="hero-badge">🔧 <?= $tenantName ?></div>
    <h1>Acompanhe sua<br>Ordem de Serviço</h1>
    <p>Informe a placa do seu veículo para verificar o status do serviço em tempo real.</p>

    <div class="search-wrap">
        <form method="GET" action="/cliente" id="placaForm">
            <div class="placa-container">
                <div class="placa-mercosul" onclick="document.getElementById('placaInput').focus()">
                    <div class="placa-top">
                        <div class="placa-country">
                            <div class="placa-flag"></div>
                            <span class="placa-country-text">BRASIL</span>
                        </div>
                        <span class="placa-mercosur-logo">MERCOSUL</span>
                    </div>
                    <div class="placa-body">
                        <div class="placa-input-wrap">
                            <input
                                type="text"
                                name="q"
                                class="placa-input"
                                id="placaInput"
                                placeholder="ABC1D23"
                                value="<?= htmlspecialchars($searchQuery) ?>"
                                autocomplete="off"
                                maxlength="7"
                                required
                            />
                            <div class="placa-dots" id="placaDots">
                                <div class="placa-dot"></div>
                                <div class="placa-dot"></div>
                                <div class="placa-dot"></div>
                                <div class="placa-dot"></div>
                                <div class="placa-dot"></div>
                                <div class="placa-dot"></div>
                                <div class="placa-dot"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <button type="submit" class="placa-search-btn" id="placaBtn" disabled>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    Buscar OS
                </button>
            </div>
        </form>
        <div class="search-hint">💡 Digite a placa do veículo (Formatos: ABC-1234 ou ABC1D23)</div>
    </div>
</div>

<script>
(function(){
    const input = document.getElementById('placaInput');
    const dots = document.querySelectorAll('#placaDots .placa-dot');
    const btn = document.getElementById('placaBtn');
    
    input.addEventListener('input', function(e) {
        let v = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        if (v.length > 7) v = v.slice(0, 7);
        
        let masked = '';
        for (let i = 0; i < v.length && i < 7; i++) {
            const c = v[i];
            if (i < 3) {
                if (/[A-Z]/.test(c)) masked += c;
                else break;
            } else if (i === 3) {
                if (/[0-9]/.test(c)) masked += c;
                else break;
            } else if (i === 4) {
                if (/[A-Z0-9]/.test(c)) masked += c;
                else break;
            } else {
                if (/[0-9]/.test(c)) masked += c;
                else break;
            }
        }
        
        this.value = masked;
        
        dots.forEach((dot, i) => {
            dot.classList.remove('filled', 'active');
            if (i < masked.length) dot.classList.add('filled');
            else if (i === masked.length) dot.classList.add('active');
        });
        
        btn.disabled = masked.length < 7;
    });
    
    if (input.value) input.dispatchEvent(new Event('input'));
    setTimeout(() => { if (!input.value) input.focus(); }, 300);
})();
</script>

<!-- Results -->
<div class="container">

    <?php if ($hasSearch && empty($searchResults)): ?>
    <div style="text-align:center;padding:48px 24px;color:var(--text-muted);">
        <div style="font-size:48px;margin-bottom:16px;">🔍</div>
        <h3 style="color:var(--text);font-size:18px;margin-bottom:8px;">Nenhuma OS encontrada</h3>
        <p>Não encontramos registros para "<strong style="color:var(--text);"><?= htmlspecialchars($searchQuery) ?></strong>".</p>
        <p style="margin-top:8px;font-size:13px;">Verifique a placa ou tente buscar pelo nome completo.</p>
    </div>

    <?php elseif ($hasSearch && !empty($searchResults)): ?>
    <div class="results-grid">
        <?php foreach ($searchResults as $row):
            $sChar = strtoupper(trim($row['status_os'] ?? ''));
            $unreadCount = 0;
            try {
                $stUnread = $db->prepare("SELECT COUNT(*) FROM os_messages WHERE tenant_id = ? AND cod_ven = ? AND sender_type = 'oficina' AND read_cliente = false");
                $stUnread->execute([$tenantId, $row['cod_ven']]);
                $unreadCount = intval($stUnread->fetchColumn());
            } catch(Exception $e) {}
            
            $ratingVal = null;
            try {
                $stRate = $db->prepare("SELECT nota FROM avaliacoes WHERE tenant_id = ? AND cod_ven = ? LIMIT 1");
                $stRate->execute([$tenantId, $row['cod_ven']]);
                $ratingVal = $stRate->fetchColumn();
            } catch(Exception $e) {}
            $sLabel = match($sChar) {
                'A' => 'Em Aberto', 'F' => 'Faturado', 'C' => 'Cancelado',
                'U' => 'Em Uso',   'D' => 'Diferido',  default => 'Aberta'
            };
            $sIcon = match($sChar) {
                'F' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
                'C' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
                'A' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
                'D' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#8b5cf6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>',
                default => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 1v4M12 19v4M4.22 4.22l2.83 2.83M16.95 16.95l2.83 2.83M1 12h4M19 12h4M4.22 19.78l2.83-2.83M16.95 7.05l2.83-2.83"/></svg>',
            };
            $iconBg = match($sChar) {
                'F' => 'rgba(16,185,129,0.15)', 'C' => 'rgba(239,68,68,0.15)',
                'A' => 'rgba(245,158,11,0.15)', 'D' => 'rgba(139,92,246,0.15)',
                default => 'rgba(100,116,139,0.15)',
            };
        ?>
        <a href="/cliente?q=<?= urlencode($searchQuery) ?>&os=<?= $row['cod_ven'] ?>" class="result-card">
            <div class="result-left">
                <div class="result-icon" style="background:<?= $iconBg ?>"><?= $sIcon ?></div>
                <div>
                    <div class="result-os">OS #<?= htmlspecialchars($row['cod_ven']) ?></div>
                    <div class="result-name"><?= htmlspecialchars($row['cliente_nome'] ?? '—') ?></div>
                    <div class="result-vehicle"><?= htmlspecialchars(trim(($row['veiculo'] ?? '') . ' ' . ($row['modelo'] ?? ''))) ?: '—' ?></div>
                </div>
            </div>
            <div class="result-right">
                <div class="mini-placa-mercosul">
                    <div class="mini-placa-top">
                        <span class="mini-placa-country">BRASIL</span>
                        <span class="mini-placa-mercosur">MERCOSUL</span>
                    </div>
                    <div class="mini-placa-value"><?= htmlspecialchars($row['placa'] ?? '—') ?></div>
                </div>
                <span class="result-total">R$ <?= number_format((float)($row['total_geral'] ?? 0), 2, ',', '.') ?></span>
                <div style="display:flex;flex-direction:column;align-items:flex-end;justify-content:center;gap:6px;margin-top:6px;">
                    <span class="btn-view">Ver detalhes →</span>
                    
                    <div style="display:flex;align-items:center;gap:6px;">
                        <?php if ($unreadCount > 0): ?>
                        <span class="unread-badge" style="background:#ef4444;color:#fff;font-size:11px;font-weight:700;padding:4px 8px;border-radius:12px;display:inline-flex;align-items:center;gap:4px;box-shadow:0 0 8px rgba(239,68,68,0.4);">
                            💬 <?= $unreadCount ?>
                        </span>
                        <?php endif; ?>
                        
                        <?php if ($sChar === 'F'): ?>
                            <?php if ($ratingVal): ?>
                            <span class="rating-badge" style="background:rgba(251,191,36,0.15);color:#fbbf24;font-size:11px;font-weight:700;padding:4px 8px;border-radius:12px;display:inline-flex;align-items:center;gap:4px;border:1px solid rgba(251,191,36,0.25);">
                                ★ <?= intval($ratingVal) ?>
                            </span>
                            <?php else: ?>
                            <span class="rating-badge" style="background:rgba(245,158,11,0.18);color:#f59e0b;font-size:11px;font-weight:700;padding:4px 8px;border-radius:12px;display:inline-flex;align-items:center;gap:4px;border:1px solid rgba(245,158,11,0.3);animation:pulse-yellow 2s infinite;" title="Avaliar serviço">
                                ⭐ Avaliar
                            </span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- OS DETAIL -->
    <?php if ($hasOS):
        $os = $selectedOS;
        $sChar2 = strtoupper(trim($os['status_os'] ?? ''));
        $sText = match($sChar2) {
            'A' => 'Em Aberto', 'F' => 'Faturado', 'C' => 'Cancelado',
            'U' => 'Em Uso',   'D' => 'Diferido',  default => 'Aberta'
        };
        $sBadgeClass = match($sChar2) {
            'A' => 'open', 'F' => 'done', 'C' => 'cancelled', 'D' => 'progress', default => 'unknown'
        };
        $isFaturado  = $sChar2 === 'F';
        $isCancelado = $sChar2 === 'C';
        $isAberto    = $sChar2 === 'A';

        // Kanban stages mapping
        $stagesOrder = ['entrada', 'diagnostico', 'aprovado', 'execucao', 'aguard_peca', 'pronto', 'entregue'];
        $stagesLabels = [
            'entrada' => 'Recebimento do Veículo',
            'diagnostico' => 'Diagnóstico Técnico',
            'aprovado' => 'Orçamento Aprovado',
            'execucao' => 'Serviço em Execução',
            'aguard_peca' => 'Aguardando Peças',
            'pronto' => 'Pronto para Retirada',
            'entregue' => 'Veículo Entregue'
        ];
        $stagesDesc = [
            'entrada' => 'Veículo registrado na oficina, aguardando análise inicial.',
            'diagnostico' => 'Mecânico realizando diagnóstico dos problemas relatados.',
            'aprovado' => 'Orçamento e serviços aprovados. Aguardando início dos trabalhos.',
            'execucao' => 'Trabalhos mecânicos em andamento.',
            'aguard_peca' => 'Serviço pausado temporariamente, aguardando chegada de peças.',
            'pronto' => '🎉 Seu veículo está pronto! Pode vir retirá-lo na oficina.',
            'entregue' => 'OS finalizada, pagamento efetuado e veículo entregue.'
        ];

        $currentStageIndex = array_search($kanbanStage, $stagesOrder);
        if ($currentStageIndex === false) {
            $currentStageIndex = 0;
        }
    ?>
    <div class="modal-overlay" onclick="closeOsModal()">
        <div class="os-detail modal-content" onclick="event.stopPropagation()">
            <!-- Close button -->
            <a href="/cliente?q=<?= urlencode($searchQuery) ?>" class="modal-close-btn" title="Fechar">&times;</a>
            <div class="os-header">
            <div class="os-header-top">
                <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
                    <div class="os-number">OS #<?= htmlspecialchars($os['cod_ven']) ?></div>
                    <span class="status-badge-big <?= $sBadgeClass ?>">
                        <?php
                        if ($isFaturado)       echo '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg> ';
                        elseif ($isCancelado)  echo '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg> ';
                        elseif ($isAberto)     echo '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> ';
                        else                   echo '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 1v4M12 19v4"/></svg> ';
                        echo htmlspecialchars($sText);
                        ?>
                    </span>
                </div>
                <button onclick="window.print()" class="btn-print" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12);color:#f8fafc;padding:8px 16px;border-radius:10px;font-size:12px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;transition:all 0.15s;" onmouseover="this.style.background='rgba(255,255,255,0.12)'" onmouseout="this.style.background='rgba(255,255,255,0.06)'">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    Imprimir OS
                </button>
            </div>
            <div class="os-header-info">
                <div class="os-info-item">
                    <div class="label">Cliente</div>
                    <div class="value"><?= htmlspecialchars($os['cliente_nome'] ?? '—') ?></div>
                </div>
                <div class="os-info-item">
                    <div class="label">Veículo</div>
                    <div class="value"><?= htmlspecialchars(trim(($os['veiculo'] ?? '') . ' ' . ($os['modelo'] ?? ''))) ?: '—' ?></div>
                </div>
                <div class="os-info-item">
                    <div class="label">Placa</div>
                    <div class="value" style="font-family:monospace;font-size:16px;letter-spacing:2px;"><?= htmlspecialchars($os['placa'] ?? '—') ?></div>
                </div>
                <div class="os-info-item">
                    <div class="label">KM</div>
                    <div class="value"><?= $os['km'] ? number_format((float)$os['km'], 0, ',', '.') . ' km' : '—' ?></div>
                </div>
                <div class="os-info-item">
                    <div class="label">Entrada</div>
                    <div class="value" style="margin-bottom:12px;"><?= $os['data_hora_ven'] ? date('d/m/Y H:i', strtotime($os['data_hora_ven'])) : '—' ?></div>
                    
                    <?php if ($isFaturado): ?>
                        <div class="label" style="color:#10b981;border-top:1px solid rgba(255,255,255,0.05);padding-top:8px;">✔ Faturado em</div>
                        <div class="value" style="color:#34d399;font-weight:700;">
                            <?= $os['dtmudanca'] ? date('d/m/Y H:i', strtotime($os['dtmudanca'])) : ($os['data_entrega'] ? date('d/m/Y', strtotime($os['data_entrega'])) : '—') ?>
                        </div>
                    <?php elseif ($isCancelado): ?>
                        <div class="label" style="color:#ef4444;border-top:1px solid rgba(255,255,255,0.05);padding-top:8px;">✖ Cancelado em</div>
                        <div class="value" style="color:#f87171;font-weight:700;">
                            <?= $os['dtmudanca'] ? date('d/m/Y H:i', strtotime($os['dtmudanca'])) : '—' ?>
                        </div>
                    <?php else: ?>
                        <div class="label" style="border-top:1px solid rgba(255,255,255,0.05);padding-top:8px;">Previsão de Entrega</div>
                        <div class="value" style="color:#fbbf24;"><?= $os['data_entrega'] ? date('d/m/Y H:i', strtotime($os['data_entrega'])) : 'A definir' ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="os-body">
            <?php if ($useHorizontalTimeline): ?>
            <!-- Horizontal Timeline (Etapas) no topo -->
            <div class="hz-timeline">
                <?php foreach ($stagesOrder as $index => $stKey): 
                    $statusClass = '';
                    if ($index < $currentStageIndex) {
                        $statusClass = 'done';
                    } elseif ($index === $currentStageIndex) {
                        $statusClass = 'current';
                    }
                ?>
                    <div class="hz-item <?= $statusClass ?>">
                        <div class="hz-dot"></div>
                        <div class="hz-title"><?= $stagesLabels[$stKey] ?></div>
                        <div class="hz-sub"><?= $stagesDesc[$stKey] ?></div>
                        <?php if ($index === 0 && $os['data_hora_ven']): ?>
                            <div class="hz-time"><?= date('d/m/Y H:i', strtotime($os['data_hora_ven'])) ?></div>
                        <?php elseif ($index === $currentStageIndex && $os['dtmudanca'] && $index > 0): ?>
                            <div class="hz-time">Atualizado: <?= date('d/m/Y H:i', strtotime($os['dtmudanca'])) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Client Portal Tabs Bar -->
            <div class="client-tabs-nav" style="display:flex;gap:6px;background:rgba(255,255,255,.03);padding:4px;border-radius:12px;border:1px solid rgba(255,255,255,.05);margin-bottom:24px;overflow-x:auto;">
                <button class="client-tab-btn active" onclick="switchClientPortalTab('valores', this)" style="padding:10px 18px;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;background:#3b82f6;color:#fff;transition:all .15s;white-space:nowrap;display:flex;align-items:center;gap:6px;">💰 Itens &amp; Valores</button>
                <button class="client-tab-btn" onclick="switchClientPortalTab('acompanhamento', this)" style="padding:10px 18px;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;background:transparent;color:#94a3b8;transition:all .15s;white-space:nowrap;display:flex;align-items:center;gap:6px;">💬 Mensagens</button>
                <button class="client-tab-btn" onclick="switchClientPortalTab('inspecao', this)" style="padding:10px 18px;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;background:transparent;color:#94a3b8;transition:all .15s;white-space:nowrap;display:flex;align-items:center;gap:6px;">🔍 Inspeção Visual</button>
                <button class="client-tab-btn" onclick="switchClientPortalTab('fotos', this)" style="padding:10px 18px;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;background:transparent;color:#94a3b8;transition:all .15s;white-space:nowrap;display:flex;align-items:center;gap:6px;">📷 Fotos</button>
            </div>

            <!-- Tab: Valores -->
            <div id="client-tab-valores" class="client-tab-content" style="display:block;">
                <div class="os-grid">
                    <!-- Left: Parts -->
                    <div>
                        <div class="section-title">🔩 Peças Utilizadas</div>
                        <table class="items-table">
                            <thead><tr>
                                <th>Peça / Produto</th>
                                <th style="text-align:right;">Qtd</th>
                                <th style="text-align:right;">Total</th>
                            </tr></thead>
                            <tbody>
                            <?php if (empty($osItens)): ?>
                                <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:16px 0;">Nenhuma peça registrada.</td></tr>
                            <?php else: ?>
                                <?php foreach ($osItens as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['descricao'] ?? '—') ?></td>
                                    <td style="text-align:right;"><?= $item['quant'] ?></td>
                                    <td style="text-align:right;font-weight:600;">R$ <?= number_format((float)($item['valor'] ?? 0) * (float)($item['quant'] ?? 1), 2, ',', '.') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Right: Services + Total + Rating -->
                    <div>
                        <div class="section-title">🛠️ Serviços &amp; Mão de Obra</div>
                        <table class="items-table">
                            <thead><tr>
                                <th>Serviço</th>
                                <th>Mecânico</th>
                                <th style="text-align:right;">Total</th>
                            </tr></thead>
                            <tbody>
                            <?php if (empty($osServicos)): ?>
                                <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:16px 0;">Nenhum serviço registrado.</td></tr>
                            <?php else: ?>
                                <?php foreach ($osServicos as $serv): ?>
                                <tr>
                                    <td><?= htmlspecialchars($serv['descricao'] ?? '—') ?></td>
                                    <td><?= htmlspecialchars($serv['tecnico_nome'] ?? 'Oficina') ?></td>
                                    <td style="text-align:right;font-weight:600;">R$ <?= number_format((float)($serv['total'] ?? 0), 2, ',', '.') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>

                        <div class="total-box">
                            <div>
                                <div class="total-label">Total Geral da OS</div>
                                <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">Peças + Mão de Obra</div>
                            </div>
                            <div class="total-value">R$ <?= number_format((float)($os['total_geral'] ?? 0), 2, ',', '.') ?></div>
                        </div>

                        <!-- Avaliação de Serviço -->
                        <?php if ($isFaturado || $kanbanStage === 'pronto' || $kanbanStage === 'entregue'): ?>
                        <div style="margin-top:28px;background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:14px;padding:20px;">
                            <div class="section-title" style="margin-bottom:12px;">⭐ Avaliar o Nosso Serviço</div>
                            
                            <?php if ($osAvaliacao && $osAvaliacao['respondido_em']): ?>
                                <div style="text-align:center;padding:10px 0;">
                                    <div style="font-size:24px;color:#fbbf24;margin-bottom:8px;letter-spacing:2px;">
                                        <?= str_repeat('★', $osAvaliacao['nota']) . str_repeat('☆', 5 - $osAvaliacao['nota']) ?>
                                    </div>
                                    <p style="font-size:13px;color:var(--text);font-style:italic;">"<?= htmlspecialchars($osAvaliacao['comentario'] ?? '') ?>"</p>
                                    <div style="font-size:10px;color:var(--text-muted);margin-top:8px;">Obrigado pelo seu feedback! Recebido em <?= date('d/m/Y H:i', strtotime($osAvaliacao['respondido_em'])) ?></div>
                                </div>
                            <?php else: ?>
                                <form method="POST" action="" class="rating-form">
                                    <input type="hidden" name="action" value="rate">
                                    <div style="display:flex;justify-content:center;gap:12px;margin-bottom:14px;">
                                        <?php for ($n=1; $n<=5; $n++): ?>
                                            <label style="cursor:pointer;font-size:28px;color:#475569;transition:color 0.15s;" onmouseover="highlightStars(<?= $n ?>)" onmouseout="resetStars()" onclick="setRating(<?= $n ?>)" id="star-<?= $n ?>">
                                                ★
                                                <input type="radio" name="nota" value="<?= $n ?>" required style="display:none;">
                                            </label>
                                        <?php endfor; ?>
                                    </div>
                                    <textarea name="comentario" placeholder="Deixe seu comentário sobre a sua experiência..." rows="2" style="width:100%;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:10px;padding:10px 14px;color:#fff;outline:none;font-family:inherit;font-size:13px;resize:none;margin-bottom:12px;" onfocus="this.style.borderColor='var(--primary)'" onblur="this.style.borderColor='rgba(255,255,255,0.08)'"></textarea>
                                    <button type="submit" style="width:100%;padding:10px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:none;border-radius:10px;color:#fff;font-weight:700;cursor:pointer;font-size:13px;transition:all 0.15s;">
                                        Enviar Avaliação
                                    </button>
                                </form>
                                <script>
                                    let selectedRating = 0;
                                    function highlightStars(n) {
                                        for (let i = 1; i <= 5; i++) {
                                            const star = document.getElementById('star-' + i);
                                            if (i <= n) star.style.color = '#fbbf24';
                                            else star.style.color = '#475569';
                                        }
                                    }
                                    function resetStars() {
                                        for (let i = 1; i <= 5; i++) {
                                            const star = document.getElementById('star-' + i);
                                            if (i <= selectedRating) star.style.color = '#fbbf24';
                                            else star.style.color = '#475569';
                                        }
                                    }
                                    function setRating(n) {
                                        selectedRating = n;
                                        highlightStars(n);
                                    }
                                </script>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Tab: Acompanhamento -->
            <div id="client-tab-acompanhamento" class="client-tab-content" style="display:none;">
                <?php 
                $showLeftCol = !$useHorizontalTimeline || !empty($os['defeito']) || !empty($os['obs']);
                ?>
                <div class="<?= $showLeftCol ? 'os-grid' : '' ?>" style="<?= !$showLeftCol ? 'max-width: 800px; margin: 0 auto;' : '' ?>">
                    <?php if ($showLeftCol): ?>
                    <!-- Left: Timeline + Obs -->
                    <div>
                        <?php if (!$useHorizontalTimeline): ?>
                        <div class="section-title">📍 Etapas do Serviço (Progresso)</div>
                        <div class="timeline">
                            <?php foreach ($stagesOrder as $index => $stKey): 
                                $statusClass = '';
                                if ($index < $currentStageIndex) {
                                    $statusClass = 'done';
                                } elseif ($index === $currentStageIndex) {
                                    $statusClass = 'current';
                                }
                            ?>
                                <div class="tl-item <?= $statusClass ?>">
                                    <div class="tl-dot"></div>
                                    <div class="tl-title"><?= $stagesLabels[$stKey] ?></div>
                                    <div class="tl-sub"><?= $stagesDesc[$stKey] ?></div>
                                    <?php if ($index === 0 && $os['data_hora_ven']): ?>
                                        <div class="tl-time"><?= date('d/m/Y H:i', strtotime($os['data_hora_ven'])) ?></div>
                                    <?php elseif ($index === $currentStageIndex && $os['dtmudanca'] && $index > 0): ?>
                                        <div class="tl-time">Atualizado: <?= date('d/m/Y H:i', strtotime($os['dtmudanca'])) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($os['defeito'])): ?>
                        <div class="obs-card" style="margin-top:20px;">
                            <div class="obs-title">🔎 Defeito Relatado</div>
                            <div class="obs-text"><?= htmlspecialchars($os['defeito']) ?></div>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($os['obs'])): ?>
                        <div class="obs-card">
                            <div class="obs-title">📝 Observações do Mecânico</div>
                            <div class="obs-text"><?= htmlspecialchars($os['obs']) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Right: Chat -->
                    <div>
                        <!-- Chat / Interação com a Oficina -->
                        <div id="clientChatFormBlock" style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:14px;padding:20px;display:flex;flex-direction:column;">
                            <div class="section-title" style="margin-bottom:14px;">💬 Mensagens &amp; Interações</div>
                            
                            <div style="max-height:260px;overflow-y:auto;margin-bottom:14px;padding-right:6px;display:flex;flex-direction:column;gap:10px;" id="clientChatLog">
                                <?php if (empty($osMessages)): ?>
                                    <div style="text-align:center;color:var(--text-muted);padding:24px;font-size:13px;">Nenhuma mensagem registrada. Envie uma mensagem abaixo para falar com a oficina.</div>
                                <?php else: ?>
                                    <?php foreach ($osMessages as $msg): 
                                        $isMe = $msg['sender_type'] === 'cliente';
                                    ?>
                                        <div style="align-self: <?= $isMe ? 'flex-end' : 'flex-start' ?>; max-width: 85%; background: <?= $isMe ? 'rgba(59,130,246,0.18)' : 'rgba(255,255,255,0.05)' ?>; border: 1px solid <?= $isMe ? 'rgba(59,130,246,0.25)' : 'var(--border)' ?>; border-radius: 12px; padding: 10px 14px; font-size: 13px; position:relative;">
                                            <div style="font-weight: 700; font-size: 10px; color: <?= $isMe ? '#60a5fa' : '#34d399' ?>; margin-bottom: 2px;">
                                                <?= $isMe ? 'Você (Cliente)' : htmlspecialchars($msg['sender_name'] ?: 'Oficina') ?>
                                            </div>
                                            <div style="color: var(--text); white-space: pre-wrap;"><?= htmlspecialchars($msg['message']) ?></div>
                                            <div style="font-size: 8px; color: var(--text-muted); text-align: right; margin-top: 4px;">
                                                <?= date('d/m H:i', strtotime($msg['created_at'])) ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            
                            <form method="POST" action="" class="chat-form">
                                <input type="hidden" name="action" value="send_message">
                                <div style="display:flex;gap:10px;">
                                    <input type="text" name="message" placeholder="Escreva uma mensagem..." required style="flex:1;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:10px;padding:10px 14px;color:#fff;outline:none;font-size:13px;" onfocus="this.style.borderColor='var(--primary)'" onblur="this.style.borderColor='rgba(255,255,255,0.08)'">
                                    <button type="submit" style="background:var(--primary);color:#fff;border:none;border-radius:10px;padding:0 18px;font-weight:600;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:13px;transition:all 0.15s;">
                                        Enviar
                                    </button>
                                </div>
                            </form>
                        </div>
                        <script>
                            const chatLog = document.getElementById('clientChatLog');
                            if (chatLog) chatLog.scrollTop = chatLog.scrollHeight;
                        </script>
                    </div>
                </div>
            </div>

            <!-- Tab: Inspeção Visual -->
            <div id="client-tab-inspecao" class="client-tab-content" style="display:none;">
                <?php if (!$hasInspection): ?>
                    <div style="text-align:center;padding:48px 24px;background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:16px;">
                        <div style="font-size:48px;margin-bottom:16px;">🔍</div>
                        <h4 style="color:#f8fafc;font-size:16px;margin-bottom:8px;">Inspeção Visual Não Realizada</h4>
                        <p style="color:var(--text-muted);font-size:13px;">A equipe técnica ainda não registrou a inspeção visual para esta Ordem de Serviço.</p>
                    </div>
                <?php elseif (empty($osInspecaoClient)): ?>
                    <div style="text-align:center;padding:48px 24px;background:rgba(16,185,129,0.05);border:1px solid rgba(16,185,129,0.2);border-radius:16px;color:#34d399;">
                        <div style="font-size:48px;margin-bottom:16px;">✅</div>
                        <h4 style="color:#f8fafc;font-size:16px;margin-bottom:8px;">Tudo em Conformidade!</h4>
                        <p style="color:var(--text-muted);font-size:13px;">A inspeção visual foi concluída e <strong>todos os itens verificados estão em perfeito estado (OK)</strong>.</p>
                    </div>
                <?php else: 
                    $dashLights = $GLOBALS['dashLights'];
                    $fuelOptions = [
                        'reserva' => 'Reserva',
                        '1/4' => '1/4',
                        '1/2' => '1/2',
                        '3/4' => '3/4',
                        'cheio' => 'Cheio'
                    ];
                    $tireItems = [
                        'Dianteiro Esquerdo' => 'Dianteiro Esquerdo (DE)',
                        'Dianteiro Direito' => 'Dianteiro Direito (DD)',
                        'Traseiro Esquerdo' => 'Traseiro Esquerdo (TE)',
                        'Traseiro Direito' => 'Traseiro Direito (TD)',
                        'Estepe' => 'Estepe / Reserva'
                    ];
                    $glassItems = [
                        'Parabrisa Dianteiro' => 'Parabrisa Dianteiro',
                        'Vidro Traseiro' => 'Vidro Traseiro'
                    ];
                ?>
                    <!-- Custom Visual Widgets Section (Client - Read-only) -->
                    <div class="dash-layout-grid" style="margin-bottom: 20px;">
                        <!-- Left Column: Painel & Combustivel -->
                        <div class="dash-column">
                            <!-- Dashboard warning lights -->
                            <div class="dash-panel">
                                <div class="dash-panel-title">💡 Alertas Acessos no Painel do Veículo:</div>
                                <div class="dash-lights-grid">
                                    <?php foreach ($dashLights as $dl):
                                        $curr = $osInspecaoClientAll['Painel||'.$dl['key']]['status'] ?? 'ok';
                                    ?>
                                        <div class="dash-light <?= $curr === 'reprovado' ? 'active' : '' ?> <?= $dl['class'] ?>" style="cursor:default;">
                                            <?= $dl['icon'] ?>
                                            <span class="dash-light-label"><?= $dl['label'] ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Fuel selection -->
                            <div class="dash-panel" style="display:flex; flex-direction:column; justify-content:space-between;">
                                <?php $currFuel = $osInspecaoClientAll['Combustível||Nível']['status'] ?? ''; ?>
                                <div class="dash-panel-title">⛽ Nível de Combustível:</div>
                                <div style="flex-grow:1; display:flex; align-items:center; justify-content:center;">
                                    <div class="fuel-selector" style="width:100%;">
                                    <?php foreach ($fuelOptions as $val => $lbl): ?>
                                        <div class="fuel-option <?= $currFuel === $val ? 'active' : '' ?>" style="cursor:default;">
                                            <?= $lbl ?>
                                        </div>
                                    <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column: Vidros & Pneus -->
                        <div class="dash-column">
                            <!-- Glass condition -->
                            <div class="dash-panel">
                                <div class="dash-panel-title">💎 Estado dos Vidros / Parabrisa:</div>
                                <div class="glass-grid">
                                    <?php foreach ($glassItems as $key => $label):
                                        $currGlass = $osInspecaoClientAll['Vidros||'.$key]['status'] ?? 'ok';
                                    ?>
                                        <div class="tire-card" style="padding:8px;">
                                            <div class="tire-title" style="font-size:10px;margin-bottom:6px;"><?= $label ?></div>
                                            <div class="tire-status-btns">
                                                <div class="tire-status-btn ok <?= $currGlass==='ok'?'active':'' ?>" style="padding:4px; font-size:9px; cursor:default;">Bom</div>
                                                <div class="tire-status-btn atencao <?= $currGlass==='atencao'?'active':'' ?>" style="padding:4px; font-size:9px; cursor:default;">Riscado</div>
                                                <div class="tire-status-btn reprovado <?= $currGlass==='reprovado'?'active':'' ?>" style="padding:4px; font-size:9px; cursor:default;">Trincado</div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Tires condition layout -->
                            <div class="dash-panel">
                                <div class="dash-panel-title">🚗 Estado dos Pneus:</div>
                                <div class="tire-grid">
                                    <?php foreach ($tireItems as $key => $label):
                                        $currTire = $osInspecaoClientAll['Pneus||'.$key]['status'] ?? 'ok';
                                    ?>
                                        <div class="tire-card <?= $key === 'Estepe' ? 'estepe' : '' ?>">
                                            <div class="tire-title"><?= $label ?></div>
                                            <div class="tire-status-btns">
                                                <div class="tire-status-btn ok <?= $currTire==='ok'?'active':'' ?>" style="cursor:default;">Bom</div>
                                                <div class="tire-status-btn atencao <?= $currTire==='atencao'?'active':'' ?>" style="cursor:default;">Regular</div>
                                                <div class="tire-status-btn reprovado <?= $currTire==='reprovado'?'active':'' ?>" style="cursor:default;">Ruim</div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style="background:rgba(255,255,255,0.01);border:1px solid var(--border);border-radius:14px;padding:24px;">
                        <div class="section-title" style="margin-bottom:16px;">🔍 Inconformidades Detectadas na Inspeção</div>
                        <p style="color:var(--text-muted);font-size:13px;margin-bottom:20px;">Listamos abaixo apenas os itens inspecionados que necessitam de atenção ou substituição imediata:</p>
                        
                        <?php 
                        $filteredClientInspecao = [];
                        foreach ($osInspecaoClient as $catName => $items) {
                            if (in_array($catName, ['Painel', 'Combustível', 'Pneus', 'Vidros'])) continue;
                            $filteredClientInspecao[$catName] = $items;
                        }
                        foreach ($filteredClientInspecao as $catName => $items):
                            $count = count($items);
                        ?>
                        <div style="margin-bottom:16px;background:rgba(255,255,255,.02);border:1px solid var(--border);border-radius:12px;overflow:hidden;">
                            <div style="padding:10px 14px;font-weight:700;font-size:12px;color:var(--text);display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--border);background:rgba(255,255,255,0.01);">
                                <span><?= htmlspecialchars($catName) ?></span>
                                <span style="font-size:10px;background:rgba(239,68,68,.12);color:#fca5a5;padding:2px 8px;border-radius:6px;font-weight:700;"><?= $count ?> item<?= $count > 1 ? 's' : '' ?></span>
                            </div>
                            <?php foreach ($items as $insp): ?>
                            <div style="padding:12px 14px;display:flex;align-items:center;gap:10px;border-bottom:1px solid rgba(255,255,255,.03);font-size:13px;">
                                <span style="font-size:14px;"><?= $insp['status'] === 'atencao' ? '⚠️' : '❌' ?></span>
                                <div style="flex:1;">
                                    <div style="color:var(--text);font-weight:600;font-size:13px;"><?= htmlspecialchars($insp['item']) ?></div>
                                    <?php if (!empty($insp['obs'])): ?>
                                    <div style="font-size:11px;color:var(--text-muted);margin-top:2px;background:rgba(0,0,0,0.15);padding:4px 8px;border-radius:6px;"><?= htmlspecialchars($insp['obs']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <span style="font-size:10px;font-weight:700;color:<?= $insp['status']==='atencao' ? '#f59e0b' : '#ef4444' ?>;letter-spacing:0.5px;">
                                    <?= $insp['status'] === 'atencao' ? 'ATENÇÃO' : 'REPROVADO' ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Tab: Fotos -->
            <div id="client-tab-fotos" class="client-tab-content" style="display:none;">
                <?php if (empty($osFotos)): ?>
                    <div style="text-align:center;padding:48px 24px;background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:16px;">
                        <div style="font-size:48px;margin-bottom:16px;">📷</div>
                        <h4 style="color:#f8fafc;font-size:16px;margin-bottom:8px;">Nenhuma Foto Registrada</h4>
                        <p style="color:var(--text-muted);font-size:13px;">Não há registros fotográficos de entrada ou saída para esta Ordem de Serviço.</p>
                    </div>
                <?php else: 
                    $fotosEntrada = [];
                    $fotosSaida = [];
                    foreach ($osFotos as $foto) {
                        if (($foto['tipo'] ?? 'entrada') === 'saida') {
                            $fotosSaida[] = $foto;
                        } else {
                            $fotosEntrada[] = $foto;
                        }
                    }
                ?>
                    <div style="background:rgba(255,255,255,0.01);border:1px solid var(--border);border-radius:14px;padding:24px;">
                        <div class="section-title" style="margin-bottom:16px;">📷 Registro Fotográfico do Veículo</div>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;">
                            <?php if (!empty($fotosEntrada)): ?>
                            <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:14px;padding:16px;">
                                <div style="font-weight:700;color:#60a5fa;margin-bottom:12px;display:flex;align-items:center;gap:8px;font-size:13px;">📥 Fotos de Entrada</div>
                                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(80px,1fr));gap:10px;">
                                    <?php foreach ($fotosEntrada as $f): ?>
                                        <a href="/uploads/<?= $tenant['id'] ?>/<?= $os['cod_ven'] ?>/<?= htmlspecialchars($f['filename']) ?>" target="_blank" class="os-photo-link" style="display:block;border-radius:8px;overflow:hidden;border:1px solid rgba(255,255,255,0.1);">
                                            <img src="/uploads/<?= $tenant['id'] ?>/<?= $os['cod_ven'] ?>/<?= htmlspecialchars($f['filename']) ?>" style="width:100%;height:70px;object-fit:cover;transition:all 0.15s;display:block;" onmouseover="this.style.transform='scale(1.08)'" onmouseout="this.style.transform='scale(1)'">
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($fotosSaida)): ?>
                            <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:14px;padding:16px;">
                                <div style="font-weight:700;color:#34d399;margin-bottom:12px;display:flex;align-items:center;gap:8px;font-size:13px;">📤 Fotos de Saída</div>
                                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(80px,1fr));gap:10px;">
                                    <?php foreach ($fotosSaida as $f): ?>
                                        <a href="/uploads/<?= $tenant['id'] ?>/<?= $os['cod_ven'] ?>/<?= htmlspecialchars($f['filename']) ?>" target="_blank" class="os-photo-link" style="display:block;border-radius:8px;overflow:hidden;border:1px solid rgba(255,255,255,0.1);">
                                            <img src="/uploads/<?= $tenant['id'] ?>/<?= $os['cod_ven'] ?>/<?= htmlspecialchars($f['filename']) ?>" style="width:100%;height:70px;object-fit:cover;transition:all 0.15s;display:block;" onmouseover="this.style.transform='scale(1.08)'" onmouseout="this.style.transform='scale(1)'">
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>


        </div>
    </div>
    </div> <!-- Close .modal-overlay -->
    <?php endif; ?>

</div><!-- /container -->

<footer class="footer">
    <p>🔧 <?= $tenantName ?> · Sistema de Gestão de Oficinas · <a href="/login" style="color:#3b82f6;">Área Gerencial</a></p>
    <p style="margin-top:4px;">Tecnologia por <strong>TMA Tecnologia</strong></p>
</footer>

<script>
function closeOsModal() {
    const query = document.getElementById('placaInput')?.value || '';
    window.location.href = "/cliente?q=" + encodeURIComponent(query);
}
function switchClientPortalTab(tabId, btn) {
    document.querySelectorAll('.client-tab-content').forEach(el => el.style.display = 'none');
    const target = document.getElementById('client-tab-' + tabId);
    if (target) target.style.display = 'block';
    
    document.querySelectorAll('.client-tab-btn').forEach(b => {
        b.classList.remove('active');
        b.style.background = 'transparent';
        b.style.color = '#94a3b8';
    });
    btn.classList.add('active');
    btn.style.background = '#3b82f6';
    btn.style.color = '#fff';
}
document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get('tab');
    if (tabParam) {
        const tabBtn = Array.from(document.querySelectorAll('.client-tab-btn')).find(btn => {
            return btn.getAttribute('onclick')?.includes("'" + tabParam + "'");
        });
        if (tabBtn) {
            switchClientPortalTab(tabParam, tabBtn);
        }
    }
});
</script>
</body>
</html>
<?php
}

// ============================================================
// 10. API HANDLERS
// ============================================================

function recordOsHistory($tenantId, $codVen, $acao, $detalhes = '') {
    $db = getDB();
    $usuario = $_SESSION['user_name'] ?? 'Sistema';
    // Get current state to store as JSON
    $stmt = $db->prepare("SELECT status_os, box_id, km_entrada, web_obs FROM vendas WHERE tenant_id=? AND cod_ven=?");
    $stmt->execute([$tenantId, $codVen]);
    $estadoAnterior = $stmt->fetch();
    $jsonEstado = $estadoAnterior ? json_encode($estadoAnterior) : null;

    $ins = $db->prepare("INSERT INTO os_historico (tenant_id, cod_ven, usuario, acao, detalhes, estado_anterior) VALUES (?,?,?,?,?,?)");
    $ins->execute([$tenantId, $codVen, $usuario, $acao, $detalhes, $jsonEstado]);
}

function handleOsRollback() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); return; }
    global $tenant;
    $db = getDB();
    $historicoId = intval($_POST['historico_id'] ?? 0);

    if (!$historicoId) { echo json_encode(['error'=>'Invalid ID']); return; }

    // Fetch the history record
    $stmt = $db->prepare("SELECT * FROM os_historico WHERE id=? AND tenant_id=?");
    $stmt->execute([$historicoId, $tenant['id']]);
    $hist = $stmt->fetch();

    if (!$hist || empty($hist['estado_anterior'])) {
        echo json_encode(['error'=>'Sem estado anterior para reverter']); return;
    }

    $estado = json_decode($hist['estado_anterior'], true);
    if (!is_array($estado)) {
        echo json_encode(['error'=>'Estado inválido']); return;
    }

    $codVen = $hist['cod_ven'];

    // Update the OS fields
    $fields = [];
    $values = [];
    if (array_key_exists('status_os', $estado)) { $fields[] = 'status_os = ?'; $values[] = $estado['status_os']; }
    if (array_key_exists('box_id', $estado)) { $fields[] = 'box_id = ?'; $values[] = $estado['box_id']; }
    if (array_key_exists('km_entrada', $estado)) { $fields[] = 'km_entrada = ?'; $values[] = $estado['km_entrada']; }
    if (array_key_exists('web_obs', $estado)) { $fields[] = 'web_obs = ?'; $values[] = $estado['web_obs']; }

    if (empty($fields)) {
        echo json_encode(['error'=>'Nenhum campo para reverter']); return;
    }

    // Add updated_at and build query
    $fields[] = 'updated_at = CURRENT_TIMESTAMP';
    $values[] = $tenant['id'];
    $values[] = $codVen;

    $query = "UPDATE vendas SET " . implode(', ', $fields) . " WHERE tenant_id=? AND cod_ven=?";
    $db->prepare($query)->execute($values);

    // Record the rollback as a new history event to preserve the log chain
    recordOsHistory($tenant['id'], $codVen, 'Rollback', "Reverteu para o estado antes da ação: " . $hist['acao']);

    echo json_encode(['success'=>true]);
}

function handleOsSave() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); return; }
    global $tenant;
    $db = getDB();
    $codVen = intval($_POST['cod_ven'] ?? 0);
    $kmEntrada = !empty($_POST['km_entrada']) ? intval($_POST['km_entrada']) : null;
    $webObs = trim($_POST['web_obs'] ?? '');
    $boxId = !empty($_POST['box_id']) ? intval($_POST['box_id']) : null;
    $prismaId = !empty($_POST['prisma_id']) ? intval($_POST['prisma_id']) : null;
    $codVend = !empty($_POST['cod_vend']) ? intval($_POST['cod_vend']) : null;

    // Mutually exclusive: if box_id is set, clear prisma_id
    if ($boxId) { $prismaId = null; }

    // Get previous assignment
    $cur = $db->prepare("SELECT box_id, prisma_id FROM vendas WHERE tenant_id = ? AND cod_ven = ?");
    $cur->execute([$tenant['id'], $codVen]);
    $old = $cur->fetch();

    recordOsHistory($tenant['id'], $codVen, 'Salvar OS', "Atualizou km_entrada, web_obs, prisma_id, box_id ou vendedor");

    $db->prepare("UPDATE vendas SET km_entrada=?, web_obs=?, box_id=?, prisma_id=?, cod_vend=?, updated_at=CURRENT_TIMESTAMP WHERE tenant_id=? AND cod_ven=?")
       ->execute([$kmEntrada, $webObs ?: null, $boxId, $prismaId, $codVend, $tenant['id'], $codVen]);

    // Release old box/prisma if changed
    if ($old && $old['box_id'] && $old['box_id'] != $boxId) {
        $db->prepare("UPDATE boxes SET current_os_id=NULL, status='free' WHERE id=? AND tenant_id=? AND current_os_id=?")->execute([$old['box_id'], $tenant['id'], $codVen]);
    }
    if ($old && $old['prisma_id'] && $old['prisma_id'] != $prismaId) {
        $db->prepare("UPDATE prismas SET current_os_id=NULL, status='free' WHERE id=? AND tenant_id=? AND current_os_id=?")->execute([$old['prisma_id'], $tenant['id'], $codVen]);
    }

    if ($boxId) {
        $db->prepare("UPDATE boxes SET current_os_id=?, status='busy', last_active_at=CURRENT_TIMESTAMP WHERE id=? AND tenant_id=?")->execute([$codVen, $boxId, $tenant['id']]);
        $db->prepare("UPDATE prismas SET current_os_id=NULL, status='free' WHERE current_os_id=? AND tenant_id=?")->execute([$codVen, $tenant['id']]);
    } elseif ($prismaId) {
        $db->prepare("UPDATE prismas SET current_os_id=?, status='busy', last_active_at=CURRENT_TIMESTAMP WHERE id=? AND tenant_id=?")->execute([$codVen, $prismaId, $tenant['id']]);
        $db->prepare("UPDATE boxes SET current_os_id=NULL, status='free' WHERE current_os_id=? AND tenant_id=?")->execute([$codVen, $tenant['id']]);
    }

    echo json_encode(['success' => true]);
}

function handleOsFotoUpload() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); return; }
    global $tenant;

    $codVen = intval($_POST['cod_ven'] ?? 0);
    if (!$codVen || empty($_FILES['foto'])) { echo json_encode(['error'=>'Invalid']); return; }

    $tipo = ($_POST['tipo'] ?? 'entrada') === 'saida' ? 'saida' : 'entrada';
    $catKey = preg_replace('/[^a-z_]/i', '', $_POST['cat_key'] ?? '');

    $file = $_FILES['foto'];
    $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
    if (!in_array($file['type'], $allowed)) { echo json_encode(['error'=>'Tipo não permitido']); return; }
    if ($file['size'] > 10 * 1024 * 1024) { echo json_encode(['error'=>'Arquivo muito grande (máx 10MB)']); return; }

    $dir = "/var/www/html/public/uploads/{$tenant['id']}/$codVen/";
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $prefix = $tipo . '_' . ($catKey ? $catKey . '_' : '');
    $filename = $prefix . uniqid() . '.' . strtolower($ext);
    $filepath = $dir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $filepath)) { echo json_encode(['error'=>'Falha ao salvar']); return; }

    $db = getDB();
    try { $db->exec("ALTER TABLE os_fotos ADD COLUMN IF NOT EXISTS tipo VARCHAR(20) DEFAULT 'entrada'"); } catch(Exception $e) {}

    $db->prepare("INSERT INTO os_fotos (tenant_id, cod_ven, filename, filepath, tamanho, uploaded_by, tipo) VALUES (?,?,?,?,?,?,?)")
       ->execute([$tenant['id'], $codVen, $filename, $filepath, $file['size'], $_SESSION['user_name'] ?? 'system', $tipo]);

    $stmt = $db->prepare("SELECT id FROM os_fotos WHERE tenant_id=? AND cod_ven=? AND filename=? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$tenant['id'], $codVen, $filename]);
    $foto = $stmt->fetch();

    echo json_encode(['success'=>true, 'id'=>$foto['id'], 'filename'=>$filename, 'tipo'=>$tipo, 'url'=>"/uploads/{$tenant['id']}/$codVen/$filename"]);
}

function handleOsFotoDelete() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); return; }
    global $tenant;
    $fotoId = intval($_POST['foto_id'] ?? 0);
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM os_fotos WHERE id=? AND tenant_id=?");
    $stmt->execute([$fotoId, $tenant['id']]);
    $foto = $stmt->fetch();
    if ($foto) {
        if (file_exists($foto['filepath'])) @unlink($foto['filepath']);
        $db->prepare("DELETE FROM os_fotos WHERE id=?")->execute([$fotoId]);
    }
    echo json_encode(['success'=>true]);
}

function getWppDefaultTemplate($trigger) {
    $defaults = [
        'agendamento_confirmado' => "📅 *Agendamento Confirmado!*\n\nOlá, {cliente}!\n\nSeu agendamento foi realizado com sucesso em nosso portal online! 🚗\n\n📆 Data: *{data_agenda}*\n🕐 Horário: *{hora}*\n🚗 Veículo: {veiculo} ({placa})\n🔧 Serviço: {servico}\n\n_Aguardamos você!_\n_Equipe {oficina}_ 🔧",
        'os_aberta' => "📋 *Olá, {cliente}!*\n\nSua Ordem de Serviço *#{os_id}* foi aberta com sucesso! 🚗\n\n🔧 Veículo: {veiculo}\n🔢 Placa: {placa}\n\n📲 Acompanhe em tempo real:\n{link}\n\n_Equipe {oficina}_ 💙",
        'os_diagnostico' => "🔍 *Diagnóstico Concluído!*\n\nOlá, {cliente}! Finalizamos a avaliação do seu veículo.\n\n📋 OS: *#{os_id}*\n🔢 Placa: {placa}\n💰 Valor estimado: *R\$ {total}*\n\n📲 Veja os detalhes e aprove:\n{link}\n\n⏳ Aguardamos sua aprovação para iniciar!",
        'orcamento_aprovacao' => "💰 *Orçamento Pronto!*\n\nOlá, {cliente}!\n\n📋 OS: *#{os_id}*\n🔢 Placa: {placa}\n💵 Total: *R\$ {total}*\n\n✅ Acesse para aprovar:\n{link}\n\n📞 Dúvidas? Estamos à disposição!\n_Equipe {oficina}_ 🔧",
        'aguardando_peca' => "📦 *Atualização da sua OS!*\n\nOlá, {cliente}!\n\nSua OS *#{os_id}* está aguardando a chegada de peças.\n\n🔢 Placa: {placa}\n⏳ Previsão: em breve!\n\n📲 Acompanhe:\n{link}\n\nAvisaremos assim que chegar! 🛠️",
        'servico_iniciado' => "🛠️ *Serviço Iniciado!*\n\nOlá, {cliente}!\n\nSeu veículo entrou no *{box}* e o serviço já começou! 🚗💨\n\n📋 OS: *#{os_id}*\n🔢 Placa: {placa}\n\n📲 Acompanhe:\n{link}\n\n_Equipe {oficina}_ ⚡",
        'os_pronta' => "✅ *Seu veículo está pronto!* 🎉\n\nOlá, {cliente}!\n\n📋 OS: *#{os_id}*\n🔢 Placa: {placa}\n💰 Total: *R\$ {total}*\n\n🚗 Já pode ser retirado!\n📍 Nosso horário: Seg-Sex 8h às 18h\n\n📲 Detalhes:\n{link}\n\n_Obrigado pela confiança!_ 💙",
        'os_faturada' => "🧾 *OS Faturada com Sucesso!*\n\nOlá, {cliente}!\n\n📋 OS: *#{os_id}*\n💳 Valor: *R\$ {total}*\n\n📄 Detalhes:\n{link}\n\n⭐ Avalie nosso atendimento!\nSua opinião é muito importante.\n\n_Obrigado pela preferência!_\n_Equipe {oficina}_ 🙏",
        'lembrete_pagamento' => "💳 *Lembrete Gentil*\n\nOlá, {cliente}!\n\nIdentificamos um pagamento pendente:\n\n📋 OS: *#{os_id}*\n💰 Valor: *R\$ {total}*\n\n📲 Detalhes:\n{link}\n\n📞 Dúvidas? Entre em contato!\n_Equipe {oficina}_ 🤝",
        'avaliacao' => "⭐ *Como foi seu atendimento?*\n\nOlá, {cliente}!\n\nEsperamos que seu veículo esteja rodando perfeitamente! 🚗✨\n\nNos ajude a melhorar:\n🔗 {link_avaliacao}\n\nSua opinião vale muito pra gente! 💙\n\n_Equipe {oficina}_ 🙏",
        'retorno_agendado' => "📅 *Lembrete de Agendamento*\n\nOlá, {cliente}!\n\nVocê tem um agendamento marcado:\n\n📆 Data: *{data_agenda}*\n🕐 Horário: *{hora}*\n🔧 Serviço: {servico}\n\n✅ Confirme respondendo esta mensagem.\n❌ Precisa remarcar? Avise-nos!\n\n_Equipe {oficina}_ 📱",
        'aniversario_cliente' => "🎂🎉 *Feliz Aniversário, {cliente}!*\n\nDesejamos um dia incrível cheio de alegrias! 🥳\n\n🎁 Presentinho especial:\n*10% de desconto* no próximo serviço!\nVálido por 30 dias.\n\n_Sua oficina de confiança!_\n_Equipe {oficina}_ 💙🔧",
        'revisao_preventiva' => "🔔 *Hora da Revisão!*\n\nOlá, {cliente}!\n\nSeu *{veiculo}* ({placa}) pode estar precisando de uma revisão preventiva. 🚗\n\n🛡️ Prevenir é mais barato que remediar!\n\n📞 Agende agora mesmo:\n📱 Responda esta mensagem!\n\n_Cuide do seu veículo com quem entende!_\n_Equipe {oficina}_ 🔧"
    ];
    return $defaults[$trigger] ?? null;
}

function sendWppMessage($tenantId, $trigger, $placeholders) {
    $db = getDB();
    try {
        $stmt = $db->prepare("SELECT is_active, message_template FROM wpp_automations WHERE tenant_id=? AND trigger_event=?");
        $stmt->execute([$tenantId, $trigger]);
        $aut = $stmt->fetch();
        
        $isActive = false;
        $msg = '';
        if ($aut) {
            $isActive = (bool)$aut['is_active'];
            $msg = $aut['message_template'];
        } else {
            $defaultMsg = getWppDefaultTemplate($trigger);
            if ($defaultMsg) {
                $isActive = ($trigger === 'agendamento_confirmado') ? true : false;
                $msg = $defaultMsg;
                try {
                    $ins = $db->prepare("INSERT INTO wpp_automations (tenant_id, trigger_event, is_active, message_template) VALUES (?, ?, ?, ?) ON CONFLICT DO NOTHING");
                    $ins->execute([$tenantId, $trigger, $isActive ? 1 : 0, $msg]);
                } catch(Exception $ex) {}
            }
        }
        
        if ($isActive && !empty($msg)) {
            $targetPhone = null;
            if (isset($placeholders['phone']) && !empty($placeholders['phone'])) {
                $targetPhone = $placeholders['phone'];
            } elseif (isset($placeholders['os_id'])) {
                // Fetch details of OS and Client
                try {
                    $osStmt = $db->prepare("
                        SELECT 
                            v.veiculo, v.modelo, v.placa, v.total_geral,
                            c.name as cliente_nome, c.phone as telefone,
                            t.name as oficina_nome
                        FROM vendas v 
                        JOIN clientes c ON v.cod_cli = c.cod_cli AND v.tenant_id = c.tenant_id 
                        JOIN tenants t ON v.tenant_id = t.id
                        WHERE v.tenant_id=? AND v.cod_ven=?
                    ");
                    $osStmt->execute([$tenantId, $placeholders['os_id']]);
                    $osData = $osStmt->fetch();
                    if ($osData) {
                        if (!empty($osData['telefone'])) {
                            $targetPhone = $osData['telefone'];
                        }
                        if (!isset($placeholders['cliente'])) {
                            $placeholders['cliente'] = $osData['cliente_nome'];
                        }
                        if (!isset($placeholders['veiculo'])) {
                            $placeholders['veiculo'] = trim(($osData['veiculo'] ?? '') . ' ' . ($osData['modelo'] ?? ''));
                        }
                        if (!isset($placeholders['placa'])) {
                            $placeholders['placa'] = $osData['placa'];
                        }
                        if (!isset($placeholders['total']) || $placeholders['total'] === '') {
                            $placeholders['total'] = number_format($osData['total_geral'], 2, ',', '.');
                        }
                        if (!isset($placeholders['oficina'])) {
                            $placeholders['oficina'] = $osData['oficina_nome'];
                        }
                        $host = strtolower($_SERVER['HTTP_HOST'] ?? 'localhost');
                        $placeholders['link'] = "https://$host/cliente?q=" . urlencode($osData['placa'] ?? '') . "&os=" . $placeholders['os_id'];
                    }
                } catch(Exception $e) {}
            }

            foreach ($placeholders as $k => $v) {
                $msg = str_replace('{{' . $k . '}}', $v, $msg);
                $msg = str_replace('{' . $k . '}', $v, $msg);
            }

            if ($targetPhone) {
                $phone = preg_replace('/[^0-9]/', '', $targetPhone);
                if (strlen($phone) >= 10) {
                    if (strlen($phone) <= 11) {
                        $phone = "55" . $phone; // Assuming BR numbers
                    }
                    $subdomain = null;
                    try {
                        $stTen = $db->prepare("SELECT subdomain FROM tenants WHERE id = ?");
                        $stTen->execute([$tenantId]);
                        $subdomain = $stTen->fetchColumn();
                    } catch(Exception $e) {}
                    
                    if (!$subdomain) return;

                    $evoUrl = "http://oficina_whatsapp:8080";
                    $instanceName = "tenant_" . $subdomain;
                    $globalApiKey = "evo_oficina_token_8892";
                    
                    $payload = [
                        "number" => $phone,
                        "text" => $msg,
                        "options" => [
                            "delay" => 1200,
                            "presence" => "composing",
                            "linkPreview" => false
                        ]
                    ];
                    
                    $ch = curl_init("$evoUrl/message/sendText/$instanceName");
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
                    curl_setopt($ch, CURLOPT_HTTPHEADER, [
                        "Content-Type: application/json",
                        "apikey: $globalApiKey"
                    ]);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                    curl_exec($ch);
                    curl_close($ch);

                    // Log in OS History and Chat Timeline
                    if (isset($placeholders['os_id'])) {
                        $triggerNames = [
                            'agendamento_confirmado' => 'Confirmação de Agendamento',
                            'os_aberta' => 'OS Aberta',
                            'os_diagnostico' => 'Diagnóstico Concluído',
                            'orcamento_aprovacao' => 'Orçamento p/ Aprovação',
                            'aguardando_peca' => 'Aguardando Peça',
                            'servico_iniciado' => 'Serviço Iniciado',
                            'os_pronta' => 'OS Pronta',
                            'os_faturada' => 'OS Faturada',
                            'lembrete_pagamento' => 'Lembrete de Pagamento',
                            'avaliacao' => 'Solicitação de Avaliação',
                            'retorno_agendado' => 'Lembrete de Retorno',
                            'aniversario_cliente' => 'Feliz Aniversário',
                            'revisao_preventiva' => 'Revisão Preventiva'
                        ];
                        $triggerLabel = $triggerNames[$trigger] ?? $trigger;

                        $usuarioBackup = $_SESSION['user_name'] ?? null;
                        $_SESSION['user_name'] = 'Sistema'; // Temporarily force user_name to 'Sistema' for the history entry
                        recordOsHistory($tenantId, $placeholders['os_id'], 'WhatsApp Enviado', "Notificação '$triggerLabel' enviada para o telefone $phone.");
                        if ($usuarioBackup !== null) {
                            $_SESSION['user_name'] = $usuarioBackup;
                        } else {
                            unset($_SESSION['user_name']);
                        }
                    }
                    return true;
                }
            }
        }
    } catch (Exception $e) {}
    return false;
}

function handleAutomationsSave() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); return; }
    global $tenant;
    $db = getDB();
    $tenantId = $tenant['id'];

    $activeFlags = $_POST['aut_active'] ?? [];
    $messages = $_POST['aut_msg'] ?? [];
    $days = $_POST['aut_days'] ?? [];

    try {
        $db->beginTransaction();
        $stmt = $db->prepare("
            INSERT INTO wpp_automations (tenant_id, trigger_event, is_active, message_template, trigger_days, updated_at)
            VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
            ON CONFLICT (tenant_id, trigger_event) 
            DO UPDATE SET is_active = EXCLUDED.is_active, message_template = EXCLUDED.message_template, trigger_days = EXCLUDED.trigger_days, updated_at = CURRENT_TIMESTAMP
        ");

        foreach ($messages as $key => $msg) {
            $isActive = isset($activeFlags[$key]) ? true : false;
            $triggerDays = isset($days[$key]) ? intval($days[$key]) : 1;
            $stmt->execute([$tenantId, $key, $isActive ? 1 : 0, $msg, $triggerDays]);
        }
        $db->commit();
        echo json_encode(['success'=>true]);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['error'=>$e->getMessage()]);
    }
}

function handleSettingsSave() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); return; }
    global $tenant;
    try {
        $db = getDB();
        $tenantId = $tenant['id'];

        if (isset($_POST['num_boxes'])) {
            // It's a boxes configuration update
            $numBoxes = max(1, min(50, intval($_POST['num_boxes'])));
            
            $db->prepare("
                UPDATE tenant_settings 
                SET num_boxes = ?, updated_at = CURRENT_TIMESTAMP 
                WHERE tenant_id = ?
            ")->execute([$numBoxes, $tenantId]);

            // Adjust boxes robustly (no name duplicates)
            $stmtNames = $db->prepare("SELECT name FROM boxes WHERE tenant_id = ?");
            $stmtNames->execute([$tenantId]);
            $existingNames = $stmtNames->fetchAll(PDO::FETCH_COLUMN);

            $ins = $db->prepare("INSERT INTO boxes (tenant_id, name, status) VALUES (?, ?, 'free')");
            for ($i = 1; $i <= $numBoxes; $i++) {
                $boxName = "Box $i";
                if (!in_array($boxName, $existingNames)) {
                    $ins->execute([$tenantId, $boxName]);
                }
            }

            // Delete extra boxes if total count exceeds requested amount, starting from highest numbers
            $stmtAll = $db->prepare("SELECT id, name, current_os_id FROM boxes WHERE tenant_id = ?");
            $stmtAll->execute([$tenantId]);
            $allCurrent = $stmtAll->fetchAll();

            $allowedNames = [];
            for ($i = 1; $i <= $numBoxes; $i++) {
                $allowedNames[] = "Box $i";
            }

            foreach ($allCurrent as $bx) {
                if (!in_array($bx['name'], $allowedNames)) {
                    if (empty($bx['current_os_id'])) {
                        $db->prepare("DELETE FROM boxes WHERE id = ?")->execute([$bx['id']]);
                    }
                }
            }

            echo json_encode(['success' => true, 'num_boxes' => $numBoxes]);
            return;
        } else {
            // It's a general settings update (e.g. office details and APIBrasil Token)
            $nomeOficina = trim($_POST['nome_oficina'] ?? '');
            $telefone = trim($_POST['telefone'] ?? '');
            $endereco = trim($_POST['endereco'] ?? '');
            $dashRefreshInterval = max(0, intval($_POST['dash_refresh_interval'] ?? 30));
            $apibrasilToken = trim($_POST['apibrasil_token'] ?? '');
            $apibrasilEnabled = isset($_POST['apibrasil_enabled']) ? 1 : 0;

            $db->prepare("
                UPDATE tenant_settings 
                SET nome_oficina = ?, 
                    telefone = ?, 
                    endereco = ?, 
                    dash_refresh_interval = ?, 
                    apibrasil_token = ?, 
                    apibrasil_enabled = ?, 
                    updated_at = CURRENT_TIMESTAMP
                WHERE tenant_id = ?
            ")->execute([$nomeOficina, $telefone, $endereco, $dashRefreshInterval, $apibrasilToken, $apibrasilEnabled, $tenantId]);

            echo json_encode(['success' => true]);
            return;
        }
    } catch (\Throwable $t) {
        @file_put_contents('/tmp/settings_error.txt', $t->getMessage() . "\n" . $t->getTraceAsString());
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $t->getMessage()]);
    }
}

function handlePrismasSave() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); return; }
    global $tenant;
    $db = getDB();
    $numPrismas = max(0, min(50, intval($_POST['num_prismas'] ?? 0)));

    $db->prepare("UPDATE tenant_settings SET num_prismas=?, updated_at=CURRENT_TIMESTAMP WHERE tenant_id=?")
       ->execute([$numPrismas, $tenant['id']]);

    // Adjust prismas robustly (no name duplicates)
    $stmtNames = $db->prepare("SELECT name FROM prismas WHERE tenant_id = ?");
    $stmtNames->execute([$tenant['id']]);
    $existingNames = $stmtNames->fetchAll(PDO::FETCH_COLUMN);

    $ins = $db->prepare("INSERT INTO prismas (tenant_id, name, status) VALUES (?, ?, 'free')");
    for ($i = 1; $i <= $numPrismas; $i++) {
        $prismaName = "Prisma $i";
        if (!in_array($prismaName, $existingNames)) {
            $ins->execute([$tenant['id'], $prismaName]);
        }
    }

    // Delete extra prismas if total count exceeds requested amount, starting from highest numbers
    $stmtAll = $db->prepare("SELECT id, name, current_os_id FROM prismas WHERE tenant_id = ?");
    $stmtAll->execute([$tenant['id']]);
    $allCurrent = $stmtAll->fetchAll();

    $allowedNames = [];
    for ($i = 1; $i <= $numPrismas; $i++) {
        $allowedNames[] = "Prisma $i";
    }

    foreach ($allCurrent as $pr) {
        if (!in_array($pr['name'], $allowedNames)) {
            if (empty($pr['current_os_id'])) {
                $db->prepare("DELETE FROM prismas WHERE id = ?")->execute([$pr['id']]);
            }
        }
    }

    echo json_encode(['success'=>true, 'num_prismas'=>$numPrismas]);
}

function handleLogoUpload() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); return; }
    global $tenant;
    $db = getDB();
    if (!isset($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['error'=>'Nenhum arquivo enviado']); return;
    }
    $file = $_FILES['logo'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','gif','webp','svg'])) {
        echo json_encode(['error'=>'Formato não suportado. Use JPG, PNG, GIF, WebP ou SVG.']); return;
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        echo json_encode(['error'=>'Arquivo muito grande (máx 5MB).']); return;
    }
    $uploadDir = '/var/www/html/public/uploads/logos/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $filename = 'logo_' . $tenant['id'] . '_' . time() . '.' . $ext;
    $path = $uploadDir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $path)) {
        echo json_encode(['error'=>'Falha ao salvar arquivo.']); return;
    }
    $webPath = '/uploads/logos/' . $filename;
    $db->prepare("UPDATE tenant_settings SET logo_path=?, updated_at=CURRENT_TIMESTAMP WHERE tenant_id=?")
       ->execute([$webPath, $tenant['id']]);
    echo json_encode(['success'=>true, 'logo_path'=>$webPath]);
}

function handleUserSave() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], ['manager','admin','master'])) {
        http_response_code(403); echo json_encode(['error'=>'Sem permissão']); return;
    }
    global $tenant;
    $db = getDB();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'funcionario';
    $password = $_POST['password'] ?? '';
    $userId = intval($_POST['user_id'] ?? 0);
    $codVend = !empty($_POST['cod_vend']) ? intval($_POST['cod_vend']) : null;

    if (!$name || !$email) { echo json_encode(['error'=>'Nome e email obrigatórios']); return; }
    if (!in_array($role, ['manager','admin','funcionario'])) $role = 'funcionario';
    try {
        if ($userId > 0) {
            // Update
            $sql = "UPDATE users SET name=?, email=?, role=?, cod_vend=? WHERE id=? AND tenant_id=?";
            $db->prepare($sql)->execute([$name, $email, $role, $codVend, $userId, $tenant['id']]);
            if ($password) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $db->prepare("UPDATE users SET password=? WHERE id=? AND tenant_id=?")->execute([$hash, $userId, $tenant['id']]);
            }
        } else {
            // Create
            if (!$password) { echo json_encode(['error'=>'Senha obrigatória para novo usuário']); return; }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $db->prepare("INSERT INTO users (tenant_id, name, email, password, role, status, cod_vend) VALUES (?,?,?,?,?,?,?)")
               ->execute([$tenant['id'], $name, $email, $hash, $role, 'active', $codVend]);
        }
        echo json_encode(['success'=>true]);
    } catch (Exception $e) {
        echo json_encode(['error'=>'Erro: ' . $e->getMessage()]);
    }
}

function handleUserDelete() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], ['manager','admin','master'])) {
        http_response_code(403); echo json_encode(['error'=>'Sem permissão']); return;
    }
    global $tenant;
    $db = getDB();
    $userId = intval($_POST['user_id'] ?? 0);
    if ($userId === intval($_SESSION['user_id'])) { echo json_encode(['error'=>'Não pode excluir você mesmo']); return; }
    $db->prepare("UPDATE users SET status='inactive' WHERE id=? AND tenant_id=?")->execute([$userId, $tenant['id']]);
    echo json_encode(['success'=>true]);
}

function handleClientesUpdatePhone() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Acesso negado.']);
        return;
    }
    
    global $tenant;
    if (!$tenant) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Tenant inválido.']);
        return;
    }
    
    $codCli = intval($_POST['cod_cli'] ?? 0);
    $phone = trim($_POST['phone'] ?? '');
    
    if (!$codCli) {
        echo json_encode(['success' => false, 'error' => 'Código do cliente inválido.']);
        return;
    }
    
    $db = getDB();
    try {
        $stmt = $db->prepare("UPDATE clientes SET phone = ? WHERE cod_cli = ? AND tenant_id = ?");
        $stmt->execute([$phone, $codCli, $tenant['id']]);
        
        echo json_encode(['success' => true]);
    } catch(Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

// ============================================================
// 11. HELPER: Status Info
// ============================================================
function getStatusInfo($status) {
    $s = strtoupper(trim($status ?? ''));
    $map = [
        'A' => [
            'label' => 'Em Aberto',
            'color' => '#f59e0b',
            'bg'    => 'rgba(245,158,11,0.15)',
            'icon'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
        ],
        'F' => [
            'label' => 'Faturado',
            'color' => '#10b981',
            'bg'    => 'rgba(16,185,129,0.15)',
            'icon'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
        ],
        'U' => [
            'label' => 'Em Uso',
            'color' => '#64748b',
            'bg'    => 'rgba(100,116,139,0.15)',
            'icon'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 1v4M12 19v4M4.22 4.22l2.83 2.83M16.95 16.95l2.83 2.83M1 12h4M19 12h4M4.22 19.78l2.83-2.83M16.95 7.05l2.83-2.83"/></svg>',
        ],
        'C' => [
            'label' => 'Cancelado',
            'color' => '#ef4444',
            'bg'    => 'rgba(239,68,68,0.15)',
            'icon'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
        ],
        'D' => [
            'label' => 'Diferido',
            'color' => '#8b5cf6',
            'bg'    => 'rgba(139,92,246,0.15)',
            'icon'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>',
        ],
    ];
    return $map[$s] ?? [
        'label' => 'Desconhecido',
        'color' => '#64748b',
        'bg'    => 'rgba(100,116,139,0.15)',
        'icon'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
    ];
}

// ============================================================
// 12. RENDER: OS Detail Page
// ============================================================
function renderOsDetail($codVen, $tenant, $boxes) {
    $db = getDB();
    $tenantId = $tenant['id'];

    $stmt = $db->prepare("SELECT * FROM vendas WHERE tenant_id=? AND cod_ven=?");
    $stmt->execute([$tenantId, $codVen]);
    $os = $stmt->fetch();
    if ($os) {
        try {
            $db->prepare("UPDATE os_messages SET read_oficina = true WHERE tenant_id = ? AND cod_ven = ? AND sender_type = 'cliente'")
               ->execute([$tenantId, $codVen]);
        } catch(Exception $e) {}
    }
    
    $clientDetails = null;
    if ($os && !empty($os['cod_cli'])) {
        try {
            $stmtCli = $db->prepare("SELECT phone, email FROM clientes WHERE tenant_id = ? AND cod_cli = ?");
            $stmtCli->execute([$tenantId, $os['cod_cli']]);
            $clientDetails = $stmtCli->fetch(PDO::FETCH_ASSOC);
        } catch(Exception $e) {}
    }

    $vendedorNome = '—';
    if ($os && !empty($os['cod_vend'])) {
        try {
            $stmtVend = $db->prepare("SELECT name FROM vendedores WHERE tenant_id = ? AND cod_vend = ?");
            $stmtVend->execute([$tenantId, $os['cod_vend']]);
            $vendRow = $stmtVend->fetch();
            if ($vendRow) {
                $vendedorNome = $vendRow['name'];
            }
        } catch(Exception $e) {}
    }

    // Query all salespeople for dropdown
    $allVendedores = [];
    try {
        $currentCodVend = ($os && !empty($os['cod_vend'])) ? intval($os['cod_vend']) : 0;
        $stmtV = $db->prepare("SELECT cod_vend, name, status FROM vendedores WHERE tenant_id = ? AND (status = 'S' OR cod_vend = ?) ORDER BY name ASC");
        $stmtV->execute([$tenantId, $currentCodVend]);
        $allVendedores = $stmtV->fetchAll();
    } catch(Exception $e) {}

    if (!$os) {
        echo '<div class="card" style="text-align:center;padding:48px;"><div style="font-size:48px;margin-bottom:16px;">🔍</div><h3 style="color:#f8fafc;">OS não encontrada</h3><p style="color:#64748b;margin-top:8px;">A OS #' . $codVen . ' não foi encontrada.</p><a href="/?page=os" style="color:#60a5fa;margin-top:16px;display:inline-block;">← Voltar para lista</a></div>';
        return;
    }

    $stmtItens = $db->prepare("SELECT * FROM itens_venda WHERE tenant_id=? AND cod_ven=?");
    $stmtItens->execute([$tenantId, $codVen]);
    $itens = $stmtItens->fetchAll();

    $stmtServs = $db->prepare("SELECT * FROM servicos_venda WHERE tenant_id=? AND cod_ven=?");
    $stmtServs->execute([$tenantId, $codVen]);
    $servicos = $stmtServs->fetchAll();

    // Fotos (tabela pode não existir ainda)
    $fotos = [];
    try {
        $stmtFotos = $db->prepare("SELECT * FROM os_fotos WHERE tenant_id=? AND cod_ven=? ORDER BY id ASC");
        $stmtFotos->execute([$tenantId, $codVen]);
        $fotos = $stmtFotos->fetchAll();
    } catch (Exception $e) { /* tabela ainda não criada */ }

    // Motivos Contato
    $motivos = [];
    try {
        ensureMotivosTable();
        seedDefaultMotivos($tenantId);
        $stMot = $db->prepare("SELECT * FROM motivos_contato WHERE tenant_id=? AND ativo=true ORDER BY motivo");
        $stMot->execute([$tenantId]);
        $motivos = $stMot->fetchAll();
    } catch(Exception $e) {}
    
    $messages = [];
    try {
        $stmtMsgs = $db->prepare("SELECT * FROM os_messages WHERE tenant_id=? AND cod_ven=? ORDER BY created_at ASC");
        $stmtMsgs->execute([$tenantId, $codVen]);
        $messages = $stmtMsgs->fetchAll();
    } catch (Exception $e) { /* tabela ainda não criada */ }

    $prismas = [];
    try {
        $stmtPrismas = $db->prepare("SELECT * FROM prismas WHERE tenant_id=? ORDER BY LENGTH(name) ASC, name ASC");
        $stmtPrismas->execute([$tenantId]);
        $prismas = $stmtPrismas->fetchAll();
    } catch (Exception $e) {}

    // Inspeção Visual
    $inspecaoItens = [];
    $osInspecao = [];
    try {
        ensureInspecaoTables();
        seedDefaultInspecaoItems($tenantId);
        $stPad = $db->prepare("SELECT * FROM inspecao_itens_padrao WHERE tenant_id=? AND ativo=true ORDER BY categoria, ordem, id");
        $stPad->execute([$tenantId]);
        foreach ($stPad->fetchAll() as $row) {
            $inspecaoItens[$row['categoria']][] = $row;
        }
        $stInsp = $db->prepare("SELECT * FROM os_inspecao WHERE tenant_id=? AND cod_ven=?");
        $stInsp->execute([$tenantId, $codVen]);
        foreach ($stInsp->fetchAll() as $row) {
            $osInspecao[$row['categoria'].'||'.$row['item']] = $row;
        }
    } catch(Exception $e) {}

    $si = getStatusInfo($os['status_os'] ?? '');
    $totPecas = array_sum(array_map(fn($i) => (float)($i['valor'] ?? 0) * (float)($i['quant'] ?? 1), $itens));
    $totServs  = array_sum(array_map(fn($s) => (float)($s['total'] ?? 0), $servicos));
    $totGeral  = (float)($os['total_geral'] ?? 0) ?: ($totPecas + $totServs);

    // Fetch Audit Log History
    $historico = [];
    try {
        $stmtAudit = $db->prepare("SELECT * FROM os_historico WHERE tenant_id = ? AND cod_ven = ? ORDER BY created_at DESC");
        $stmtAudit->execute([$tenantId, $codVen]);
        $historico = $stmtAudit->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e) {}

    // Fetch Vehicle History (Prontuário)
    $vehicleHistory = [];
    if (!empty($os['placa'])) {
        try {
            $stmtVeh = $db->prepare("
                SELECT cod_ven, data_ven, total_geral, status_os, status_desc, km, defeito, obs 
                FROM vendas 
                WHERE tenant_id = ? AND UPPER(REPLACE(placa, '-', '')) = UPPER(REPLACE(?, '-', ''))
                ORDER BY data_hora_ven DESC
            ");
            $stmtVeh->execute([$tenantId, $os['placa']]);
            $vehicleHistory = $stmtVeh->fetchAll(PDO::FETCH_ASSOC);
        } catch(Exception $e) {}
    }

    ?>
    <!-- OS Detail Styles -->
    <style>
    .os-det-header{background:var(--bg-card);border:1px solid var(--border);border-radius:16px;padding:28px;margin-bottom:20px;}
    .os-det-title{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:12px;}
    .os-det-num{font-size:28px;font-weight:800;color:#f8fafc;}
    .os-status-pill{display:inline-flex;align-items:center;gap:8px;padding:8px 18px;border-radius:20px;font-size:13px;font-weight:700;border:1px solid;}
    .os-meta-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:16px;}
    .os-meta-item .lbl{font-size:11px;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:.5px;}
    .os-meta-item .val{font-size:14px;font-weight:600;color:#e2e8f0;margin-top:3px;}
    .os-det-body{display:grid;grid-template-columns:1fr 1fr;gap:20px;}
    @media(max-width:900px){.os-det-body{grid-template-columns:1fr;}}
    .os-edit-card{background:var(--bg-card);border:1px solid var(--border);border-radius:16px;padding:24px;}
    .os-edit-card h3{font-size:14px;font-weight:700;color:#f8fafc;margin-bottom:16px;display:flex;align-items:center;gap:8px;}
    .field-group{margin-bottom:14px;}
    .field-group label{display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;}
    .field-group input,.field-group select,.field-group textarea{width:100%;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:10px;color:#e2e8f0;font-family:inherit;font-size:13px;padding:10px 14px;outline:none;transition:all .2s;}
    .field-group input:focus,.field-group select:focus,.field-group textarea:focus{border-color:#3b82f6;background:rgba(59,130,246,.07);}
    .field-group textarea{resize:vertical;min-height:80px;}
    .field-group select option{background:#1e293b;}
    .btn-save-os{width:100%;padding:12px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:none;border-radius:10px;color:#fff;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;transition:all .2s;margin-top:4px;}
    .btn-save-os:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(59,130,246,.35);}
    .btn-save-os:disabled{opacity:.6;cursor:not-allowed;}
    .save-msg{font-size:12px;text-align:center;margin-top:8px;min-height:18px;color:#34d399;}

    .foto-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:14px;}
    .foto-thumb{position:relative;aspect-ratio:1;border-radius:10px;overflow:hidden;background:rgba(255,255,255,.05);border:1px solid var(--border);}
    .foto-thumb img{width:100%;height:100%;object-fit:cover;display:block;}
    .foto-del{position:absolute;top:4px;right:4px;background:rgba(239,68,68,.85);border:none;border-radius:6px;color:#fff;font-size:11px;padding:3px 6px;cursor:pointer;display:none;}
    .foto-thumb:hover .foto-del{display:block;}
    .foto-upload-area{border:2px dashed rgba(255,255,255,.15);border-radius:12px;padding:24px;text-align:center;cursor:pointer;transition:all .2s;background:rgba(255,255,255,.02);}
    .foto-upload-area:hover,.foto-upload-area.drag-over{border-color:#3b82f6;background:rgba(59,130,246,.07);}
    .foto-upload-area p{font-size:12px;color:#64748b;margin-top:8px;}

    .foto-cat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:14px;}
    @media(max-width:900px){.foto-cat-grid{grid-template-columns:repeat(2,1fr);}}
    .foto-cat-card{cursor:pointer;border-radius:12px;overflow:hidden;background:rgba(255,255,255,.03);border:1px solid var(--border);transition:all .2s;text-align:center;}
    .foto-cat-card:hover{border-color:#3b82f6;transform:translateY(-2px);box-shadow:0 8px 24px rgba(59,130,246,.15);}
    .foto-cat-card.has-photos{border-color:rgba(16,185,129,.3);}
    .foto-cat-img{position:relative;aspect-ratio:4/3;overflow:hidden;background:#0f172a;}
    .foto-cat-img img{width:100%;height:100%;object-fit:cover;display:block;opacity:.7;transition:opacity .2s;}
    .foto-cat-img img.wireframe-icon{opacity:.5;object-fit:contain;padding:8px;}
    .foto-cat-card:hover .foto-cat-img img.wireframe-icon{opacity:.85;}
    .foto-cat-card:hover .foto-cat-img img{opacity:1;}
    .foto-cat-card.has-photos .foto-cat-img img{opacity:1;}
    .foto-cat-badge{position:absolute;top:6px;right:6px;background:#10b981;color:#fff;font-size:10px;font-weight:700;padding:2px 8px;border-radius:10px;}
    .foto-cat-overlay{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.4);opacity:0;transition:opacity .2s;font-size:28px;}
    .foto-cat-card:hover .foto-cat-overlay{opacity:1;}
    .foto-cat-label{font-size:12px;font-weight:700;color:var(--text);padding:8px 8px 2px;}
    .foto-cat-status{font-size:10px;color:var(--text-muted);padding:0 8px 8px;}
    #fotoInput{display:none;}

    .insp-accordion{border-bottom:1px solid var(--border);}
    .insp-acc-header{width:100%;background:none;border:none;padding:14px 20px;display:flex;align-items:center;gap:10px;cursor:pointer;color:var(--text);font-family:inherit;font-size:14px;transition:background .15s;}
    .insp-acc-header:hover{background:rgba(255,255,255,.03);}
    .insp-acc-arrow{font-size:10px;color:var(--text-muted);transition:transform .2s;}
    .insp-accordion.open .insp-acc-arrow{transform:rotate(90deg);}
    .insp-acc-title{font-weight:700;flex:1;text-align:left;}
    .insp-acc-count{font-size:11px;color:var(--text-muted);font-weight:400;}
    .insp-acc-alert{font-size:10px;background:rgba(245,158,11,.15);color:#f59e0b;padding:2px 8px;border-radius:8px;font-weight:600;}
    .insp-acc-body{display:none;padding:0 20px 12px;}
    .insp-accordion.open .insp-acc-body{display:block;}
    .insp-item{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:8px 0;border-bottom:1px solid rgba(255,255,255,.04);}
    .insp-item-name{flex:1;font-size:13px;color:var(--text);min-width:150px;}
    .insp-item-btns{display:flex;gap:4px;}
    .insp-btn{width:32px;height:32px;border-radius:8px;border:1px solid rgba(255,255,255,.1);background:rgba(255,255,255,.03);color:var(--text-muted);cursor:pointer;font-size:14px;display:flex;align-items:center;justify-content:center;transition:all .15s;}
    .insp-btn:hover{background:rgba(255,255,255,.08);}
    .insp-btn.ok.active{background:#10b981;color:#fff;border-color:#10b981;}
    .insp-btn.atencao.active{background:#f59e0b;color:#fff;border-color:#f59e0b;}
    .insp-btn.reprovado.active{background:#ef4444;color:#fff;border-color:#ef4444;}
    .insp-btn.obs-btn.has-obs{background:rgba(59,130,246,.15);color:#60a5fa;border-color:rgba(59,130,246,.3);}
    .insp-obs-area{width:100%;margin-top:4px;}
    .insp-obs-input{width:100%;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:8px;padding:6px 10px;color:#fff;font-size:12px;font-family:inherit;outline:none;}

    .os-table{width:100%;border-collapse:collapse;margin-bottom:20px;}
    .os-table th{padding:10px 12px;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--border);text-align:left;}
    .os-table td{padding:10px 12px;font-size:13px;color:#e2e8f0;border-bottom:1px solid rgba(255,255,255,.04);}
    .os-table tr:last-child td{border-bottom:none;}
    .cancelled{text-decoration:line-through;color:#64748b;}
    .totals-row{background:rgba(59,130,246,.08);border-radius:10px;padding:16px 20px;display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;}
    .totals-row .tlabel{font-size:12px;color:#94a3b8;font-weight:600;}
    .totals-row .tval{font-size:16px;font-weight:800;color:#f8fafc;}
    .total-geral-box{background:linear-gradient(135deg,rgba(59,130,246,.2),rgba(16,185,129,.15));border:1px solid rgba(59,130,246,.3);border-radius:14px;padding:20px 24px;display:flex;justify-content:space-between;align-items:center;}
    .total-geral-box .glabel{font-size:13px;font-weight:600;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;}
    .total-geral-box .gval{font-size:30px;font-weight:800;color:#f8fafc;}
    .obs-box{background:rgba(255,255,255,.03);border:1px solid var(--border);border-radius:12px;padding:16px;margin-top:16px;}
    .obs-box .obs-lbl{font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;}
    .obs-box .obs-txt{font-size:13px;color:#e2e8f0;white-space:pre-wrap;}
    .back-link{display:inline-flex;align-items:center;gap:6px;color:#60a5fa;font-size:13px;font-weight:600;margin-bottom:20px;transition:color .15s;}
    .back-link:hover{color:#93c5fd;}
    /* Dashboard & Visual Inspection Widget Styles */
    .dash-layout-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-top: 16px;
    }
    @media (max-width: 992px) {
        .dash-layout-grid {
            grid-template-columns: 1fr;
        }
    }
    .dash-column {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .dash-panel {
        background: rgba(255,255,255,0.02);
        border: 1px solid rgba(255,255,255,0.06);
        border-radius: 16px;
        padding: 20px;
        margin-bottom: 0;
    }
    .dash-panel-title {
        font-size: 12px;
        color: var(--text-muted);
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .dash-lights-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 8px;
    }
    .dash-light {
        width: 100%;
        aspect-ratio: 1.35;
        background: rgba(255,255,255,0.02);
        border: 1.5px solid rgba(255,255,255,0.05);
        border-radius: 12px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s;
        user-select: none;
        padding: 4px;
        position: relative;
    }
    .glass-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
    @media (max-width: 480px) {
        .glass-grid {
            grid-template-columns: 1fr;
        }
    }
    .dash-light-icon {
        width: 24px;
        height: 24px;
        color: #475569;
        transition: all 0.2s;
        display: block;
        margin: 0 auto;
    }
    .dash-light-label {
        font-size: 8px;
        color: #64748b;
        margin-top: 4px;
        text-align: center;
        font-weight: 600;
        text-transform: uppercase;
    }
    /* Glowing States */
    .dash-light.active.engine { background: rgba(245,158,11,0.08); border-color: #f59e0b; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
    .dash-light.active.engine .dash-light-icon { color: #f59e0b; filter: drop-shadow(0 0 4px #f59e0b); }
    .dash-light.active.airbag { background: rgba(239,68,68,0.08); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }
    .dash-light.active.airbag .dash-light-icon { color: #ef4444; filter: drop-shadow(0 0 4px #ef4444); }
    .dash-light.active.tracao { background: rgba(245,158,11,0.08); border-color: #f59e0b; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
    .dash-light.active.tracao .dash-light-icon { color: #f59e0b; filter: drop-shadow(0 0 4px #f59e0b); }
    .dash-light.active.bateria { background: rgba(239,68,68,0.08); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }
    .dash-light.active.bateria .dash-light-icon { color: #ef4444; filter: drop-shadow(0 0 4px #ef4444); }
    .dash-light.active.vela { background: rgba(245,158,11,0.08); border-color: #f59e0b; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
    .dash-light.active.vela .dash-light-icon { color: #f59e0b; filter: drop-shadow(0 0 4px #f59e0b); }
    .dash-light.active.oleo { background: rgba(239,68,68,0.08); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }
    .dash-light.active.oleo .dash-light-icon { color: #ef4444; filter: drop-shadow(0 0 4px #ef4444); }
    .dash-light.active.temp { background: rgba(239,68,68,0.08); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }
    .dash-light.active.temp .dash-light-icon { color: #ef4444; filter: drop-shadow(0 0 4px #ef4444); }
    .dash-light.active.abs { background: rgba(245,158,11,0.08); border-color: #f59e0b; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
    .dash-light.active.abs .dash-light-icon { color: #f59e0b; filter: drop-shadow(0 0 4px #f59e0b); }
    .dash-light.active.tpms { background: rgba(245,158,11,0.08); border-color: #f59e0b; box-shadow: 0 0 10px rgba(245,158,11,0.3); }
    .dash-light.active.tpms .dash-light-icon { color: #f59e0b; filter: drop-shadow(0 0 4px #f59e0b); }
    .dash-light.active.freio { background: rgba(239,68,68,0.08); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }
    .dash-light.active.freio .dash-light-icon { color: #ef4444; filter: drop-shadow(0 0 4px #ef4444); }

    /* Fuel Level Selector */
    .fuel-selector {
        display: flex;
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.06);
        border-radius: 12px;
        overflow: hidden;
    }
    .fuel-option {
        flex: 1;
        text-align: center;
        padding: 12px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 700;
        color: #64748b;
        border-right: 1px solid rgba(255,255,255,0.05);
        transition: all 0.2s;
    }
    .fuel-option:last-child {
        border-right: none;
    }
    .fuel-option.active {
        background: linear-gradient(135deg, rgba(59,130,246,0.15), rgba(16,185,129,0.1));
        color: #34d399;
    }

    /* Tire Map Selector */
    .tire-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
    @media (max-width: 480px) {
        .tire-grid {
            grid-template-columns: 1fr;
        }
    }
    .tire-card {
        background: rgba(255,255,255,0.02);
        border: 1px solid rgba(255,255,255,0.06);
        border-radius: 12px;
        padding: 12px;
        width: 100%;
        box-sizing: border-box;
    }
    .tire-card.estepe {
        grid-column: span 2;
    }
    @media (max-width: 480px) {
        .tire-card.estepe {
            grid-column: span 1;
        }
    }
    .tire-title {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--text-muted);
        margin-bottom: 8px;
    }
    .tire-status-btns {
        display: flex;
        gap: 6px;
    }
    .tire-status-btn {
        flex: 1;
        border: 1px solid rgba(255,255,255,0.06);
        border-radius: 6px;
        padding: 6px;
        font-size: 10px;
        font-weight: 700;
        cursor: pointer;
        background: rgba(255,255,255,0.02);
        color: #64748b;
        transition: all 0.15s;
        text-align: center;
    }
    .tire-status-btn.active.ok { background: rgba(16,185,129,0.15); color: #34d399; border-color: #10b981; }
    .tire-status-btn.active.atencao { background: rgba(245,158,11,0.15); color: #fbbf24; border-color: #f59e0b; }
    .tire-status-btn.active.reprovado { background: rgba(239,68,68,0.15); color: #f87171; border-color: #ef4444; }

    </style>

    <a href="/?page=os" class="back-link">← Voltar para lista</a>

    <!-- Header da OS -->
    <div class="os-det-header">
        <div class="os-det-title">
            <div class="os-det-num">OS #<?= htmlspecialchars($os['cod_ven']) ?></div>
            <div class="os-status-pill" style="color:<?= $si['color'] ?>;background:<?= $si['bg'] ?>;border-color:<?= $si['color'] ?>33;">
                <?= $si['icon'] ?> <?= htmlspecialchars($si['label']) ?>
            </div>
        </div>
        <div class="os-meta-grid" style="grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));">
            <div class="os-meta-item">
                <div class="lbl">Cliente</div>
                <div class="val" title="Código: #<?= htmlspecialchars($os['cod_cli'] ?? '') ?>"><?= htmlspecialchars($os['cliente_nome'] ?? '—') ?></div>
            </div>
            <div class="os-meta-item">
                <div class="lbl">WhatsApp / Contato</div>
                <div class="val">
                    <?php if (!empty($clientDetails['phone'])): ?>
                        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $clientDetails['phone']) ?>" target="_blank" style="color:#34d399;text-decoration:none;display:inline-flex;align-items:center;gap:4px;font-weight:700;">
                            🟢 <?= htmlspecialchars($clientDetails['phone']) ?>
                        </a>
                    <?php else: ?>
                        <span style="color:#64748b;">Não informado</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="os-meta-item">
                <div class="lbl">E-mail</div>
                <div class="val" style="font-size:13px;word-break:break-all;" title="<?= htmlspecialchars($clientDetails['email'] ?? '') ?>">
                    <?= htmlspecialchars($clientDetails['email'] ?: '—') ?>
                </div>
            </div>
            <div class="os-meta-item">
                <div class="lbl">Veículo</div>
                <div class="val"><?= htmlspecialchars(trim(($os['veiculo'] ?? '') . ' ' . ($os['modelo'] ?? ''))) ?: '—' ?></div>
            </div>
            <div class="os-meta-item">
                <div class="lbl">Placa</div>
                <div class="val" style="font-family:monospace;letter-spacing:2px;"><?= htmlspecialchars($os['placa'] ?? '—') ?></div>
            </div>
            <div class="os-meta-item">
                <div class="lbl">KM Original</div>
                <div class="val"><?= $os['km'] ? number_format((float)$os['km'], 0, ',', '.') . ' km' : '—' ?></div>
            </div>
            <div class="os-meta-item">
                <div class="lbl">Abertura</div>
                <div class="val"><?= $os['data_hora_ven'] ? date('d/m/Y H:i', strtotime($os['data_hora_ven'])) : '—' ?></div>
            </div>
            <div class="os-meta-item">
                <div class="lbl">Vendedor / Consultor</div>
                <div class="val" style="color:#60a5fa;font-weight:700;"><?= htmlspecialchars($vendedorNome) ?></div>
            </div>
            <?php if (strtoupper(trim($os['status_os'] ?? '')) === 'F'): ?>
            <div class="os-meta-item">
                <div class="lbl" style="color:#10b981;">✔ Faturado em</div>
                <div class="val" style="color:#34d399;font-weight:700;">
                    <?= $os['dtmudanca'] ? date('d/m/Y H:i', strtotime($os['dtmudanca'])) : ($os['data_entrega'] ? date('d/m/Y', strtotime($os['data_entrega'])) : '—') ?>
                </div>
            </div>
            <?php elseif (strtoupper(trim($os['status_os'] ?? '')) === 'C'): ?>
            <div class="os-meta-item">
                <div class="lbl" style="color:#ef4444;">✖ Cancelado em</div>
                <div class="val" style="color:#f87171;font-weight:700;">
                    <?= $os['dtmudanca'] ? date('d/m/Y H:i', strtotime($os['dtmudanca'])) : '—' ?>
                </div>
            </div>
            <?php else: ?>
            <div class="os-meta-item">
                <div class="lbl">Previsão Entrega</div>
                <div class="val" style="color:#fbbf24;"><?= $os['data_entrega'] ? date('d/m/Y H:i', strtotime($os['data_entrega'])) : 'A definir' ?></div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Defeito e Obs (OS_DEFEITO e OS_OBS) -->
        <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.06); display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
            <div>
                <div style="font-size: 11px; color: #94a3b8; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 6px;">🚨 Queixa / Defeito Relatado (OS_DEFEITO)</div>
                <div style="font-size: 13px; color: #f8fafc; line-height: 1.45; background: rgba(239,68,68,0.03); padding: 12px; border-radius: 8px; border-left: 3px solid #ef4444; min-height: 50px;">
                    <?= !empty($os['defeito']) ? nl2br(htmlspecialchars($os['defeito'])) : '<span style="color:#64748b;font-style:italic;">Nenhum defeito registrado na abertura desta OS.</span>' ?>
                </div>
            </div>
            <div>
                <div style="font-size: 11px; color: #94a3b8; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 6px;">📋 Diagnóstico / Observações do Sistema</div>
                <div style="font-size: 13px; color: #f8fafc; line-height: 1.45; background: rgba(59,130,246,0.03); padding: 12px; border-radius: 8px; border-left: 3px solid #3b82f6; min-height: 50px;">
                    <?= !empty($os['obs']) ? nl2br(htmlspecialchars($os['obs'])) : '<span style="color:#64748b;font-style:italic;">Nenhuma observação cadastrada.</span>' ?>
                </div>
            </div>
        </div>
    </div>

    <!-- OS Tabs Navigation Bar -->
    <div class="os-tabs-nav" style="display:flex;gap:4px;background:rgba(255,255,255,.03);padding:4px;border-radius:12px;border:1px solid rgba(255,255,255,.05);margin-bottom:20px;overflow-x:auto;">
        <button class="os-tab-btn active" onclick="switchOsTab('geral', this)" style="padding:10px 18px;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;background:#3b82f6;color:#fff;transition:all .15s;white-space:nowrap;display:flex;align-items:center;gap:6px;">📋 Geral</button>
        <button class="os-tab-btn" onclick="switchOsTab('inspecao', this)" style="padding:10px 18px;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;background:transparent;color:#94a3b8;transition:all .15s;white-space:nowrap;display:flex;align-items:center;gap:6px;">🔍 Inspeção Visual</button>
        <button class="os-tab-btn" onclick="switchOsTab('fotos', this)" style="padding:10px 18px;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;background:transparent;color:#94a3b8;transition:all .15s;white-space:nowrap;display:flex;align-items:center;gap:6px;">📷 Fotos</button>
        <button class="os-tab-btn" onclick="switchOsTab('chat', this)" style="padding:10px 18px;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;background:transparent;color:#94a3b8;transition:all .15s;white-space:nowrap;display:flex;align-items:center;gap:6px;">💬 Interação</button>
        <button class="os-tab-btn" onclick="switchOsTab('historico', this)" style="padding:10px 18px;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;background:transparent;color:#94a3b8;transition:all .15s;white-space:nowrap;display:flex;align-items:center;gap:6px;">🕒 Histórico</button>
    </div>

    <!-- Tab: Geral -->
    <div id="tab-geral" class="os-tab-content">
        <!-- Body: Edição + Fotos | Serviços + Peças -->
        <div class="os-det-body">

        <!-- Coluna Esquerda: Campos editáveis + Fotos -->
        <div>
            <div class="os-edit-card">
                <h3>✏️ Editar Informações</h3>
                <form id="formOsSave">
                    <input type="hidden" name="cod_ven" value="<?= intval($os['cod_ven']) ?>">
                    <div class="field-group">
                        <label>KM de Entrada</label>
                        <input type="number" name="km_entrada" id="km_entrada" placeholder="Ex: 52000" value="<?= htmlspecialchars($os['km_entrada'] ?? '') ?>">
                    </div>
                    <div class="field-group">
                        <label style="color:#ef4444;">🚩 Prisma Alocado (Triagem)</label>
                        <select name="prisma_id" id="prisma_id" onchange="if(this.value) document.getElementById('box_id').value = '';">
                            <option value="">— Nenhum —</option>
                            <?php foreach ($prismas as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= ($os['prisma_id'] ?? '') == $p['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['name']) ?> (<?= $p['status'] ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field-group">
                        <label style="color:#3b82f6;">🚗 Box Alocado (Oficina)</label>
                        <select name="box_id" id="box_id" onchange="if(this.value) document.getElementById('prisma_id').value = '';">
                            <option value="">— Nenhum —</option>
                            <?php foreach ($boxes as $b): ?>
                            <option value="<?= $b['id'] ?>" <?= ($os['box_id'] ?? '') == $b['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($b['name']) ?> (<?= $b['status'] ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field-group">
                        <label>Vendedor / Consultor</label>
                        <select name="cod_vend" id="cod_vend">
                            <option value="">— Sem Vendedor —</option>
                            <?php foreach ($allVendedores as $v): ?>
                            <option value="<?= $v['cod_vend'] ?>" <?= ($os['cod_vend'] ?? '') == $v['cod_vend'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($v['name']) ?> <?= $v['status'] !== 'S' ? '(Inativo)' : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field-group">
                        <label>Observações Web</label>
                        <textarea name="web_obs" id="web_obs" rows="4" placeholder="Observações internas..."><?= htmlspecialchars($os['web_obs'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn-save-os" id="btnSaveOs">💾 Salvar Alterações</button>
                    <div class="save-msg" id="saveMsg"></div>
                </form>
                <!-- Divider -->
                <div style="margin:20px 0;border-top:1px solid var(--border);"></div>

                <!-- Próximo Contato -->
                <h3 style="font-size:14px;color:#f8fafc;margin-bottom:12px;display:flex;align-items:center;gap:6px;">📞 Próximo Contato</h3>
                <form id="formProxContato">
                    <input type="hidden" name="cod_ven" value="<?= intval($os['cod_ven']) ?>">
                    <div class="field-group" style="margin-bottom:12px;">
                        <label style="font-size:11px;color:#94a3b8;font-weight:600;display:block;margin-bottom:4px;">Atalho de Período</label>
                        <select onchange="calculateNextContactDate(this.value)" style="width:100%;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:8px;padding:8px 12px;color:#fff;font-family:inherit;font-size:13px;outline:none;">
                            <option value="">— Selecione para calcular a data automaticamente —</option>
                            <option value="15">Quinzenal (15 dias)</option>
                            <option value="30">Mensal (30 dias)</option>
                            <option value="90">Trimestral (90 dias)</option>
                            <option value="180">Semestral (180 dias)</option>
                            <option value="365">Anual (365 dias)</option>
                        </select>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                        <div class="field-group">
                            <label style="font-size:11px;color:#94a3b8;font-weight:600;display:block;margin-bottom:4px;">Data</label>
                            <input type="date" name="data_agenda" required style="width:100%;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:8px;padding:8px 12px;color:#fff;font-family:inherit;">
                        </div>
                        <div class="field-group">
                            <label style="font-size:11px;color:#94a3b8;font-weight:600;display:block;margin-bottom:4px;">Hora</label>
                            <input type="time" name="hora_inicio" required style="width:100%;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:8px;padding:8px 12px;color:#fff;font-family:inherit;">
                        </div>
                    </div>
                    <div class="field-group" style="margin-bottom:12px;">
                        <label style="font-size:11px;color:#94a3b8;font-weight:600;display:block;margin-bottom:4px;">Motivo</label>
                        <select id="motivoSelect" onchange="if(this.value === 'outro') { document.getElementById('motivoManualArea').style.display='block'; document.getElementById('motivoManualInput').value=''; document.getElementById('motivoManualInput').focus(); } else { document.getElementById('motivoManualArea').style.display='none'; document.getElementById('motivoManualInput').value=this.value; }" style="width:100%;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:8px;padding:8px 12px;color:#fff;font-family:inherit;font-size:13px;outline:none;margin-bottom:8px;">
                            <?php foreach ($motivos as $m): ?>
                            <option value="<?= htmlspecialchars($m['motivo']) ?>"><?= htmlspecialchars($m['motivo']) ?></option>
                            <?php endforeach; ?>
                            <option value="outro" selected>Outro (Digitar Manualmente)...</option>
                        </select>
                    </div>
                    <div class="field-group" id="motivoManualArea" style="margin-bottom:12px; display:block;">
                        <input type="text" name="servico" id="motivoManualInput" placeholder="Digite o motivo personalizado..." style="width:100%;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:8px;padding:8px 12px;color:#fff;font-family:inherit;font-size:13px;outline:none;">
                    </div>
                    <button type="submit" style="width:100%;background:#10b981;border:none;border-radius:8px;padding:10px;color:#fff;font-size:13px;font-weight:600;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:6px;">🗓️ Agendar Próximo Contato</button>
                </form>
                <div id="proxContatoMsg" style="font-size:12px;margin-top:8px;min-height:18px;text-align:center;"></div>
                
                <?php
                // Show existing scheduled contacts for this OS
                try {
                    $dbAg = getDB();
                    $futAg = $dbAg->prepare("SELECT * FROM agendamentos WHERE tenant_id=? AND placa=? AND data_agenda >= CURRENT_DATE ORDER BY data_agenda, hora_inicio LIMIT 5");
                    $futAg->execute([$tenantId, $os['placa'] ?? '']);
                    $futureAppts = $futAg->fetchAll();
                    if (!empty($futureAppts)):
                ?>
                <div style="margin-top:16px;border-top:1px solid rgba(255,255,255,0.06);padding-top:12px;">
                    <div style="font-size:12px;color:var(--text-muted);font-weight:600;margin-bottom:8px;">Agendamentos futuros deste veículo:</div>
                    <?php foreach ($futureAppts as $fa): ?>
                    <div style="display:flex;align-items:center;gap:8px;padding:6px 0;font-size:13px;color:var(--text);border-bottom:1px solid rgba(255,255,255,0.04);">
                        <span style="color:#10b981;font-weight:700;"><?= date('d/m/Y', strtotime($fa['data_agenda'])) ?></span>
                        <span style="color:var(--text-muted);"><?= substr($fa['hora_inicio']??'',0,5) ?></span>
                        <span><?= htmlspecialchars($fa['servico'] ?? '') ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php } catch(Exception $e) {} ?>
            </div>

            <!-- Defeito / Obs originais -->
            <?php if (!empty($os['defeito'])): ?>
            <div class="obs-box" style="margin-top:20px;">
                <div class="obs-lbl">🔎 Defeito Relatado pelo Cliente</div>
                <div class="obs-txt"><?= htmlspecialchars($os['defeito']) ?></div>
            </div>
            <?php endif; ?>
            <?php if (!empty($os['obs'])): ?>
            <div class="obs-box" style="margin-top:12px;">
                <div class="obs-lbl">📝 Observações</div>
                <div class="obs-txt"><?= htmlspecialchars($os['obs']) ?></div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Coluna Direita: Serviços + Peças + Totais -->
        <div>
            <div class="os-edit-card">
                <h3>🛠️ Serviços & Mão de Obra</h3>
                <?php if (empty($servicos)): ?>
                <p style="color:#64748b;font-size:13px;text-align:center;padding:16px 0;">Nenhum serviço registrado.</p>
                <?php else: ?>
                <table class="os-table">
                    <thead><tr><th>Técnico</th><th>Descrição</th><th style="text-align:right;">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($servicos as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['tecnico_nome'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($s['descricao'] ?? '—') ?></td>
                        <td style="text-align:right;font-weight:600;">R$ <?= number_format((float)($s['total'] ?? 0), 2, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>

                <h3 style="margin-top:20px;">🔩 Peças Utilizadas</h3>
                <?php if (empty($itens)): ?>
                <p style="color:#64748b;font-size:13px;text-align:center;padding:16px 0;">Nenhuma peça registrada.</p>
                <?php else: ?>
                <table class="os-table">
                    <thead><tr><th>Cód</th><th>Descrição</th><th style="text-align:center;">Qtd</th><th style="text-align:right;">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($itens as $item): ?>
                    <?php $cancelado = ($item['cancelado'] ?? 0) == 1; ?>
                    <tr class="<?= $cancelado ? 'cancelled' : '' ?>">
                        <td><?= htmlspecialchars($item['cod_pro'] ?? '') ?></td>
                        <td><?= htmlspecialchars($item['descricao'] ?? '—') ?></td>
                        <td style="text-align:center;"><?= $item['quant'] ?></td>
                        <td style="text-align:right;font-weight:600;"><?= $cancelado ? '<s>' : '' ?>R$ <?= number_format((float)($item['valor'] ?? 0) * (float)($item['quant'] ?? 1), 2, ',', '.') ?><?= $cancelado ? '</s>' : '' ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>

                <!-- Totais -->
                <div class="totals-row" style="margin-top:16px;">
                    <span class="tlabel">Peças</span>
                    <span class="tval">R$ <?= number_format($totPecas, 2, ',', '.') ?></span>
                </div>
                <div class="totals-row">
                    <span class="tlabel">Serviços</span>
                    <span class="tval">R$ <?= number_format($totServs, 2, ',', '.') ?></span>
                </div>
                <div class="total-geral-box">
                    <div>
                        <div class="glabel">Total Geral da OS</div>
                        <div style="font-size:12px;color:#64748b;margin-top:2px;">Peças + Mão de Obra</div>
                    </div>
                    <div class="gval">R$ <?= number_format($totGeral, 2, ',', '.') ?></div>
                </div>
            </div>
        </div>
    </div>
    </div> <!-- /tab-geral -->

    <!-- Tab: Fotos -->
    <div id="tab-fotos" class="os-tab-content" style="display:none;">
        <div style="max-width:800px;margin:0 auto;">
            <!-- Fotos por Categoria (Entrada / Saída) -->
            <div class="os-edit-card" style="margin-top:20px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
                    <h3 style="margin:0;font-size:15px;color:#f8fafc;display:flex;align-items:center;gap:8px;">📷 Fotos da OS</h3>
                    <div style="display:flex;gap:4px;background:rgba(255,255,255,.05);padding:3px;border-radius:10px;border:1px solid rgba(255,255,255,.1);">
                        <button type="button" id="btnTabEntrada" class="foto-tab-btn active" style="padding:6px 14px;border:none;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;background:#3b82f6;color:#fff;transition:all .15s;">Entrada</button>
                        <button type="button" id="btnTabSaida" class="foto-tab-btn" style="padding:6px 14px;border:none;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;background:transparent;color:#94a3b8;transition:all .15s;">Saida</button>
                    </div>
                </div>
                <?php
                $categories = [
                    'frontal' => ['label'=>'Frontal', 'icon'=>'/assets/jeep/frontal.png'],
                    'traseira' => ['label'=>'Traseira', 'icon'=>'/assets/jeep/traseira.png'],
                    'lateral_dir' => ['label'=>'Lateral Direita', 'icon'=>'/assets/jeep/lateral_dir.png'],
                    'lateral_esq' => ['label'=>'Lateral Esquerda', 'icon'=>'/assets/jeep/lateral_esq.png'],
                    'motor' => ['label'=>'Motor', 'icon'=>'/assets/jeep/motor.png'],
                    'porta_malas' => ['label'=>'Porta-Malas', 'icon'=>'/assets/jeep/porta_malas.png'],
                    'teto' => ['label'=>'Teto', 'icon'=>'/assets/jeep/teto.png'],
                    'interior' => ['label'=>'Interior', 'icon'=>'/assets/jeep/interior.png'],
                ];

                $fotosEntradaPorCat = [];
                $fotosSaidaPorCat = [];

                foreach ($fotos as $f) {
                    $isSaida = (isset($f['tipo']) && $f['tipo'] === 'saida') || (stripos($f['filename'], 'saida_') === 0);
                    $matched = false;
                    foreach ($categories as $catKey => $catInfo) {
                        if (stripos($f['filename'], $catKey) !== false) {
                            if ($isSaida) $fotosSaidaPorCat[$catKey][] = $f;
                            else $fotosEntradaPorCat[$catKey][] = $f;
                            $matched = true;
                            break;
                        }
                    }
                    if (!$matched) {
                        if ($isSaida) $fotosSaidaPorCat['outros'][] = $f;
                        else $fotosEntradaPorCat['outros'][] = $f;
                    }
                }
                ?>
                <!-- ENTRADA GRID -->
                <div id="fotoGridEntrada" class="foto-cat-grid">
                    <?php foreach ($categories as $catKey => $catInfo):
                        $catFotos = $fotosEntradaPorCat[$catKey] ?? [];
                        $catCount = count($catFotos);
                        $hasPhotos = $catCount > 0;
                    ?>
                    <div class="foto-cat-card <?= $hasPhotos ? 'has-photos' : '' ?>" onclick="openCatUpload('<?= $catKey ?>', 'entrada')">
                        <div class="foto-cat-img">
                            <?php if ($hasPhotos): ?>
                            <img src="/uploads/<?= $tenant['id'] ?>/<?= intval($os['cod_ven']) ?>/<?= htmlspecialchars($catFotos[array_key_last($catFotos)]['filename']) ?>" alt="<?= $catInfo['label'] ?>">
                            <?php else: ?>
                            <img src="<?= $catInfo['icon'] ?>" alt="<?= $catInfo['label'] ?>" class="wireframe-icon">
                            <?php endif; ?>
                            <?php if ($hasPhotos): ?>
                            <div class="foto-cat-badge">✓ <?= $catCount ?></div>
                            <?php endif; ?>
                            <div class="foto-cat-overlay"><span>📷</span></div>
                        </div>
                        <div class="foto-cat-label"><?= $catInfo['label'] ?></div>
                        <div class="foto-cat-status"><?= $hasPhotos ? $catCount . ' foto' . ($catCount > 1 ? 's' : '') : 'Sem fotos' ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- SAÍDA GRID -->
                <div id="fotoGridSaida" class="foto-cat-grid" style="display:none;">
                    <?php foreach ($categories as $catKey => $catInfo):
                        $catFotos = $fotosSaidaPorCat[$catKey] ?? [];
                        $catCount = count($catFotos);
                        $hasPhotos = $catCount > 0;
                    ?>
                    <div class="foto-cat-card <?= $hasPhotos ? 'has-photos' : '' ?>" style="border-color:rgba(16,185,129,.2);" onclick="openCatUpload('<?= $catKey ?>', 'saida')">
                        <div class="foto-cat-img">
                            <?php if ($hasPhotos): ?>
                            <img src="/uploads/<?= $tenant['id'] ?>/<?= intval($os['cod_ven']) ?>/<?= htmlspecialchars($catFotos[array_key_last($catFotos)]['filename']) ?>" alt="<?= $catInfo['label'] ?>">
                            <?php else: ?>
                            <img src="<?= $catInfo['icon'] ?>" alt="<?= $catInfo['label'] ?>" class="wireframe-icon">
                            <?php endif; ?>
                            <?php if ($hasPhotos): ?>
                            <div class="foto-cat-badge" style="background:#10b981;">✓ <?= $catCount ?></div>
                            <?php endif; ?>
                            <div class="foto-cat-overlay"><span>📷</span></div>
                        </div>
                        <div class="foto-cat-label"><?= $catInfo['label'] ?></div>
                        <div class="foto-cat-status"><?= $hasPhotos ? $catCount . ' foto' . ($catCount > 1 ? 's' : '') : 'Sem fotos' ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <input type="file" id="fotoInput" accept="image/*" multiple style="display:none;">
                <input type="hidden" id="fotoCatKey" value="">
                <div id="uploadMsg" style="font-size:12px;color:#34d399;text-align:center;margin-top:10px;min-height:18px;"></div>
            </div>

            <!-- Modal de Fotos da Categoria -->
            <div id="fotoModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.85);backdrop-filter:blur(4px);" onclick="if(event.target===this)closeFotoModal()">
                <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:90%;max-width:700px;max-height:85vh;background:#1e293b;border-radius:16px;border:1px solid rgba(255,255,255,.1);box-shadow:0 24px 48px rgba(0,0,0,.5);display:flex;flex-direction:column;overflow:hidden;">
                    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
                        <h3 id="fotoModalTitle" style="margin:0;font-size:16px;color:var(--text);">📷 Fotos</h3>
                        <div style="display:flex;gap:8px;align-items:center;">
                            <button onclick="document.getElementById('fotoInput').click()" style="background:#3b82f6;border:none;border-radius:8px;padding:6px 14px;color:#fff;font-size:12px;font-weight:600;cursor:pointer;">📤 Adicionar</button>
                            <button onclick="closeFotoModal()" style="background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:20px;padding:4px 8px;">✕</button>
                        </div>
                    </div>
                    <div id="fotoGrid" style="padding:16px;overflow-y:auto;display:grid;grid-template-columns:repeat(3,1fr);gap:10px;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab: Inspeção Visual -->
    <div id="tab-inspecao" class="os-tab-content" style="display:none;">
        <?php 
        $dashLights = $GLOBALS['dashLights'];
        $fuelOptions = [
            'reserva' => 'Reserva',
            '1/4' => '1/4',
            '1/2' => '1/2',
            '3/4' => '3/4',
            'cheio' => 'Cheio'
        ];
        $tireItems = [
            'Dianteiro Esquerdo' => 'Dianteiro Esquerdo (DE)',
            'Dianteiro Direito' => 'Dianteiro Direito (DD)',
            'Traseiro Esquerdo' => 'Traseiro Esquerdo (TE)',
            'Traseiro Direito' => 'Traseiro Direito (TD)',
            'Estepe' => 'Estepe / Reserva'
        ];
        $glassItems = [
            'Parabrisa Dianteiro' => 'Parabrisa Dianteiro',
            'Vidro Traseiro' => 'Vidro Traseiro'
        ];
        ?>
        <!-- Custom Visual Widgets Section (Admin) -->
        <div class="dash-layout-grid">
            <!-- Left Column: Painel & Combustível -->
            <div class="dash-column">
                <!-- Dashboard warning lights -->
                <div class="dash-panel">
                    <div class="dash-panel-title">⚠️ Lâmpadas de Alerta no Painel (Clique para acender/apagar):</div>
                    <div class="dash-lights-grid">
                        <?php foreach ($dashLights as $dl):
                            $curr = $osInspecao['Painel||'.$dl['key']]['status'] ?? 'ok';
                        ?>
                            <div class="dash-light <?= $curr === 'reprovado' ? 'active' : '' ?> <?= $dl['class'] ?>" 
                                 onclick="toggleDashLight(this, '<?= htmlspecialchars($dl['key']) ?>')">
                                <?= $dl['icon'] ?>
                                <span class="dash-light-label"><?= $dl['label'] ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Fuel Selection -->
                <div class="dash-panel" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <?php $currFuel = $osInspecao['Combustível||Nível']['status'] ?? ''; ?>
                    <div class="dash-panel-title">⛽ Nível de Combustível:</div>
                    <div style="flex-grow:1; display:flex; align-items:center; justify-content:center;">
                        <div class="fuel-selector" style="width:100%;">
                        <?php foreach ($fuelOptions as $val => $lbl): ?>
                            <div class="fuel-option <?= $currFuel === $val ? 'active' : '' ?>" 
                                 onclick="selectFuelLevel(this, '<?= $val ?>')">
                                <?= $lbl ?>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Vidros & Pneus -->
            <div class="dash-column">
                <!-- Glass condition -->
                <div class="dash-panel">
                    <div class="dash-panel-title">💎 Estado dos Vidros / Parabrisa:</div>
                    <div class="glass-grid">
                        <?php foreach ($glassItems as $key => $label):
                            $currGlass = $osInspecao['Vidros||'.$key]['status'] ?? 'ok';
                        ?>
                            <div class="tire-card" style="padding:8px;">
                                <div class="tire-title" style="font-size:10px;margin-bottom:6px;"><?= $label ?></div>
                                <div class="tire-status-btns">
                                    <button class="tire-status-btn ok <?= $currGlass==='ok'?'active':'' ?>" style="padding:4px; font-size:9px;" onclick="setGlassStatus(this, '<?= htmlspecialchars($key) ?>', 'ok')">Bom</button>
                                    <button class="tire-status-btn atencao <?= $currGlass==='atencao'?'active':'' ?>" style="padding:4px; font-size:9px;" onclick="setGlassStatus(this, '<?= htmlspecialchars($key) ?>', 'atencao')">Riscado</button>
                                    <button class="tire-status-btn reprovado <?= $currGlass==='reprovado'?'active':'' ?>" style="padding:4px; font-size:9px;" onclick="setGlassStatus(this, '<?= htmlspecialchars($key) ?>', 'reprovado')">Trincado</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Tires map layout -->
                <div class="dash-panel">
                    <div class="dash-panel-title">🚗 Estado Geral dos Pneus:</div>
                    <div class="tire-grid">
                        <?php foreach ($tireItems as $key => $label):
                            $currTire = $osInspecao['Pneus||'.$key]['status'] ?? 'ok';
                        ?>
                            <div class="tire-card <?= $key === 'Estepe' ? 'estepe' : '' ?>">
                                <div class="tire-title"><?= $label ?></div>
                                <div class="tire-status-btns">
                                    <button class="tire-status-btn ok <?= $currTire==='ok'?'active':'' ?>" onclick="setTireStatus(this, '<?= htmlspecialchars($key) ?>', 'ok')">Bom</button>
                                    <button class="tire-status-btn atencao <?= $currTire==='atencao'?'active':'' ?>" onclick="setTireStatus(this, '<?= htmlspecialchars($key) ?>', 'atencao')">Regular</button>
                                    <button class="tire-status-btn reprovado <?= $currTire==='reprovado'?'active':'' ?>" onclick="setTireStatus(this, '<?= htmlspecialchars($key) ?>', 'reprovado')">Ruim</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card" style="margin-top: 20px;">
        <div class="card-header">
            <div class="card-title">🔍 Checklist de Outros Itens</div>
            <span class="card-badge blue"><?= array_sum(array_map('count', $inspecaoItens)) ?> itens</span>
        </div>
        <div style="padding:0;">
            <?php foreach ($inspecaoItens as $catName => $items):
                if (in_array($catName, ['Painel', 'Combustível', 'Pneus', 'Vidros'])) continue;
                $catId = 'insp_' . preg_replace('/[^a-z0-9]/', '_', strtolower($catName));
                // Count non-ok items in this category
                $adjustedCount = 0;
                foreach ($items as $itm) {
                    $key = $catName.'||'.$itm['item'];
                    $st = $osInspecao[$key]['status'] ?? 'ok';
                    if ($st !== 'ok') $adjustedCount++;
                }
            ?>
            <div class="insp-accordion">
                <button class="insp-acc-header" onclick="this.parentElement.classList.toggle('open')">
                    <span class="insp-acc-arrow">▶</span>
                    <span class="insp-acc-title"><?= htmlspecialchars($catName) ?></span>
                    <span class="insp-acc-count"><?= count($items) ?> itens</span>
                    <?php if ($adjustedCount > 0): ?>
                    <span class="insp-acc-alert"><?= $adjustedCount ?> ajuste<?= $adjustedCount > 1 ? 's' : '' ?></span>
                    <?php endif; ?>
                </button>
                <div class="insp-acc-body">
                    <?php foreach ($items as $itm):
                        $key = $catName.'||'.$itm['item'];
                        $saved = $osInspecao[$key] ?? null;
                        $currentStatus = $saved['status'] ?? 'ok';
                        $currentObs = $saved['obs'] ?? '';
                    ?>
                    <div class="insp-item" data-cat="<?= htmlspecialchars($catName) ?>" data-item="<?= htmlspecialchars($itm['item']) ?>">
                        <div class="insp-item-name"><?= htmlspecialchars($itm['item']) ?></div>
                        <div class="insp-item-btns">
                            <button class="insp-btn ok <?= $currentStatus === 'ok' ? 'active' : '' ?>" onclick="setInspecao(this,'ok')" title="OK">✓</button>
                            <button class="insp-btn atencao <?= $currentStatus === 'atencao' ? 'active' : '' ?>" onclick="setInspecao(this,'atencao')" title="Atenção">⚠</button>
                            <button class="insp-btn reprovado <?= $currentStatus === 'reprovado' ? 'active' : '' ?>" onclick="setInspecao(this,'reprovado')" title="Reprovado">✕</button>
                            <button class="insp-btn obs-btn <?= !empty($currentObs) ? 'has-obs' : '' ?>" onclick="toggleInspObs(this)" title="Observação">💬</button>
                        </div>
                        <div class="insp-obs-area" style="display:<?= !empty($currentObs) ? 'block' : 'none' ?>;">
                            <input type="text" class="insp-obs-input" value="<?= htmlspecialchars($currentObs) ?>" placeholder="Observação..." onchange="saveInspecaoObs(this)">
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    </div>

    <!-- Tab: Interação / Chat -->
    <div id="tab-chat" class="os-tab-content" style="display:none;">
        <div class="card" style="margin-top: 20px;">
        <div class="card-header">
            <div class="card-title">💬 Interação com Cliente</div>
            <span class="card-badge blue"><?= count($messages) ?> mensagens</span>
        </div>
        <div id="chatMessages" style="padding:16px;max-height:400px;overflow-y:auto;display:flex;flex-direction:column;gap:8px;">
            <?php if (empty($messages)): ?>
            <div style="text-align:center;padding:20px;color:var(--text-muted);font-size:13px;">📭 Nenhuma interação registrada</div>
            <?php else: foreach ($messages as $msg):
                $isOficina = ($msg['sender_type'] ?? '') === 'oficina';
            ?>
            <div style="display:flex;flex-direction:column;align-items:<?= $isOficina ? 'flex-end' : 'flex-start' ?>;max-width:75%;<?= $isOficina ? 'align-self:flex-end;' : '' ?>">
                <div style="background:<?= $isOficina ? 'rgba(59,130,246,0.15)' : 'rgba(255,255,255,0.06)' ?>;border:1px solid <?= $isOficina ? 'rgba(59,130,246,0.2)' : 'rgba(255,255,255,0.08)' ?>;border-radius:12px;padding:10px 14px;">
                    <div style="font-size:13px;color:var(--text);line-height:1.5;"><?= nl2br(htmlspecialchars($msg['message'])) ?></div>
                </div>
                <div style="font-size:10px;color:var(--text-muted);margin-top:4px;padding:0 4px;">
                    <?= htmlspecialchars($msg['sender_name'] ?: ($isOficina ? 'Oficina' : 'Cliente')) ?> · <?= date('d/m H:i', strtotime($msg['created_at'])) ?>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>
        <!-- Send message form -->
        <div style="padding:12px 16px;border-top:1px solid var(--border);display:flex;gap:8px;">
            <input type="text" id="chatInput" placeholder="Digite uma mensagem para o cliente..." style="flex:1;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:10px;padding:10px 14px;color:#fff;font-family:inherit;font-size:13px;outline:none;" onkeydown="if(event.key==='Enter')sendChatMsg()">
            <button onclick="sendChatMsg()" style="background:#3b82f6;border:none;border-radius:10px;padding:10px 18px;color:#fff;font-size:13px;font-weight:600;cursor:pointer;white-space:nowrap;">📩 Enviar</button>
        </div>
    </div>
    </div>

    <!-- Tab: Histórico -->
    <div id="tab-historico" class="os-tab-content" style="display:none;">
        <?php
        // Fetch all services and items for vehicle history timeline (avoid N+1)
        $vehicleServices = [];
        $vehicleItems = [];
        if (!empty($vehicleHistory)) {
            $osIds = array_column($vehicleHistory, 'cod_ven');
            $inList = implode(',', array_map('intval', $osIds));
            
            try {
                $stS = $db->prepare("SELECT cod_ven, descricao, qtd, preco, total, tecnico_nome FROM servicos_venda WHERE tenant_id=? AND cod_ven IN ($inList)");
                $stS->execute([$tenantId]);
                foreach ($stS->fetchAll(PDO::FETCH_ASSOC) as $s) {
                    $vehicleServices[$s['cod_ven']][] = $s;
                }
                
                $stI = $db->prepare("SELECT cod_ven, descricao, quant, valor, desconto FROM itens_venda WHERE tenant_id=? AND cod_ven IN ($inList) AND (cancelado = 0 OR cancelado IS NULL)");
                $stI->execute([$tenantId]);
                foreach ($stI->fetchAll(PDO::FETCH_ASSOC) as $i) {
                    $vehicleItems[$i['cod_ven']][] = $i;
                }
            } catch(Exception $e) {}
        }
        ?>

        <!-- Vehicle Clinical History (Prontuário Médico) -->
        <div class="card" style="margin-top: 20px;">
            <div onclick="const pBody = document.getElementById('prontuario-body'); const pArrow = document.getElementById('prontuario-arrow'); if(pBody.style.display==='none'){pBody.style.display='block';pArrow.style.transform='rotate(90deg)';}else{pBody.style.display='none';pArrow.style.transform='rotate(0deg)';}" class="card-header" style="display:flex;justify-content:space-between;align-items:center;padding:18px 24px;cursor:pointer;user-select:none;">
                <div class="card-title" style="display:flex;align-items:center;gap:10px;">
                    <span style="font-size:18px;">📋</span>
                    <div>
                        <div style="font-size:15px;font-weight:800;color:#f8fafc;">Prontuário de Histórico do Veículo</div>
                        <div style="font-size:11px;color:#64748b;font-weight:600;margin-top:2px;">LINHA DO TEMPO DE ORDENS DE SERVIÇO</div>
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:12px;">
                    <span style="background:rgba(99,102,241,0.15);color:#818cf8;padding:4px 12px;border-radius:12px;font-size:12px;font-weight:700;letter-spacing:.5px;">
                        🚘 Placa: <?= htmlspecialchars($os['placa']) ?>
                    </span>
                    <span id="prontuario-arrow" style="transition:transform .2s;font-size:12px;color:#64748b;transform:rotate(90deg);display:inline-block;">▶</span>
                </div>
            </div>
            <div id="prontuario-body" class="card-body" style="padding: 24px; display: block; border-top:1px solid rgba(255,255,255,0.04);">
                <?php if (empty($vehicleHistory)): ?>
                    <div style="text-align:center;padding:40px;color:#64748b;">
                        <div style="font-size:40px;margin-bottom:12px;">📭</div>
                        <p style="font-size:14px;margin:0;">Nenhuma Ordem de Serviço encontrada para este veículo.</p>
                    </div>
                <?php else: ?>
                    <div class="medical-timeline" style="position:relative;padding-left:32px;margin:10px 0;">
                        <div style="position:absolute;left:11px;top:8px;bottom:8px;width:2px;background:rgba(255,255,255,0.06);"></div>
                        
                        <?php foreach ($vehicleHistory as $vh):
                            $vServices = $vehicleServices[$vh['cod_ven']] ?? [];
                            $vItems = $vehicleItems[$vh['cod_ven']] ?? [];
                            $isActive = intval($vh['cod_ven']) === intval($codVen);
                        ?>
                        <div class="timeline-item" style="position:relative;margin-bottom:32px;">
                            <div style="position:absolute;left:-26px;top:6px;width:12px;height:12px;border-radius:50%;background:<?= $isActive ? '#3b82f6' : 'rgba(255,255,255,0.15)' ?>;border:3px solid #0f172a;box-shadow: 0 0 0 4px <?= $isActive ? 'rgba(59,130,246,0.12)' : 'transparent' ?>;"></div>
                            
                            <div style="background:<?= $isActive ? 'rgba(59,130,246,0.03)' : 'rgba(255,255,255,0.01)' ?>;border:1px solid <?= $isActive ? 'rgba(59,130,246,0.2)' : 'rgba(255,255,255,0.05)' ?>;border-radius:14px;padding:20px;">
                                
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:8px;">
                                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                        <span style="font-size:15px;font-weight:800;color:<?= $isActive ? '#60a5fa' : '#e2e8f0' ?>;">OS #<?= htmlspecialchars($vh['cod_ven']) ?></span>
                                        <?php if ($isActive): ?>
                                            <span style="background:rgba(59,130,246,0.15);color:#60a5fa;font-size:10px;font-weight:700;padding:2px 8px;border-radius:10px;text-transform:uppercase;letter-spacing:.3px;">OS Atual</span>
                                        <?php endif; ?>
                                        <span style="font-size:12px;color:#94a3b8;font-weight:500;"><?= date('d/m/Y', strtotime($vh['data_ven'])) ?></span>
                                        <span style="font-size:12px;color:#64748b;font-weight:500;">· <?= $vh['km'] !== null ? number_format($vh['km'], 0, ',', '.') . ' KM' : 'KM não informado' ?></span>
                                    </div>
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        <span style="font-weight:800;color:#f8fafc;font-size:14px;">R$ <?= number_format($vh['total_geral'] ?: 0, 2, ',', '.') ?></span>
                                        <a href="/?page=os&id=<?= $vh['cod_ven'] ?>" style="color:#60a5fa;text-decoration:none;font-size:12px;font-weight:700;display:inline-flex;align-items:center;gap:4px;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">Ver OS ↗</a>
                                    </div>
                                </div>
                                
                                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;margin-bottom:16px;border-bottom:1px solid rgba(255,255,255,0.03);padding-bottom:16px;">
                                    <div>
                                        <div style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">🚨 Queixa Principal / Defeito Relatado</div>
                                        <div style="font-size:13px;color:#cbd5e1;line-height:1.45;"><?= !empty($vh['defeito']) ? nl2br(htmlspecialchars($vh['defeito'])) : '<span style="color:#475569;font-style:italic;">Nenhum defeito registrado</span>' ?></div>
                                    </div>
                                    <div>
                                        <div style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">📋 Diagnóstico Técnico / Observações</div>
                                        <div style="font-size:13px;color:#cbd5e1;line-height:1.45;"><?= !empty($vh['obs']) ? nl2br(htmlspecialchars($vh['obs'])) : '<span style="color:#475569;font-style:italic;">Nenhuma observação técnica registrada</span>' ?></div>
                                    </div>
                                </div>
                                
                                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;">
                                    <div>
                                        <div style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">🛠️ Procedimentos Executados (Serviços)</div>
                                        <?php if (empty($vServices)): ?>
                                            <div style="font-size:12px;color:#475569;font-style:italic;">Nenhum serviço realizado.</div>
                                        <?php else: ?>
                                            <div style="display:flex;flex-direction:column;gap:6px;">
                                                <?php foreach ($vServices as $s): ?>
                                                    <div style="display:flex;justify-content:space-between;font-size:12px;border-bottom:1px dashed rgba(255,255,255,0.02);padding:2px 0;">
                                                        <span style="color:#cbd5e1;"><?= htmlspecialchars($s['descricao']) ?><?= floatval($s['qtd']) > 1 ? ' <span style="color:#64748b;">(x'.floatval($s['qtd']).')</span>' : '' ?></span>
                                                        <span style="font-weight:600;color:#94a3b8;">R$ <?= number_format($s['total'] ?: 0, 2, ',', '.') ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">📦 Materiais Aplicados (Peças)</div>
                                        <?php if (empty($vItems)): ?>
                                            <div style="font-size:12px;color:#475569;font-style:italic;">Nenhuma peça aplicada.</div>
                                        <?php else: ?>
                                            <div style="display:flex;flex-direction:column;gap:6px;">
                                                <?php foreach ($vItems as $i): ?>
                                                    <?php
                                                    $itemTotal = (floatval($i['quant']) * floatval($i['valor'])) - floatval($i['desconto'] ?? 0);
                                                    ?>
                                                    <div style="display:flex;justify-content:space-between;font-size:12px;border-bottom:1px dashed rgba(255,255,255,0.02);padding:2px 0;">
                                                        <span style="color:#cbd5e1;"><?= htmlspecialchars($i['descricao']) ?><?= floatval($i['quant']) > 1 ? ' <span style="color:#64748b;">(x'.floatval($i['quant']).')</span>' : '' ?></span>
                                                        <span style="font-weight:600;color:#94a3b8;">R$ <?= number_format($itemTotal, 2, ',', '.') ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Audit Log History (Histórico de Alterações) -->
        <div class="card" style="margin-top: 24px;">
            <button type="button" onclick="const auditBody = document.getElementById('audit-log-body'); const auditArrow = document.getElementById('audit-log-arrow'); if(auditBody.style.display==='none'){auditBody.style.display='block';auditArrow.style.transform='rotate(90deg)';}else{auditBody.style.display='none';auditArrow.style.transform='rotate(0deg)';}" style="width:100%;background:none;border:none;display:flex;justify-content:space-between;align-items:center;padding:18px 24px;cursor:pointer;color:#f8fafc;outline:none;">
                <div style="font-weight:700;font-size:14px;display:flex;align-items:center;gap:10px;">
                    <span>🕒</span> Histórico de Auditoria desta OS
                </div>
                <span id="audit-log-arrow" style="transition:transform .2s;font-size:12px;color:#64748b;">▶</span>
            </button>
            <div id="audit-log-body" style="display:none;padding:0 24px 24px 24px;border-top:1px solid rgba(255,255,255,0.04);">
                <div style="padding-top:16px;">
                    <?php if (empty($historico)): ?>
                        <p style="color:#64748b;font-size:13px;margin:0;">Nenhum log de alteração registrado para esta OS.</p>
                    <?php else: ?>
                        <table class="os-table" style="width:100%;border-collapse:collapse;font-size:13px;">
                            <thead>
                                <tr style="border-bottom:2px solid rgba(255,255,255,.08);color:#94a3b8;font-weight:700;text-align:left;">
                                    <th style="padding:10px;">Data</th>
                                    <th style="padding:10px;">Usuário</th>
                                    <th style="padding:10px;">Ação</th>
                                    <th style="padding:10px;">Detalhes</th>
                                    <th style="padding:10px;text-align:right;">Rollback</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($historico as $h): ?>
                                <tr style="border-bottom:1px solid rgba(255,255,255,0.04);">
                                    <td style="padding:10px;white-space:nowrap;"><?= date('d/m/Y H:i', strtotime($h['created_at'])) ?></td>
                                    <td style="padding:10px;"><?= htmlspecialchars($h['usuario']) ?></td>
                                    <td style="padding:10px;">
                                        <?php 
                                            $badgeBg = "rgba(59,130,246,0.15)";
                                            $badgeColor = "#60a5fa";
                                            if ($h['acao'] === 'WhatsApp Enviado') {
                                                $badgeBg = "rgba(16,185,129,0.2)";
                                                $badgeColor = "#10b981";
                                            }
                                        ?>
                                        <span class="status-badge" style="background:<?= $badgeBg ?>;color:<?= $badgeColor ?>;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:700;"><?= htmlspecialchars($h['acao']) ?></span>
                                    </td>
                                    <td style="padding:10px;color:#cbd5e1;"><?= htmlspecialchars($h['detalhes']) ?></td>
                                    <td style="padding:10px;text-align:right;">
                                        <?php if ($h['estado_anterior']): ?>
                                        <button type="button" class="btn btn-sm btn-outline" onclick="rollbackOs(<?= $h['id'] ?>)" style="padding:4px 8px;font-size:11px;background:none;border:1px solid rgba(255,255,255,.1);border-radius:6px;color:#94a3b8;cursor:pointer;font-weight:600;transition:all .2s;" onmouseover="this.style.background='rgba(255,255,255,.05)'" onmouseout="this.style.background='none'">↩️ Reverter</button>
                                        <?php else: ?>
                                        <span style="color:#64748b;font-size:11px;">Indisponível</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- History / Rollback Section placeholder -->
    <!-- Inspeção Visual placeholder -->
    <!-- Client Interaction / Messages placeholder -->
    <script>
        const codVen = <?= intval($codVen) ?>;

        // ── Save OS ──
        const frmSaveOs = document.getElementById('formOsSave');
        if (frmSaveOs) {
            frmSaveOs.addEventListener('submit', async function(e) {
                e.preventDefault();
                const btn = document.getElementById('btnSaveOs');
                const msg = document.getElementById('saveMsg');
                btn.disabled = true; btn.textContent = 'Salvando...';
                const fd = new FormData(this);
                try {
                    const r = await fetch('/api/os/save', {method:'POST', body: fd});
                    const j = await r.json();
                    if (j.success) {
                        msg.textContent = '✅ Salvo com sucesso!';
                        msg.style.color = '#34d399';
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        msg.textContent = '❌ Erro: ' + (j.error || 'desconhecido');
                        msg.style.color = '#f87171';
                    }
                } catch(err) {
                    msg.textContent = '❌ Erro de rede';
                    msg.style.color = '#f87171';
                }
                btn.disabled = false; btn.textContent = '💾 Salvar Alterações';
                setTimeout(() => msg.textContent = '', 3000);
            });
        }

        // Clear message notifications for a specific OS on frontend
        window.clearMsgNotifsForOs = function(osId) {
            if (typeof dismissNotif === 'function') {
                document.querySelectorAll('.notif-item').forEach(el => {
                    if (el.getAttribute('data-os-id') === String(osId)) {
                        const id = el.getAttribute('data-id');
                        if (id) {
                            dismissNotif(null, id);
                        }
                    }
                });
            }
        };

        // --- Tab Switcher for OS Detail Page ---
        window.switchOsTab = function(tabId, btn) {
            document.querySelectorAll('.os-tab-content').forEach(el => el.style.display = 'none');
            document.getElementById('tab-' + tabId).style.display = 'block';
            
            document.querySelectorAll('.os-tab-btn').forEach(b => {
                b.style.background = 'transparent';
                b.style.color = '#94a3b8';
            });
            btn.style.background = '#3b82f6';
            btn.style.color = '#fff';

            if (tabId === 'chat' && typeof codVen !== 'undefined') {
                window.clearMsgNotifsForOs(codVen);
            }
        };

        // Auto select tab on page load if tab parameter is present in URL
        window.addEventListener('DOMContentLoaded', () => {
            const urlParams = new URLSearchParams(window.location.search);
            const tabParam = urlParams.get('tab');
            if (tabParam) {
                const tabBtn = Array.from(document.querySelectorAll('.os-tab-btn')).find(btn => {
                    return btn.getAttribute('onclick')?.includes("'" + tabParam + "'");
                });
                if (tabBtn) {
                    window.switchOsTab(tabParam, tabBtn);
                }
            }
        });

        // --- Upload de Foto por Categoria (Entrada / Saida) ---
        let currentFotoType = 'entrada';

        window.switchFotoType = function(type) {
            currentFotoType = type;
            const btnEntrada = document.getElementById('btnTabEntrada');
            const btnSaida = document.getElementById('btnTabSaida');
            const gridEntrada = document.getElementById('fotoGridEntrada');
            const gridSaida = document.getElementById('fotoGridSaida');
            if (!btnEntrada || !btnSaida || !gridEntrada || !gridSaida) {
                return;
            }
            if (type === 'entrada') {
                btnEntrada.style.background = '#3b82f6'; btnEntrada.style.color = '#fff';
                btnSaida.style.background = 'transparent'; btnSaida.style.color = '#94a3b8';
                gridEntrada.style.display = 'grid';
                gridSaida.style.display = 'none';
            } else {
                btnSaida.style.background = '#10b981'; btnSaida.style.color = '#fff';
                btnEntrada.style.background = 'transparent'; btnEntrada.style.color = '#94a3b8';
                gridEntrada.style.display = 'none';
                gridSaida.style.display = 'grid';
            }
        };

        // Attach event listeners to tabs
        document.getElementById('btnTabEntrada')?.addEventListener('click', function() {
            window.switchFotoType('entrada');
        });
        document.getElementById('btnTabSaida')?.addEventListener('click', function() {
            window.switchFotoType('saida');
        });

        const input = document.getElementById('fotoInput');
        const grid  = document.getElementById('fotoGrid');
        const uMsg  = document.getElementById('uploadMsg');
        const allFotos = <?= json_encode(array_map(function($f) use ($tenant, $os) {
            $isSaida = (isset($f['tipo']) && $f['tipo'] === 'saida') || (stripos($f['filename'], 'saida_') === 0);
            return ['id'=>$f['id'], 'filename'=>$f['filename'], 'tipo'=>$isSaida ? 'saida' : 'entrada', 'url'=>'/uploads/'.$tenant['id'].'/'.intval($os['cod_ven']).'/'.$f['filename']];
        }, $fotos)) ?>;

        window.openCatUpload = function(catKey, forceType) {
            const type = forceType || currentFotoType;
            currentFotoType = type;
            document.getElementById('fotoCatKey').value = catKey;
            const catLabels = {frontal:'Frontal',traseira:'Traseira',lateral_dir:'Lateral Direita',lateral_esq:'Lateral Esquerda',motor:'Motor',porta_malas:'Porta-Malas',teto:'Teto',interior:'Interior'};
            const catFotos = allFotos.filter(f => f.filename.toLowerCase().includes(catKey) && f.tipo === type);

            if (catFotos.length > 0) {
                const modal = document.getElementById('fotoModal');
                const typeLabel = type === 'saida' ? 'Saida' : 'Entrada';
                document.getElementById('fotoModalTitle').textContent = 'Fotos (' + typeLabel + ' - ' + (catLabels[catKey]||catKey) + ')';
                grid.innerHTML = '';
                catFotos.forEach(f => {
                    const div = document.createElement('div');
                    div.className = 'foto-thumb';
                    div.dataset.id = f.id;
                    div.innerHTML = '<img src="' + f.url + '" alt="foto"><button class="foto-del" onclick="deleteFoto(' + f.id + ', this.closest(\'.foto-thumb\'))">x</button>';
                    grid.appendChild(div);
                });
                modal.style.display = 'block';
                document.body.style.overflow = 'hidden';
            } else {
                input.click();
            }
        };

        window.closeFotoModal = function() {
            document.getElementById('fotoModal').style.display = 'none';
            document.body.style.overflow = '';
        };

        input.addEventListener('change', () => uploadFiles(input.files));

        async function uploadFiles(files) {
            const catKey = document.getElementById('fotoCatKey').value || 'geral';
            for (const file of files) {
                const fd = new FormData();
                fd.append('cod_ven', codVen);
                fd.append('tipo', currentFotoType);
                fd.append('cat_key', catKey);
                fd.append('foto', file);
                uMsg.textContent = 'Enviando ' + file.name + '...';
                try {
                    const r = await fetch('/api/os/foto', {method:'POST', body: fd});
                    const j = await r.json();
                    if (j.success) {
                        allFotos.push({id: j.id, filename: j.filename || file.name, tipo: currentFotoType, url: j.url});
                        uMsg.textContent = '[OK] ' + file.name + ' enviado!';
                        setTimeout(() => window.location.reload(), 600);
                    } else { uMsg.textContent = '[Erro] ' + (j.error || 'Erro'); }
                } catch(err) { uMsg.textContent = '[Erro] Erro de rede'; }
                setTimeout(() => uMsg.textContent = '', 3000);
            }
        }

        // Chat
        window.sendChatMsg = async function() {
            const inp = document.getElementById('chatInput');
            const msg = inp.value.trim();
            if (!msg) return;
            inp.disabled = true;
            const fd = new FormData();
            fd.append('cod_ven', codVen);
            fd.append('message', msg);
            fd.append('sender_type', 'oficina');
            try {
                const r = await fetch('/api/os/message', {method:'POST', body: fd});
                const j = await r.json();
                if (j.success) {
                    const container = document.getElementById('chatMessages');
                    const emptyMsg = container.querySelector('[style*="text-align:center"]');
                    if (emptyMsg) emptyMsg.remove();
                    const div = document.createElement('div');
                    div.style.cssText = 'display:flex;flex-direction:column;align-items:flex-end;max-width:75%;align-self:flex-end;';
                    div.innerHTML = '<div style="background:rgba(59,130,246,0.15);border:1px solid rgba(59,130,246,0.2);border-radius:12px;padding:10px 14px;"><div style="font-size:13px;color:var(--text);line-height:1.5;">' + msg.replace(/\n/g,'<br>') + '</div></div><div style="font-size:10px;color:var(--text-muted);margin-top:4px;padding:0 4px;">Oficina · agora</div>';
                    container.appendChild(div);
                    container.scrollTop = container.scrollHeight;
                    inp.value = '';
                }
            } catch(e) {}
            inp.disabled = false;
            inp.focus();
        };

        window.calculateNextContactDate = function(days) {
            if (!days) return;
            const dateInput = document.querySelector('#formProxContato [name="data_agenda"]');
            const timeInput = document.querySelector('#formProxContato [name="hora_inicio"]');
            if (!dateInput) return;
            
            const targetDate = new Date();
            targetDate.setDate(targetDate.getDate() + parseInt(days));
            
            const yyyy = targetDate.getFullYear();
            const mm = String(targetDate.getMonth() + 1).padStart(2, '0');
            const dd = String(targetDate.getDate()).padStart(2, '0');
            
            dateInput.value = `${yyyy}-${mm}-${dd}`;
            
            if (timeInput && !timeInput.value) {
                timeInput.value = '09:00';
            }
        };

        // Schedule next contact
        document.getElementById('formProxContato')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            const msg = document.getElementById('proxContatoMsg');
            const fd = new FormData(this);
            fd.append('cliente_nome', '<?= addslashes($os['cliente_nome'] ?? '') ?>');
            fd.append('placa', '<?= addslashes($os['placa'] ?? '') ?>');
            try {
                const r = await fetch('/api/agendamento/create', {method:'POST', body: fd});
                const j = await r.json();
                if (j.success) {
                    msg.textContent = '[OK] Agendamento criado!';
                    msg.style.color = '#34d399';
                    this.reset();
                } else {
                    msg.textContent = '[Erro] ' + (j.error||'Erro');
                    msg.style.color = '#f87171';
                }
            } catch(e) { msg.textContent = '[Erro] Erro de rede'; msg.style.color = '#f87171'; }
            setTimeout(() => msg.textContent = '', 4000);
        });

        async function deleteFoto(id, el) {
            if (!confirm('Remover esta foto?')) return;
            const fd = new FormData(); fd.append('foto_id', id);
            const r = await fetch('/api/os/foto/delete', {method:'POST', body: fd});
            const j = await r.json();
            if (j.success && el) el.remove();
        }

        async function rollbackOs(histId) {
            if (!confirm('Tem certeza que deseja reverter para o estado anterior?')) return;
            const fd = new FormData();
            fd.append('historico_id', histId);
            const r = await fetch('/api/os/rollback', {method: 'POST', body: fd});
            const j = await r.json();
            if (j.success) {
                alert('Reversao concluida.');
                location.reload();
            } else {
                alert('Erro: ' + (j.error || 'Desconhecido'));
            }
        }

        window.saveVisualWidget = async function(cat, itemName, status, obs = '') {
            const fd = new FormData();
            fd.append('cod_ven', codVen);
            fd.append('categoria', cat);
            fd.append('item', itemName);
            fd.append('status', status);
            fd.append('obs', obs);
            try { await fetch('/api/inspecao/save', {method:'POST', body: fd}); } catch(e) {}
        };

        window.toggleDashLight = async function(el, itemName) {
            const isActive = el.classList.contains('active');
            const newStatus = isActive ? 'ok' : 'reprovado';
            if (isActive) {
                el.classList.remove('active');
            } else {
                el.classList.add('active');
            }
            await saveVisualWidget('Painel', itemName, newStatus);
        };

        window.selectFuelLevel = async function(el, value) {
            const parent = el.closest('.fuel-selector');
            parent.querySelectorAll('.fuel-option').forEach(opt => opt.classList.remove('active'));
            el.classList.add('active');
            await saveVisualWidget('Combustível', 'Nível', value);
        };

        window.setTireStatus = async function(btn, itemName, status) {
            const parent = btn.closest('.tire-status-btns');
            parent.querySelectorAll('.tire-status-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            await saveVisualWidget('Pneus', itemName, status);
        };

        window.setGlassStatus = async function(btn, itemName, status) {
            const parent = btn.closest('.tire-status-btns');
            parent.querySelectorAll('.tire-status-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            await saveVisualWidget('Vidros', itemName, status);
        };

        window.setInspecao = async function(btn, status) {
            const item = btn.closest('.insp-item');
            const cat = item.dataset.cat;
            const itemName = item.dataset.item;
            const obsInput = item.querySelector('.insp-obs-input');
            const btns = item.querySelectorAll('.insp-btn:not(.obs-btn)');
            btns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const fd = new FormData();
            fd.append('cod_ven', codVen);
            fd.append('categoria', cat);
            fd.append('item', itemName);
            fd.append('status', status);
            fd.append('obs', obsInput ? obsInput.value : '');
            try { await fetch('/api/inspecao/save', {method:'POST', body: fd}); } catch(e) {}
            updateAccordionCounts();
        };

        window.toggleInspObs = function(btn) {
            const item = btn.closest('.insp-item');
            const area = item.querySelector('.insp-obs-area');
            if (area.style.display === 'none') {
                area.style.display = 'block';
                area.querySelector('input').focus();
            } else {
                area.style.display = 'none';
            }
        };

        window.saveInspecaoObs = async function(input) {
            const item = input.closest('.insp-item');
            const cat = item.dataset.cat;
            const itemName = item.dataset.item;
            const activeBtn = item.querySelector('.insp-btn.active:not(.obs-btn)');
            const status = activeBtn ? (activeBtn.classList.contains('ok') ? 'ok' : activeBtn.classList.contains('atencao') ? 'atencao' : 'reprovado') : 'ok';
            const fd = new FormData();
            fd.append('cod_ven', codVen);
            fd.append('categoria', cat);
            fd.append('item', itemName);
            fd.append('status', status);
            fd.append('obs', input.value);
            try { await fetch('/api/inspecao/save', {method:'POST', body: fd}); } catch(e) {}
            const obsBtn = item.querySelector('.obs-btn');
            if (input.value.trim()) obsBtn.classList.add('has-obs');
            else obsBtn.classList.remove('has-obs');
        };

        function updateAccordionCounts() {
            document.querySelectorAll('.insp-accordion').forEach(acc => {
                let adjusted = 0;
                acc.querySelectorAll('.insp-item').forEach(item => {
                    const active = item.querySelector('.insp-btn.active:not(.obs-btn)');
                    if (active && !active.classList.contains('ok')) adjusted++;
                });
                let alertBadge = acc.querySelector('.insp-acc-alert');
                if (adjusted > 0) {
                    if (!alertBadge) {
                        alertBadge = document.createElement('span');
                        alertBadge.className = 'insp-acc-alert';
                        acc.querySelector('.insp-acc-header').appendChild(alertBadge);
                    }
                    alertBadge.textContent = adjusted + ' ajuste' + (adjusted > 1 ? 's' : '');
                } else if (alertBadge) {
                    alertBadge.remove();
                }
            });
        }
    </script>
    <?php
}

// ============================================================
// 13. RENDER: Settings Page
// ============================================================
function renderSettingsPage($tenant) {
    ensureWppAutomationsTable();
    $db = getDB();
    $tenantId = $tenant['id'];

    // Motivos Contato
    $settingsMotivos = [];
    try {
        ensureMotivosTable();
        seedDefaultMotivos($tenantId);
        $stMot = $db->prepare("SELECT * FROM motivos_contato WHERE tenant_id=? AND ativo=true ORDER BY motivo");
        $stMot->execute([$tenantId]);
        $settingsMotivos = $stMot->fetchAll();
    } catch(Exception $e) {}

    // Vendedores ativos para vinculacao
    $vendedoresForUser = [];
    try {
        $stV = $db->prepare("SELECT cod_vend, name FROM vendedores WHERE tenant_id=? AND status='S' ORDER BY name ASC");
        $stV->execute([$tenantId]);
        $vendedoresForUser = $stV->fetchAll();
    } catch(Exception $e) {}

    // Load existing settings
    $settings = [];
    try {
        $st = $db->prepare("SELECT * FROM tenant_settings WHERE tenant_id=?");
        $st->execute([$tenantId]);
        $settings = $st->fetch() ?: [];
    } catch (Exception $e) { /* tabela pode não existir */ }

    $numBoxes   = $settings['num_boxes']    ?? 10;
    $nomeOficina = $settings['nome_oficina'] ?? htmlspecialchars($tenant['name'] ?? '');
    $telefone   = $settings['telefone']     ?? '';
    $endereco   = $settings['endereco']     ?? '';
    $logoPathSt = $settings['logo_path']    ?? '';
    $dashRefreshInterval = $settings['dash_refresh_interval'] ?? 30;
    $apibrasilToken = $settings['apibrasil_token'] ?? '';
    $apibrasilEnabled = isset($settings['apibrasil_enabled']) ? (bool)$settings['apibrasil_enabled'] : true;

    // Load Wpp Automations
    $automations = [];
    $defaultAutomations = [
        'agendamento_confirmado' => [
            'icon' => '📅',
            'label' => 'Confirmação de Agendamento',
            'desc' => 'Enviado ao cliente quando ele agenda online',
            'vars' => '{cliente}, {data_agenda}, {hora}, {veiculo}, {placa}, {servico}, {oficina}, {link}',
            'msg' => "📅 *Agendamento Confirmado!*\n\nOlá, {cliente}!\n\nSeu agendamento foi realizado com sucesso em nosso portal online! 🚗\n\n📆 Data: *{data_agenda}*\n🕐 Horário: *{hora}*\n🚗 Veículo: {veiculo} ({placa})\n🔧 Serviço: {servico}\n\n📲 Confirme ou altere seu horário:\n{link}\n\n_Aguardamos você!_\n_Equipe {oficina}_ 🔧"
        ],
        'os_aberta' => [
            'icon' => '📋',
            'label' => 'OS Aberta',
            'desc' => 'Quando uma nova OS é criada',
            'vars' => '{os_id}, {link}, {cliente}, {placa}, {veiculo}',
            'msg' => "📋 *Olá, {cliente}!*\n\nSua Ordem de Serviço *#{os_id}* foi aberta com sucesso! 🚗\n\n🔧 Veículo: {veiculo}\n🔢 Placa: {placa}\n\n📲 Acompanhe em tempo real:\n{link}\n\n_Equipe {oficina}_ 💙"
        ],
        'os_diagnostico' => [
            'icon' => '🔍',
            'label' => 'Diagnóstico Concluído',
            'desc' => 'Após avaliação técnica do veículo',
            'vars' => '{os_id}, {link}, {cliente}, {placa}, {total}',
            'msg' => "🔍 *Diagnóstico Concluído!*\n\nOlá, {cliente}! Finalizamos a avaliação do seu veículo.\n\n📋 OS: *#{os_id}*\n🔢 Placa: {placa}\n💰 Valor estimado: *R\$ {total}*\n\n📲 Veja os detalhes e aprove:\n{link}\n\n⏳ Aguardamos sua aprovação para iniciar!"
        ],
        'orcamento_aprovacao' => [
            'icon' => '💰',
            'label' => 'Orçamento p/ Aprovação',
            'desc' => 'Quando orçamento precisa de aprovação',
            'vars' => '{os_id}, {link}, {cliente}, {total}, {placa}',
            'msg' => "💰 *Orçamento Pronto!*\n\nOlá, {cliente}!\n\n📋 OS: *#{os_id}*\n🔢 Placa: {placa}\n💵 Total: *R\$ {total}*\n\n✅ Acesse para aprovar:\n{link}\n\n📞 Dúvidas? Estamos à disposição!\n_Equipe {oficina}_ 🔧"
        ],
        'aguardando_peca' => [
            'icon' => '📦',
            'label' => 'Aguardando Peça',
            'desc' => 'Quando peça está em pedido/espera',
            'vars' => '{os_id}, {link}, {cliente}, {placa}',
            'msg' => "📦 *Atualização da sua OS!*\n\nOlá, {cliente}!\n\nSua OS *#{os_id}* está aguardando a chegada de peças.\n\n🔢 Placa: {placa}\n⏳ Previsão: em breve!\n\n📲 Acompanhe:\n{link}\n\nAvisaremos assim que chegar! 🛠️"
        ],
        'servico_iniciado' => [
            'icon' => '🛠️',
            'label' => 'Serviço Iniciado',
            'desc' => 'Quando veículo entra no box',
            'vars' => '{os_id}, {link}, {cliente}, {placa}, {box}',
            'msg' => "🛠️ *Serviço Iniciado!*\n\nOlá, {cliente}!\n\nSeu veículo entrou no *{box}* e o serviço já começou! 🚗💨\n\n📋 OS: *#{os_id}*\n🔢 Placa: {placa}\n\n📲 Acompanhe:\n{link}\n\n_Equipe {oficina}_ ⚡"
        ],
        'os_pronta' => [
            'icon' => '✅',
            'label' => 'OS Pronta / Retirada',
            'desc' => 'Quando serviço é concluído',
            'vars' => '{os_id}, {link}, {cliente}, {placa}, {total}',
            'msg' => "✅ *Seu veículo está pronto!* 🎉\n\nOlá, {cliente}!\n\n📋 OS: *#{os_id}*\n🔢 Placa: {placa}\n💰 Total: *R\$ {total}*\n\n🚗 Já pode ser retirado!\n📍 Nosso horário: Seg-Sex 8h às 18h\n\n📲 Detalhes:\n{link}\n\n_Obrigado pela confiança!_ 💙"
        ],
        'os_faturada' => [
            'icon' => '🧾',
            'label' => 'OS Faturada',
            'desc' => 'Quando OS é finalizada e faturada',
            'vars' => '{os_id}, {link}, {cliente}, {total}',
            'msg' => "🧾 *OS Faturada com Sucesso!*\n\nOlá, {cliente}!\n\n📋 OS: *#{os_id}*\n💳 Valor: *R\$ {total}*\n\n📄 Detalhes:\n{link}\n\n⭐ Avalie nosso atendimento!\nSua opinião é muito importante.\n\n_Obrigado pela preferência!_\n_Equipe {oficina}_ 🙏"
        ],
        'lembrete_pagamento' => [
            'icon' => '💳',
            'label' => 'Lembrete de Pagamento',
            'desc' => 'Lembrete gentil de pagamento pendente',
            'vars' => '{os_id}, {link}, {cliente}, {total}',
            'msg' => "💳 *Lembrete Gentil*\n\nOlá, {cliente}!\n\nIdentificamos um pagamento pendente:\n\n📋 OS: *#{os_id}*\n💰 Valor: *R\$ {total}*\n\n📲 Detalhes:\n{link}\n\n📞 Dúvidas? Entre em contato!\n_Equipe {oficina}_ 🤝"
        ],
        'avaliacao' => [
            'icon' => '⭐',
            'label' => 'Pesquisa de Satisfação',
            'desc' => 'Após conclusão, pedir avaliação',
            'vars' => '{os_id}, {link}, {cliente}, {link_avaliacao}',
            'msg' => "⭐ *Como foi seu atendimento?*\n\nOlá, {cliente}!\n\nEsperamos que seu veículo esteja rodando perfeitamente! 🚗✨\n\nNos ajude a melhorar:\n🔗 {link_avaliacao}\n\nSua opinião vale muito pra gente! 💙\n\n_Equipe {oficina}_ 🙏"
        ],
        'retorno_agendado' => [
            'icon' => '📅',
            'label' => 'Lembrete de Retorno',
            'desc' => 'Lembrar cliente sobre agendamento',
            'vars' => '{os_id}, {cliente}, {data_agenda}, {hora}, {servico}',
            'msg' => "📅 *Lembrete de Agendamento*\n\nOlá, {cliente}!\n\nVocê tem um agendamento marcado:\n\n📆 Data: *{data_agenda}*\n🕐 Horário: *{hora}*\n🔧 Serviço: {servico}\n\n✅ Confirme respondendo esta mensagem.\n❌ Precisa remarcar? Avise-nos!\n\n_Equipe {oficina}_ 📱"
        ],
        'aniversario_cliente' => [
            'icon' => '🎂',
            'label' => 'Aniversário do Cliente',
            'desc' => 'Mensagem automática de aniversário',
            'vars' => '{cliente}',
            'msg' => "🎂🎉 *Feliz Aniversário, {cliente}!*\n\nDesejamos um dia incrível cheio de alegrias! 🥳\n\n🎁 Presentinho especial:\n*10% de desconto* no próximo serviço!\nVálido por 30 dias.\n\n_Sua oficina de confiança!_\n_Equipe {oficina}_ 💙🔧"
        ],
        'revisao_preventiva' => [
            'icon' => '🔔',
            'label' => 'Revisão Preventiva',
            'desc' => 'Lembrete periódico de manutenção',
            'vars' => '{cliente}, {placa}, {veiculo}, {km_ultima}',
            'msg' => "🔔 *Hora da Revisão!*\n\nOlá, {cliente}!\n\nSeu *{veiculo}* ({placa}) pode estar precisando de uma revisão preventiva. 🚗\n\n🛡️ Prevenir é mais barato que remediar!\n\n📞 Agende agora mesmo:\n📱 Responda esta mensagem!\n\n_Cuide do seu veículo com quem entende!_\n_Equipe {oficina}_ 🔧"
        ],
    ];
    try {
        $stAut = $db->prepare("SELECT trigger_event, is_active, message_template, trigger_days FROM wpp_automations WHERE tenant_id=?");
        $stAut->execute([$tenantId]);
        foreach ($stAut->fetchAll() as $row) {
            $automations[$row['trigger_event']] = $row;
        }
    } catch (Exception $e) {}
    
    foreach ($defaultAutomations as $key => $def) {
        if (!isset($automations[$key])) {
            $automations[$key] = ['trigger_event' => $key, 'is_active' => false, 'message_template' => $def['msg'], 'trigger_days' => 1];
        }
    }
    ?>
    <style>
    .settings-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:20px;}
    .set-card{background:var(--bg-card);border:1px solid var(--border);border-radius:16px;padding:28px;}
    .set-card h3{font-size:15px;font-weight:700;color:#f8fafc;margin-bottom:20px;display:flex;align-items:center;gap:10px;}
    .set-field{margin-bottom:16px;}
    .set-field label{display:block;font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;}
    .set-field input,.set-field select{width:100%;padding:11px 14px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:10px;color:#e2e8f0;font-family:inherit;font-size:13px;outline:none;transition:all .2s;}
    .set-field input:focus,.set-field select:focus{border-color:#3b82f6;background:rgba(59,130,246,.07);}
    .set-field select option{background:#1e293b;color:#fff;}
    .btn-set-save{width:100%;padding:12px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:none;border-radius:10px;color:#fff;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;transition:all .2s;margin-top:4px;}
    .btn-set-save:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(59,130,246,.35);}
    .set-msg{font-size:12px;text-align:center;margin-top:8px;min-height:18px;}
    .boxes-preview{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px;}
    .box-preview-chip{width:40px;height:40px;background:rgba(59,130,246,.15);border:1px solid rgba(59,130,246,.25);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#60a5fa;}
    .wpp-btn{width:100%;padding:13px;background:linear-gradient(135deg,#25D366,#128C7E);border:none;border-radius:10px;color:#fff;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:10px;}
    .wpp-btn:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(37,211,102,.35);}
    .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);backdrop-filter:blur(6px);z-index:1000;align-items:center;justify-content:center;}
    .modal-overlay.open{display:flex;}
    .modal-box{background:#0f172a;border:1px solid rgba(255,255,255,.12);border-radius:20px;padding:36px;max-width:420px;width:100%;text-align:center;}
    .modal-box h3{color:#f8fafc;font-size:18px;font-weight:700;margin-bottom:8px;}
    .modal-box p{color:#64748b;font-size:13px;margin-bottom:20px;}
    .qr-wrap{background:#fff;border-radius:12px;padding:16px;display:inline-block;margin-bottom:16px;}
    .modal-close{padding:10px 24px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);border-radius:10px;color:#94a3b8;font-family:inherit;font-size:13px;font-weight:600;cursor:pointer;transition:all .15s;}
    .modal-close:hover{background:rgba(255,255,255,.12);}
    .pwd-info{font-size:12px;color:#64748b;margin-top:8px;text-align:center;}
    </style>

    <!-- Settings Tabs -->
    <div class="stabs-nav">
        <button class="stab-btn active" onclick="switchSettingsTab('geral',this)">🏢 Geral</button>
        <button class="stab-btn" onclick="switchSettingsTab('whatsapp',this)">📱 WhatsApp</button>
        <button class="stab-btn" onclick="switchSettingsTab('inspecao',this)">🔍 Inspeção</button>
        <button class="stab-btn" onclick="switchSettingsTab('usuarios',this)">👥 Usuários</button>
        <button class="stab-btn" onclick="switchSettingsTab('motivos',this)">📅 Motivos</button>
        <button class="stab-btn" onclick="switchSettingsTab('seguranca',this)">🔑 Segurança</button>
    </div>

    <!-- TAB: Geral -->
    <div class="stab-content active" id="stab-geral">
        <div class="settings-grid">
            <!-- 🏢 Dados da Oficina -->
            <div class="set-card">
                <h3>🏢 Dados da Oficina</h3>
                <!-- Logo Upload -->
                <div style="display:flex;align-items:center;gap:20px;margin-bottom:24px;padding-bottom:20px;border-bottom:1px solid rgba(255,255,255,.06);">
                    <div id="logoPreviewWrap" style="width:80px;height:80px;min-width:80px;border-radius:16px;background:rgba(255,255,255,.05);border:2px dashed rgba(255,255,255,.12);display:flex;align-items:center;justify-content:center;overflow:hidden;cursor:pointer;transition:all .2s;" onclick="document.getElementById('logoFileInput').click()" onmouseover="this.style.borderColor='#3b82f6'" onmouseout="this.style.borderColor='rgba(255,255,255,.12)'">
                        <?php if ($logoPathSt): ?>
                        <img id="logoPreviewImg" src="<?= htmlspecialchars($logoPathSt) ?>?v=<?= time() ?>" style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>
                        <div id="logoPreviewImg" style="text-align:center;"><span style="font-size:28px;">📷</span><div style="font-size:9px;color:#64748b;margin-top:2px;">Logo</div></div>
                        <?php endif; ?>
                    </div>
                    <div style="flex:1;">
                        <div style="font-size:14px;font-weight:700;color:#f8fafc;margin-bottom:4px;">Logo da Empresa</div>
                        <div style="font-size:12px;color:#64748b;margin-bottom:10px;">JPG, PNG ou SVG • Máx 5MB</div>
                        <label style="display:inline-flex;align-items:center;gap:8px;padding:8px 16px;background:rgba(59,130,246,.1);border:1px solid rgba(59,130,246,.25);border-radius:10px;color:#60a5fa;font-size:12px;font-weight:600;cursor:pointer;transition:all .2s;" onmouseover="this.style.background='rgba(59,130,246,.2)'" onmouseout="this.style.background='rgba(59,130,246,.1)'">
                            📤 Enviar Logo
                            <input type="file" id="logoFileInput" accept="image/*" style="display:none;" onchange="uploadLogo(this)">
                        </label>
                        <span id="logoMsg" style="font-size:11px;margin-left:10px;"></span>
                    </div>
                </div>
                <div style="margin-bottom: 24px; padding-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,.06);">
                    <div style="font-size:12px;font-weight:600;color:#94a3b8;margin-bottom:6px;text-transform:uppercase;letter-spacing:.4px;">🔗 Link de Agendamento Online</div>
                    <div style="display:flex;gap:8px;">
                        <input type="text" readonly id="publicBookingLinkInput" value="<?= getPublicBookingUrl($tenant) ?>" style="flex:1;padding:8px 12px;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.08);border-radius:8px;color:#60a5fa;font-family:monospace;font-size:12px;outline:none;">
                        <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('publicBookingLinkInput').value); alert('Link copiado!');" style="padding:8px 16px;background:rgba(59,130,246,.1);border:1px solid rgba(59,130,246,.25);border-radius:8px;color:#60a5fa;font-size:12px;font-weight:600;cursor:pointer;white-space:nowrap;">📋 Copiar</button>
                    </div>
                    <div style="font-size:11px;color:#64748b;margin-top:6px;">Compartilhe este link com seus clientes para que eles agendam serviços online de forma automatizada.</div>
                </div>
                <form id="formOficina">
                    <div class="set-field">
                        <label>Nome da Oficina</label>
                        <input type="text" name="nome_oficina" placeholder="Ex: Mecânica do João" value="<?= htmlspecialchars($nomeOficina) ?>">
                    </div>
                    <div class="set-field">
                        <label>Telefone / WhatsApp</label>
                        <input type="text" name="telefone" placeholder="(00) 90000-0000" value="<?= htmlspecialchars($telefone) ?>">
                    </div>
                    <div class="set-field">
                        <label>Endereço</label>
                        <input type="text" name="endereco" placeholder="Rua, número, bairro..." value="<?= htmlspecialchars($endereco) ?>">
                    </div>
                    <div class="set-field">
                        <label>Atualização Automática do Painel</label>
                        <select name="dash_refresh_interval">
                            <option value="0" <?= $dashRefreshInterval == 0 ? 'selected' : '' ?>>Desativado</option>
                            <option value="10" <?= $dashRefreshInterval == 10 ? 'selected' : '' ?>>A cada 10 segundos</option>
                            <option value="30" <?= $dashRefreshInterval == 30 ? 'selected' : '' ?>>A cada 30 segundos</option>
                            <option value="60" <?= $dashRefreshInterval == 60 ? 'selected' : '' ?>>A cada 1 minuto</option>
                            <option value="120" <?= $dashRefreshInterval == 120 ? 'selected' : '' ?>>A cada 2 minutos</option>
                            <option value="300" <?= $dashRefreshInterval == 300 ? 'selected' : '' ?>>A cada 5 minutos</option>
                        </select>
                    </div>
                    <div class="set-field">
                        <label>Token da APIBrasil (Consulta de Placas)</label>
                        <input type="text" name="apibrasil_token" placeholder="Bearer Token do app.apibrasil.io" value="<?= htmlspecialchars($apibrasilToken) ?>">
                    </div>

                    <style>
                    .switch-toggle .slider-toggle {
                        background-color: #ef4444; /* Vermelho para desabilitado */
                    }
                    .switch-toggle input:checked + .slider-toggle {
                        background-color: #10b981; /* Verde para habilitado */
                    }
                    .switch-toggle .slider-toggle:before {
                        position: absolute;
                        content: "";
                        height: 18px;
                        width: 18px;
                        left: 3px;
                        bottom: 3px;
                        background-color: white;
                        transition: .3s;
                        border-radius: 50%;
                    }
                    .switch-toggle input:checked + .slider-toggle:before {
                        transform: translateX(22px);
                    }
                    </style>

                    <div class="set-field" style="display:flex; align-items:center; justify-content:space-between; margin-bottom: 20px; background: rgba(255,255,255,0.02); padding: 12px 16px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.05); gap:16px;">
                        <div>
                            <label style="margin-bottom:2px; font-weight:600; color:#fff; display:block;">Consulta Automática de Placas (APIBrasil)</label>
                            <span style="font-size:12px; color:#64748b;">Desative para não gerar cobranças automáticas na APIBrasil</span>
                        </div>
                        <label class="switch-toggle" style="position: relative; display: inline-block; width: 46px; height: 24px; margin-bottom: 0; cursor: pointer; flex-shrink: 0;">
                            <input type="checkbox" name="apibrasil_enabled" value="1" <?= $apibrasilEnabled ? 'checked' : '' ?> style="opacity: 0; width: 0; height: 0;">
                            <span class="slider-toggle" style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; transition: .3s; border-radius: 24px;"></span>
                        </label>
                    </div>

                    <button type="submit" class="btn-set-save">💾 Salvar Dados</button>
                    <div class="set-msg" id="msgOficina"></div>
                </form>
            </div>

            <!-- 🚗 Boxes -->
            <div class="set-card">
                <h3>🚗 Configuração de Boxes</h3>
                <form id="formBoxes">
                    <div class="set-field">
                        <label>Número de Boxes (1–50)</label>
                        <input type="number" name="num_boxes" id="numBoxesInput" min="1" max="50" value="<?= intval($numBoxes) ?>">
                    </div>
                    <div id="boxesPreview" class="boxes-preview"></div>
                    <button type="submit" class="btn-set-save" style="margin-top:16px;">🔧 Aplicar Configuração</button>
                    <div class="set-msg" id="msgBoxes"></div>
                </form>
            </div>

            <!-- 🚩 Prismas -->
            <div class="set-card">
                <h3 style="color:#ef4444;">🚩 Configuração de Prismas</h3>
                <p style="color:#64748b;font-size:12px;margin-bottom:14px;">Prismas são vagas de recepção/triagem. O carro chega e ocupa um prisma antes de ir ao box.</p>
                <form id="formPrismas">
                    <div class="set-field">
                        <label>Número de Prismas (0–50)</label>
                        <input type="number" name="num_prismas" id="numPrismasInput" min="0" max="50" value="<?= intval($settings['num_prismas'] ?? 0) ?>">
                    </div>
                    <div id="prismasPreview" class="boxes-preview"></div>
                    <button type="submit" class="btn-set-save" style="margin-top:16px;background:linear-gradient(135deg,#ef4444,#dc2626);">🚩 Aplicar Prismas</button>
                    <div class="set-msg" id="msgPrismas"></div>
                </form>
            </div>
        </div>
    </div>

    <!-- TAB: WhatsApp -->
    <div class="stab-content" id="stab-whatsapp">
        <div class="settings-grid">
            <!-- 📱 Conexão -->
            <div class="set-card" style="grid-column: 1 / -1;">
                <h3>📱 Conexão WhatsApp</h3>
                <div style="display:flex;gap:20px;align-items:center;flex-wrap:wrap;">
                    <div style="flex:1;min-width:250px;">
                        <p style="color:#64748b;font-size:13px;margin-bottom:16px;">Conecte o WhatsApp da oficina para enviar notificações automáticas aos clientes.</p>
                        <button class="wpp-btn" onclick="openWppModal()">
                            <span style="font-size:20px;">📱</span> Conectar WhatsApp
                        </button>
                    </div>
                    <div style="text-align:center;padding:16px;background:rgba(255,255,255,.02);border-radius:12px;border:1px solid rgba(255,255,255,.06);">
                        <div style="font-size:32px;margin-bottom:6px;">📡</div>
                        <div style="font-size:12px;color:#64748b;">Status da conexão</div>
                        <div id="wppStatusText" style="font-size:13px;font-weight:700;color:#f59e0b;margin-top:4px;">Verificando...</div>
                    </div>
                </div>

                <!-- Teste de Envio -->
                <div style="margin-top:20px;padding-top:16px;border-top:1px solid rgba(255,255,255,.06);">
                    <h4 style="font-size:12px;font-weight:700;color:#f8fafc;margin-bottom:8px;text-transform:uppercase;letter-spacing:.3px;">🧪 Teste de Envio de WhatsApp</h4>
                    <form id="formWppTest" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                        <div style="flex:1;max-width:280px;min-width:200px;">
                            <input type="text" id="wppTestPhone" placeholder="DDD + Número (ex: 91999998888)" style="width:100%;padding:9px 12px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:8px;color:#e2e8f0;font-size:13px;outline:none;" required>
                        </div>
                        <button type="submit" style="padding:9px 18px;background:#3b82f6;border:none;border-radius:8px;color:#fff;font-size:13px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px;white-space:nowrap;transition:all .15s;" onmouseover="this.style.background='#2563eb'" onmouseout="this.style.background='#3b82f6'">
                            🚀 Enviar Mensagem de Teste
                        </button>
                    </form>
                    <div id="wppTestMsg" style="font-size:12px;margin-top:6px;min-height:18px;"></div>
                </div>
            </div>

            <!-- 🤖 Automações -->
            <div class="set-card" style="grid-column: 1 / -1;">
                <h3>🤖 Automações de Mensagens</h3>
                <p style="color:#64748b;font-size:13px;margin-bottom:8px;">Configure mensagens automáticas enviadas em eventos do sistema. Personalize com variáveis dinâmicas.</p>
                <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:20px;">
                    <span style="font-size:11px;background:rgba(59,130,246,.1);color:#60a5fa;padding:3px 10px;border-radius:6px;border:1px solid rgba(59,130,246,.2);">{os_id}</span>
                    <span style="font-size:11px;background:rgba(16,185,129,.1);color:#34d399;padding:3px 10px;border-radius:6px;border:1px solid rgba(16,185,129,.2);">{cliente}</span>
                    <span style="font-size:11px;background:rgba(245,158,11,.1);color:#fbbf24;padding:3px 10px;border-radius:6px;border:1px solid rgba(245,158,11,.2);">{placa}</span>
                    <span style="font-size:11px;background:rgba(139,92,246,.1);color:#a78bfa;padding:3px 10px;border-radius:6px;border:1px solid rgba(139,92,246,.2);">{veiculo}</span>
                    <span style="font-size:11px;background:rgba(236,72,153,.1);color:#f472b6;padding:3px 10px;border-radius:6px;border:1px solid rgba(236,72,153,.2);">{total}</span>
                    <span style="font-size:11px;background:rgba(14,165,233,.1);color:#38bdf8;padding:3px 10px;border-radius:6px;border:1px solid rgba(14,165,233,.2);">{link}</span>
                    <span style="font-size:11px;background:rgba(34,197,94,.1);color:#4ade80;padding:3px 10px;border-radius:6px;border:1px solid rgba(34,197,94,.2);">{oficina}</span>
                </div>
                <form id="formAutomations">
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px;">
                        <?php foreach ($automations as $key => $aut):
                            $def = $defaultAutomations[$key] ?? ['icon'=>'📨','label'=>$key,'desc'=>'','vars'=>''];
                            $isActive = $aut['is_active'] ?? false;
                        ?>
                        <div class="aut-card <?= $isActive ? 'active' : '' ?>">
                            <div class="aut-card-header">
                                <div class="aut-card-icon"><?= $def['icon'] ?></div>
                                <div class="aut-card-info">
                                    <div class="aut-card-label"><?= htmlspecialchars($def['label']) ?></div>
                                    <div class="aut-card-desc"><?= htmlspecialchars($def['desc']) ?></div>
                                </div>
                                <label class="aut-toggle">
                                    <input type="checkbox" name="aut_active[<?= $key ?>]" value="1" <?= $isActive ? 'checked' : '' ?>>
                                    <span class="aut-toggle-slider"></span>
                                </label>
                            </div>
                            <div class="aut-card-vars">
                                Variáveis: <span><?= htmlspecialchars($def['vars']) ?></span>
                            </div>
                            <textarea name="aut_msg[<?= $key ?>]" rows="5" class="aut-textarea" placeholder="Mensagem..."><?= htmlspecialchars($aut['message_template']) ?></textarea>
                            <?php if ($key === 'retorno_agendado' || $key === 'agendamento_confirmado'): ?>
                                <div style="margin-top:10px;margin-bottom:6px;display:flex;align-items:center;gap:8px;">
                                    <span style="font-size:12px;color:#94a3b8;font-weight:600;">Disparar:</span>
                                    <input type="number" name="aut_days[<?= $key ?>]" value="<?= intval($aut['trigger_days'] ?? 1) ?>" min="1" max="30" style="width:55px;padding:6px;background:rgba(0,0,0,0.2);border:1px solid rgba(255,255,255,0.08);border-radius:6px;color:#e2e8f0;font-size:12px;text-align:center;outline:none;">
                                    <span style="font-size:12px;color:#94a3b8;">dias antes da data agendada.</span>
                                </div>
                            <?php endif; ?>
                            <div class="aut-card-preview" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <button type="button" class="aut-preview-btn" onclick="previewMsg(this)">👁️ Pré-visualizar</button>
                                <button type="button" class="aut-test-btn" onclick="testSendMsg('<?= $key ?>', this)" style="background:rgba(59,130,246,.1);color:#60a5fa;border:1px solid rgba(59,130,246,.2);padding:6px 12px;border-radius:8px;font-size:11px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:4px;transition:all .15s;" onmouseover="this.style.background='rgba(59,130,246,.2)'" onmouseout="this.style.background='rgba(59,130,246,.1)'">🚀 Testar Envio</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit" class="btn-set-save" style="margin-top:20px;max-width:240px;">💾 Salvar Todas as Automações</button>
                    <div class="set-msg" id="msgAutomations"></div>
                </form>
            </div>
        </div>

        <style>
        .aut-card{background:rgba(255,255,255,.02);border:1px solid rgba(255,255,255,.06);border-radius:14px;padding:18px;transition:all .2s;}
        .aut-card.active{border-color:rgba(16,185,129,.25);background:rgba(16,185,129,.03);}
        .aut-card-header{display:flex;align-items:center;gap:12px;margin-bottom:12px;}
        .aut-card-icon{width:42px;height:42px;border-radius:12px;background:rgba(255,255,255,.05);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
        .aut-card.active .aut-card-icon{background:rgba(16,185,129,.1);}
        .aut-card-info{flex:1;min-width:0;}
        .aut-card-label{font-size:14px;font-weight:700;color:#f8fafc;}
        .aut-card-desc{font-size:11px;color:#64748b;margin-top:2px;}
        .aut-card-vars{font-size:10px;color:#475569;margin-bottom:8px;}
        .aut-card-vars span{color:#94a3b8;}
        .aut-toggle{position:relative;width:44px;height:24px;flex-shrink:0;}
        .aut-toggle input{opacity:0;width:0;height:0;}
        .aut-toggle-slider{position:absolute;inset:0;background:rgba(255,255,255,.1);border-radius:24px;cursor:pointer;transition:all .3s;}
        .aut-toggle-slider::before{content:'';position:absolute;width:18px;height:18px;border-radius:50%;background:#64748b;top:3px;left:3px;transition:all .3s;}
        .aut-toggle input:checked+.aut-toggle-slider{background:rgba(16,185,129,.3);}
        .aut-toggle input:checked+.aut-toggle-slider::before{transform:translateX(20px);background:#10b981;}
        .aut-textarea{width:100%;padding:10px 12px;background:rgba(0,0,0,.2);border:1px solid rgba(255,255,255,.08);border-radius:10px;color:#cbd5e1;font-size:12px;resize:vertical;font-family:'Inter',monospace;line-height:1.5;outline:none;transition:border-color .2s;}
        .aut-textarea:focus{border-color:rgba(59,130,246,.4);}
        .aut-card-preview{margin-top:8px;text-align:right;}
        .aut-preview-btn{background:none;border:1px solid rgba(255,255,255,.08);border-radius:8px;padding:4px 12px;color:#94a3b8;font-size:11px;cursor:pointer;font-family:inherit;transition:all .2s;}
        .aut-preview-btn:hover{background:rgba(255,255,255,.05);color:#e2e8f0;}
        </style>

        <script>
        function previewMsg(btn) {
            const card = btn.closest('.aut-card');
            const ta = card.querySelector('.aut-textarea');
            let msg = ta.value;
            msg = msg.replace(/\{os_id\}/g, '1234')
                     .replace(/\{cliente\}/g, 'João Silva')
                     .replace(/\{placa\}/g, 'ABC-1D23')
                     .replace(/\{veiculo\}/g, 'Jeep Compass')
                     .replace(/\{total\}/g, '2.500,00')
                     .replace(/\{link\}/g, 'https://oficina.com/portal?os=1234')
                     .replace(/\{link_avaliacao\}/g, 'https://oficina.com/avaliar/abc123')
                     .replace(/\{oficina\}/g, 'ClinJeep')
                     .replace(/\{box\}/g, 'Box 3')
                     .replace(/\{data_agenda\}/g, '25/07/2026')
                     .replace(/\{hora\}/g, '14:00')
                     .replace(/\{servico\}/g, 'Revisão 30.000km')
                     .replace(/\{km_ultima\}/g, '28.500');
            msg = msg.replace(/\*(.*?)\*/g, '𝗕 $1');
            alert('📱 Pré-visualização:\n\n' + msg);
        }
        document.querySelectorAll('.aut-toggle input').forEach(cb => {
            cb.addEventListener('change', () => {
                cb.closest('.aut-card').classList.toggle('active', cb.checked);
            });
        });
        </script>
    </div>

    <!-- TAB: Inspeção -->
    <div class="stab-content" id="stab-inspecao">
        <div class="settings-grid">
            <div class="set-card" style="grid-column: 1 / -1;">
                <h3>🔍 Itens de Inspeção Visual</h3>
                <p style="color:#64748b;font-size:13px;margin-bottom:20px;">Gerencie os itens padrão do checklist de inspeção visual. Esses itens aparecem em todas as OS.</p>
                <?php
                $inspecaoConfig = [];
                try {
                    ensureInspecaoTables();
                    seedDefaultInspecaoItems($tenantId);
                    $stIC = $db->prepare("SELECT * FROM inspecao_itens_padrao WHERE tenant_id=? AND ativo=true ORDER BY categoria, ordem, id");
                    $stIC->execute([$tenantId]);
                    foreach ($stIC->fetchAll() as $r) {
                        $inspecaoConfig[$r['categoria']][] = $r;
                    }
                } catch(Exception $e) {}
                ?>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:14px;">
                <?php foreach ($inspecaoConfig as $catName => $items): ?>
                <div style="background:rgba(255,255,255,.02);border:1px solid rgba(255,255,255,.06);border-radius:12px;overflow:hidden;">
                    <div style="padding:12px 16px;font-weight:700;font-size:13px;color:#f8fafc;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid rgba(255,255,255,.06);">
                        <span><?= htmlspecialchars($catName) ?></span>
                        <span style="font-size:11px;color:#64748b;"><?= count($items) ?> itens</span>
                    </div>
                    <div style="padding:8px 16px;">
                        <?php foreach ($items as $itm): ?>
                        <div style="display:flex;align-items:center;justify-content:space-between;padding:6px 0;border-bottom:1px solid rgba(255,255,255,.03);">
                            <span style="font-size:13px;color:#e2e8f0;"><?= htmlspecialchars($itm['item']) ?></span>
                            <button onclick="removeInspItem(<?= $itm['id'] ?>, this)" style="background:none;border:none;color:#ef4444;cursor:pointer;font-size:14px;padding:4px 8px;opacity:.5;transition:opacity .2s;" onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=.5">✕</button>
                        </div>
                        <?php endforeach; ?>
                        <div style="display:flex;gap:8px;margin-top:8px;padding:4px 0;">
                            <input type="text" class="add-insp-input" placeholder="Novo item..." style="flex:1;padding:8px 12px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:8px;color:#e2e8f0;font-size:12px;font-family:inherit;outline:none;">
                            <button onclick="addInspItem('<?= htmlspecialchars($catName, ENT_QUOTES) ?>', this)" style="padding:8px 14px;background:#3b82f6;border:none;border-radius:8px;color:#fff;font-size:12px;font-weight:600;cursor:pointer;">+ Adicionar</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                </div>
            </div>
        </div>

        <script>
        async function removeInspItem(id, btn) {
            if (!confirm('Remover este item?')) return;
            const fd = new FormData();
            fd.append('id', id);
            const r = await fetch('/api/inspecao/remove-item', {method:'POST', body:fd});
            const j = await r.json();
            if (j.success) btn.closest('div[style]').remove();
        }
        async function addInspItem(cat, btn) {
            const input = btn.previousElementSibling;
            const item = input.value.trim();
            if (!item) return;
            const fd = new FormData();
            fd.append('categoria', cat);
            fd.append('item', item);
            const r = await fetch('/api/inspecao/add-item', {method:'POST', body:fd});
            const j = await r.json();
            if (j.success) { location.reload(); }
        }
        </script>
    </div>

    <!-- TAB: Usuarios -->
    <div class="stab-content" id="stab-usuarios">
        <div class="settings-grid">
            <!-- Users List -->
            <div class="set-card" style="grid-column: 1 / -1;">
                <h3>👥 Gerenciar Usuários</h3>
                <p style="color:#64748b;font-size:13px;margin-bottom:20px;">Adicione e gerencie os usuários do sistema. Funcionários não acessam Analíticos e Configurações.</p>
                
                <!-- Permission Legend -->
                <div style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;">
                    <div style="display:flex;align-items:center;gap:6px;padding:6px 12px;background:rgba(139,92,246,.08);border:1px solid rgba(139,92,246,.2);border-radius:8px;">
                        <span style="font-size:12px;">👑</span>
                        <span style="font-size:11px;color:#a78bfa;font-weight:600;">Gerente</span>
                        <span style="font-size:10px;color:#64748b;">Acesso total</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;padding:6px 12px;background:rgba(59,130,246,.08);border:1px solid rgba(59,130,246,.2);border-radius:8px;">
                        <span style="font-size:12px;">🔧</span>
                        <span style="font-size:11px;color:#60a5fa;font-weight:600;">Admin</span>
                        <span style="font-size:10px;color:#64748b;">Acesso total</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;padding:6px 12px;background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.2);border-radius:8px;">
                        <span style="font-size:12px;">👤</span>
                        <span style="font-size:11px;color:#fbbf24;font-weight:600;">Funcionário</span>
                        <span style="font-size:10px;color:#64748b;">Sem Analíticos / Config</span>
                    </div>
                </div>

                <!-- Existing Users -->
                <?php
                $existingUsers = [];
                try {
                    $uStmt = $db->prepare("
                        SELECT u.id, u.name, u.email, u.role, u.status, u.created_at, u.cod_vend, v.name as vendedor_nome 
                        FROM users u 
                        LEFT JOIN vendedores v ON u.tenant_id = v.tenant_id AND u.cod_vend = v.cod_vend 
                        WHERE u.tenant_id=? AND u.status='active' 
                        ORDER BY u.created_at
                    ");
                    $uStmt->execute([$tenantId]);
                    $existingUsers = $uStmt->fetchAll();
                } catch(Exception $e) {}
                ?>
                <div style="margin-bottom:20px;">
                    <?php foreach ($existingUsers as $eu):
                        $roleIcon = match($eu['role']) { 'manager'=>'👑', 'admin'=>'🔧', default=>'👤' };
                        $roleLabel = match($eu['role']) { 'manager'=>'Gerente', 'admin'=>'Admin', default=>'Funcionário' };
                        $roleColor = match($eu['role']) { 'manager'=>'#a78bfa', 'admin'=>'#60a5fa', default=>'#fbbf24' };
                        $isSelf = intval($eu['id']) === intval($_SESSION['user_id']);
                    ?>
                    <div style="display:flex;align-items:center;gap:14px;padding:14px 16px;background:rgba(255,255,255,.02);border:1px solid rgba(255,255,255,.06);border-radius:12px;margin-bottom:8px;">
                        <div style="width:40px;height:40px;border-radius:12px;background:<?= $roleColor ?>22;border:1px solid <?= $roleColor ?>44;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;"><?= $roleIcon ?></div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:14px;font-weight:700;color:#f8fafc;"><?= htmlspecialchars($eu['name']) ?> <?= $isSelf ? '<span style="font-size:10px;color:#64748b;">(você)</span>' : '' ?></div>
                            <div style="font-size:12px;color:#64748b;">
                                <?= htmlspecialchars($eu['email']) ?>
                                <?php if (!empty($eu['vendedor_nome'])): ?>
                                    · <span style="color:#60a5fa;font-weight:600;">🔗 Vendedor: <?= htmlspecialchars($eu['vendedor_nome']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span style="font-size:11px;font-weight:600;color:<?= $roleColor ?>;background:<?= $roleColor ?>15;padding:4px 10px;border-radius:6px;border:1px solid <?= $roleColor ?>33;"><?= $roleLabel ?></span>
                        <?php if (!$isSelf): ?>
                        <button onclick="deleteUser(<?= $eu['id'] ?>, '<?= htmlspecialchars($eu['name'], ENT_QUOTES) ?>')" style="background:none;border:none;color:#ef4444;cursor:pointer;font-size:16px;padding:4px 8px;opacity:.5;transition:opacity .2s;" onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=.5" title="Desativar usuário">🗑️</button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Add New User Form -->
                <div style="background:rgba(59,130,246,.04);border:1px solid rgba(59,130,246,.12);border-radius:14px;padding:20px;">
                    <div style="font-size:14px;font-weight:700;color:#f8fafc;margin-bottom:16px;">➕ Novo Usuário</div>
                    <form id="formNewUser">
                        <input type="hidden" name="user_id" value="0">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                            <div class="set-field">
                                <label>Nome</label>
                                <input type="text" name="name" placeholder="Nome completo" required>
                            </div>
                            <div class="set-field">
                                <label>E-mail</label>
                                <input type="email" name="email" placeholder="email@exemplo.com" required>
                            </div>
                            <div class="set-field">
                                <label>Senha</label>
                                <input type="password" name="password" placeholder="Mínimo 6 caracteres" required>
                            </div>
                            <div class="set-field">
                                <label>Nível de Acesso</label>
                                <select name="role">
                                    <option value="funcionario">👤 Funcionário (acesso limitado)</option>
                                    <option value="admin">🔧 Admin (acesso total)</option>
                                    <option value="manager">👑 Gerente (acesso total)</option>
                                </select>
                            </div>
                            <div class="set-field">
                                <label>Vendedor Vinculado (Opcional)</label>
                                <select name="cod_vend">
                                    <option value="">— Nenhum —</option>
                                    <?php foreach ($vendedoresForUser as $v): ?>
                                        <option value="<?= $v['cod_vend'] ?>"><?= htmlspecialchars($v['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn-set-save" style="margin-top:12px;max-width:200px;">👥 Criar Usuário</button>
                        <div class="set-msg" id="msgNewUser"></div>
                    </form>
                </div>
            </div>
        </div>

        <script>
        document.getElementById('formNewUser').addEventListener('submit', async function(e) {
            e.preventDefault();
            const msg = document.getElementById('msgNewUser');
            msg.textContent = '⏳ Criando...'; msg.style.color = '#94a3b8';
            const fd = new FormData(this);
            try {
                const r = await fetch('/api/users/save', {method:'POST', body: fd});
                const j = await r.json();
                if (j.success) { msg.textContent = '✅ Usuário criado!'; msg.style.color='#34d399'; setTimeout(()=>location.reload(), 1000); }
                else { msg.textContent = '❌ ' + (j.error||'Erro'); msg.style.color='#f87171'; }
            } catch(e) { msg.textContent = '❌ Erro de conexão'; msg.style.color='#f87171'; }
        });
        async function deleteUser(id, name) {
            if (!confirm('Desativar o usuário "' + name + '"?')) return;
            const fd = new FormData();
            fd.append('user_id', id);
            const r = await fetch('/api/users/delete', {method:'POST', body: fd});
            const j = await r.json();
            if (j.success) location.reload();
            else alert('Erro: ' + (j.error||''));
        }
        </script>
    </div>

    <!-- TAB: Segurança -->
    <div class="stab-content" id="stab-seguranca">
        <div class="settings-grid" style="max-width:480px;">
            <div class="set-card">
                <h3>🔑 Alterar Senha</h3>
                <form id="formPwd">
                    <div class="set-field">
                        <label>Senha Atual</label>
                        <input type="password" name="current_pwd" placeholder="••••••••">
                    </div>
                    <div class="set-field">
                        <label>Nova Senha</label>
                        <input type="password" name="new_pwd" placeholder="Mínimo 8 caracteres">
                    </div>
                    <div class="set-field">
                        <label>Confirmar Nova Senha</label>
                        <input type="password" name="confirm_pwd" placeholder="Repita a nova senha">
                    </div>
                    <button type="submit" class="btn-set-save">🔒 Alterar Senha</button>
                    <div class="set-msg" id="msgPwd"></div>
                </form>
            </div>
        </div>
    </div>

    <!-- TAB: Motivos -->
    <div class="stab-content" id="stab-motivos">
        <div class="settings-grid">
            <div class="set-card" style="grid-column: 1 / -1;">
                <h3>📅 Motivos de Próximo Contato</h3>
                <p style="color:#64748b;font-size:13px;margin-bottom:16px;">Configure os motivos padrões que aparecem no agendamento de contato.</p>
                
                <form id="formAddMotivo" style="display:flex;gap:10px;margin-bottom:20px;">
                    <input type="text" id="newMotivoInput" placeholder="Ex: Recall, Alinhamento, etc." required style="flex:1;padding:11px 14px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:10px;color:#e2e8f0;font-family:inherit;font-size:13px;outline:none;">
                    <button type="submit" style="padding:11px 20px;background:#3b82f6;border:none;border-radius:10px;color:#fff;font-family:inherit;font-size:13px;font-weight:700;cursor:pointer;white-space:nowrap;">➕ Adicionar</button>
                </form>
                <div id="addMotivoMsg" style="font-size:12px;margin-bottom:10px;"></div>

                <div style="background:rgba(255,255,255,.01);border:1px solid var(--border);border-radius:12px;overflow:hidden;">
                    <table style="width:100%;border-collapse:collapse;font-size:13px;color:#e2e8f0;text-align:left;">
                        <thead>
                            <tr style="background:rgba(255,255,255,.03);border-bottom:1px solid var(--border);">
                                <th style="padding:12px 16px;">Motivo</th>
                                <th style="padding:12px 16px;text-align:right;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="motivosTableBody">
                            <?php foreach ($settingsMotivos as $mot): ?>
                            <tr style="border-bottom:1px solid rgba(255,255,255,.04);" data-id="<?= $mot['id'] ?>">
                                <td style="padding:12px 16px;"><?= htmlspecialchars($mot['motivo']) ?></td>
                                <td style="padding:12px 16px;text-align:right;">
                                    <button class="btn-del-motivo" onclick="deleteMotivo(<?= $mot['id'] ?>, this)" style="background:none;border:none;color:#ef4444;cursor:pointer;font-size:13px;">✕ Excluir</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <style>
    .stabs-nav{display:flex;gap:4px;background:rgba(255,255,255,.03);border:1px solid var(--border);border-radius:14px;padding:6px;margin-bottom:20px;flex-wrap:wrap;}
    .stab-btn{flex:1;padding:12px 16px;background:none;border:none;border-radius:10px;color:#64748b;font-family:inherit;font-size:13px;font-weight:600;cursor:pointer;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:8px;min-width:120px;}
    .stab-btn:hover{background:rgba(255,255,255,.04);color:#94a3b8;}
    .stab-btn.active{background:rgba(59,130,246,.12);color:#60a5fa;box-shadow:0 2px 8px rgba(59,130,246,.15);}
    .stab-content{display:none;}
    .stab-content.active{display:block;}
    </style>

    <script>
    async function checkWppStatus() {
        const statusEl = document.getElementById('wppStatusText');
        if (!statusEl) return;
        statusEl.textContent = 'Verificando...';
        statusEl.style.color = '#f59e0b';
        try {
            const r = await fetch('/api/whatsapp-status');
            const j = await r.json();
            const state = j?.instance?.state || null;
            if (state === 'open') {
                statusEl.textContent = '🟢 Conectado';
                statusEl.style.color = '#10b981';
            } else {
                statusEl.textContent = '🔴 Desconectado';
                statusEl.style.color = '#ef4444';
            }
        } catch(e) {
            statusEl.textContent = '🔴 Desconectado';
            statusEl.style.color = '#ef4444';
        }
    }

    function switchSettingsTab(tabId, btn) {
        document.querySelectorAll('.stab-content').forEach(c => c.classList.remove('active'));
        document.querySelectorAll('.stab-btn').forEach(b => b.classList.remove('active'));
        document.getElementById('stab-' + tabId).classList.add('active');
        btn.classList.add('active');
        if (tabId === 'whatsapp') {
            checkWppStatus();
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Se a aba do WhatsApp estiver ativa na renderização inicial, verifica status
        if (document.getElementById('stab-whatsapp')?.classList.contains('active')) {
            checkWppStatus();
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        const formWppTest = document.getElementById('formWppTest');
        formWppTest?.addEventListener('submit', async function(e) {
            e.preventDefault();
            const input = document.getElementById('wppTestPhone');
            const phone = input.value.trim();
            if (!phone) return;
            const msg = document.getElementById('wppTestMsg');
            msg.textContent = 'Enviando... ⏳'; msg.style.color = '#94a3b8';
            const fd = new FormData();
            fd.append('phone', phone);
            try {
                const r = await fetch('/api/whatsapp-test-send', {method:'POST', body: fd});
                const j = await r.json();
                if (j.success) {
                    msg.textContent = '✅ Mensagem de teste enviada com sucesso!'; msg.style.color = '#34d399';
                } else {
                    msg.textContent = '❌ Erro: ' + (j.error || 'Erro desconhecido'); msg.style.color = '#f87171';
                }
            } catch(e) {
                msg.textContent = '❌ Erro de conexão com o servidor'; msg.style.color = '#f87171';
            }
        });
    });

    let lastTestPhone = localStorage.getItem('last_test_phone') || '';
    async function testSendMsg(trigger, btn) {
        const textarea = btn.closest('.aut-card').querySelector('.aut-textarea');
        const template = textarea ? textarea.value.trim() : '';
        if (!template) {
            alert('Por favor, digite uma mensagem para testar.');
            return;
        }
        
        const phone = prompt('Informe o número de teste (DDD + número, ex: 91999998888):', lastTestPhone);
        if (phone === null) return; // cancelado
        
        const cleanedPhone = phone.replace(/[^0-9]/g, '');
        if (cleanedPhone.length < 10) {
            alert('Número de telefone inválido. Informe DDD + número (ex: 91999998888)');
            return;
        }
        
        localStorage.setItem('last_test_phone', cleanedPhone);
        lastTestPhone = cleanedPhone;
        
        const origText = btn.textContent;
        btn.textContent = 'Enviando...';
        btn.disabled = true;
        
        const fd = new FormData();
        fd.append('phone', cleanedPhone);
        fd.append('trigger', trigger);
        fd.append('message_template', template);
        
        try {
            const r = await fetch('/api/whatsapp-test-template-send', {method: 'POST', body: fd});
            const j = await r.json();
            if (j.success) {
                alert('✅ Mensagem de teste enviada com sucesso!');
            } else {
                alert('❌ Erro ao enviar: ' + (j.error || 'Erro desconhecido'));
            }
        } catch(e) {
            alert('❌ Erro de conexão com o servidor');
        } finally {
            btn.textContent = origText;
            btn.disabled = false;
        }
    }
    </script>

    <!-- WhatsApp Modal -->
    <div class="modal-overlay" id="wppModal">
        <div class="modal-box">
            <h3>📱 Conectar WhatsApp</h3>
            <p>Escaneie o QR Code com o WhatsApp da oficina</p>
            <div class="qr-wrap" id="qrWrap">
                <div style="width:200px;height:200px;display:flex;align-items:center;justify-content:center;color:#333;font-size:13px;">Carregando QR...</div>
            </div>
            <br>
            <button class="modal-close" onclick="document.getElementById('wppModal').classList.remove('open'); checkWppStatus();">Fechar</button>
        </div>
    </div>

    <script>
    // Boxes preview
    function updateBoxPreview() {
        const n = parseInt(document.getElementById('numBoxesInput').value) || 0;
        const prev = document.getElementById('boxesPreview');
        prev.innerHTML = '';
        for (let i = 1; i <= Math.min(n, 50); i++) {
            const chip = document.createElement('div');
            chip.className = 'box-preview-chip';
            chip.textContent = i;
            prev.appendChild(chip);
        }
    }
    document.getElementById('numBoxesInput').addEventListener('input', updateBoxPreview);
    updateBoxPreview();

    // Save oficina
    document.getElementById('formOficina').addEventListener('submit', async function(e) {
        e.preventDefault();
        const msg = document.getElementById('msgOficina');
        const fd = new FormData(this);
        const r = await fetch('/api/settings/save', {method:'POST', body: fd});
        const j = await r.json();
        if (j.success) { msg.textContent = '✅ Dados salvos!'; msg.style.color='#34d399'; }
        else { msg.textContent = '❌ Erro ao salvar'; msg.style.color='#f87171'; }
        setTimeout(() => msg.textContent = '', 3000);
    });

    // Upload Logo
    window.uploadLogo = async function(input) {
        const file = input.files[0];
        if (!file) return;
        const msg = document.getElementById('logoMsg');
        msg.textContent = '⏳ Enviando...'; msg.style.color = '#94a3b8';
        const fd = new FormData();
        fd.append('logo', file);
        try {
            const r = await fetch('/api/settings/upload-logo', {method:'POST', body: fd});
            const j = await r.json();
            if (j.success) {
                msg.textContent = '✅ Logo atualizado!'; msg.style.color = '#34d399';
                const wrap = document.getElementById('logoPreviewWrap');
                wrap.innerHTML = '<img id="logoPreviewImg" src="' + j.logo_path + '?v=' + Date.now() + '" style="width:100%;height:100%;object-fit:cover;">';
            } else {
                msg.textContent = '❌ ' + (j.error || 'Erro'); msg.style.color = '#f87171';
            }
        } catch(e) {
            msg.textContent = '❌ Erro de conexão'; msg.style.color = '#f87171';
        }
        setTimeout(() => msg.textContent = '', 4000);
    };

    // Save boxes
    document.getElementById('formBoxes').addEventListener('submit', async function(e) {
        e.preventDefault();
        const msg = document.getElementById('msgBoxes');
        const fd = new FormData(this);
        const r = await fetch('/api/settings/save', {method:'POST', body: fd});
        const j = await r.json();
        if (j.success) { msg.textContent = '✅ Boxes atualizados para ' + j.num_boxes + '!'; msg.style.color='#34d399'; }
        else { msg.textContent = '❌ Erro'; msg.style.color='#f87171'; }
        setTimeout(() => msg.textContent = '', 3000);
    });

    // Prisma preview
    function updatePrismaPreview() {
        const n = parseInt(document.getElementById('numPrismasInput').value) || 0;
        const prev = document.getElementById('prismasPreview');
        prev.innerHTML = '';
        for (let i = 1; i <= Math.min(n, 50); i++) {
            const chip = document.createElement('div');
            chip.className = 'box-preview-chip';
            chip.style.background = 'rgba(239,68,68,.15)';
            chip.style.borderColor = 'rgba(239,68,68,.4)';
            chip.style.color = '#ef4444';
            chip.textContent = 'P' + i;
            prev.appendChild(chip);
        }
    }
    document.getElementById('numPrismasInput').addEventListener('input', updatePrismaPreview);
    updatePrismaPreview();

    // Save prismas
    document.getElementById('formPrismas').addEventListener('submit', async function(e) {
        e.preventDefault();
        const msg = document.getElementById('msgPrismas');
        const fd = new FormData(this);
        const r = await fetch('/api/settings/prismas', {method:'POST', body: fd});
        const j = await r.json();
        if (j.success) { msg.textContent = '✅ Prismas atualizados para ' + j.num_prismas + '!'; msg.style.color='#34d399'; }
        else { msg.textContent = '❌ Erro'; msg.style.color='#f87171'; }
        setTimeout(() => msg.textContent = '', 3000);
    });
    // Automations form
    document.getElementById('formAutomations').addEventListener('submit', async function(e) {
        e.preventDefault();
        const msg = document.getElementById('msgAutomations');
        msg.textContent = 'Salvando...'; msg.style.color = '#94a3b8';
        const fd = new FormData(this);
        const r = await fetch('/api/automations/save', {method:'POST', body: fd});
        const j = await r.json();
        if (j.success) { msg.textContent = '✅ Automações salvas!'; msg.style.color='#34d399'; }
        else { msg.textContent = '❌ Erro: ' + (j.error || 'Desconhecido'); msg.style.color='#f87171'; }
        setTimeout(() => msg.textContent = '', 3000);
    });


    // Password form (placeholder — needs backend endpoint)
    document.getElementById('formPwd').addEventListener('submit', async function(e) {
        e.preventDefault();
        const msg = document.getElementById('msgPwd');
        const newPwd = this.new_pwd.value;
        const confirmPwd = this.confirm_pwd.value;
        if (newPwd.length < 8) { msg.textContent = '❌ Senha deve ter ao menos 8 caracteres'; msg.style.color='#f87171'; return; }
        if (newPwd !== confirmPwd) { msg.textContent = '❌ Senhas não coincidem'; msg.style.color='#f87171'; return; }
        msg.textContent = '⚠️ Função de troca de senha em breve'; msg.style.color='#fbbf24';
        setTimeout(() => msg.textContent = '', 3000);
    });

    // WhatsApp modal
    async function openWppModal() {
        document.getElementById('wppModal').classList.add('open');
        try {
            const r = await fetch('/api/whatsapp-qr');
            const j = await r.json();
            const qr = j?.qrcode?.base64 || j?.base64 || null;
            if (qr) {
                document.getElementById('qrWrap').innerHTML = '<img src="' + qr + '" style="width:200px;height:200px;">';
            } else {
                document.getElementById('qrWrap').innerHTML = '<p style="color:#64748b;font-size:12px;padding:20px;">QR não disponível.<br>Verifique a integração.</p>';
            }
        } catch(err) {
            document.getElementById('qrWrap').innerHTML = '<p style="color:#f87171;font-size:12px;padding:20px;">Erro ao carregar QR Code.</p>';
        }
    }



    // Motivos
    const formAddMotivo = document.getElementById('formAddMotivo');
    formAddMotivo?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const input = document.getElementById('newMotivoInput');
        const motivo = input.value.trim();
        if (!motivo) return;
        const msg = document.getElementById('addMotivoMsg');
        msg.textContent = 'Adicionando...'; msg.style.color = '#94a3b8';
        const fd = new FormData();
        fd.append('motivo', motivo);
        try {
            const r = await fetch('/api/settings/motivos/add', {method:'POST', body: fd});
            const j = await r.json();
            if (j.success) {
                msg.textContent = '✅ Motivo adicionado!'; msg.style.color = '#34d399';
                input.value = '';
                // Add row to table
                const tbody = document.getElementById('motivosTableBody');
                const tr = document.createElement('tr');
                tr.style.borderBottom = '1px solid rgba(255,255,255,.04)';
                tr.dataset.id = j.id;
                tr.innerHTML = `<td style="padding:12px 16px;">${j.motivo}</td>
                                <td style="padding:12px 16px;text-align:right;">
                                    <button class="btn-del-motivo" onclick="deleteMotivo(${j.id}, this)" style="background:none;border:none;color:#ef4444;cursor:pointer;font-size:13px;">✕ Excluir</button>
                                </td>`;
                tbody.appendChild(tr);
            } else {
                msg.textContent = '❌ ' + (j.error || 'Erro'); msg.style.color = '#f87171';
            }
        } catch(e) {
            msg.textContent = '❌ Erro de conexão'; msg.style.color = '#f87171';
        }
        setTimeout(() => msg.textContent = '', 3000);
    });

    window.deleteMotivo = async function(id, btn) {
        if (!confirm('Deseja excluir este motivo?')) return;
        const fd = new FormData();
        fd.append('id', id);
        try {
            const r = await fetch('/api/settings/motivos/delete', {method:'POST', body: fd});
            const j = await r.json();
            if (j.success) {
                btn.closest('tr').remove();
            } else {
                alert('Erro: ' + (j.error || 'Desconhecido'));
            }
        } catch(e) {
            alert('Erro de conexão');
        }
    };

    document.getElementById('wppModal').addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('open');
    });
    </script>
    <?php
}

// ============================================================
// KANBAN PAGE
// ============================================================
function ensureKanbanTable() {
    $db = getDB();
    $db->exec("
        CREATE TABLE IF NOT EXISTS kanban_cards (
            id SERIAL PRIMARY KEY,
            tenant_id INT NOT NULL,
            cod_ven INT,
            stage VARCHAR(40) NOT NULL DEFAULT 'entrada',
            cliente_nome VARCHAR(200),
            veiculo VARCHAR(100),
            placa VARCHAR(20),
            mecanico VARCHAR(100),
            prioridade VARCHAR(10) DEFAULT 'normal',
            obs TEXT,
            cor VARCHAR(10) DEFAULT '#3b82f6',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        CREATE INDEX IF NOT EXISTS idx_kc_tenant ON kanban_cards(tenant_id);
    ");
}

function handleKanbanMove() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); return; }
    global $tenant;
    $db = getDB();
    $cardId = intval($_POST['card_id'] ?? 0);
    $stage  = preg_replace('/[^a-z_]/', '', $_POST['stage'] ?? '');
    if (!$cardId || !$stage) { echo json_encode(['error'=>'Invalid']); return; }

    $stmt = $db->prepare("SELECT cod_ven FROM kanban_cards WHERE id=? AND tenant_id=?");
    $stmt->execute([$cardId, $tenant['id']]);
    $card = $stmt->fetch();
    if ($card && $card['cod_ven']) {
        $wppStatus = '';
        $host = strtolower($_SERVER['HTTP_HOST'] ?? 'localhost');
        $link = "https://$host/cliente?q=&os=" . $card['cod_ven'];

        if ($stage === 'pronto') {
            if (sendWppMessage($tenant['id'], 'os_pronta', ['os_id' => $card['cod_ven'], 'link' => $link, 'total' => ''])) {
                $wppStatus = ' (Enviado pelo WhatsApp)';
            }
        } elseif ($stage === 'orcamento') {
            if (sendWppMessage($tenant['id'], 'orcamento_aprovacao', ['os_id' => $card['cod_ven'], 'link' => $link, 'total' => 'consulte'])) {
                $wppStatus = ' (Enviado pelo WhatsApp)';
            }
        } elseif ($stage === 'diagnostico') {
            if (sendWppMessage($tenant['id'], 'os_diagnostico', ['os_id' => $card['cod_ven'], 'link' => $link, 'total' => ''])) {
                $wppStatus = ' (Enviado pelo WhatsApp)';
            }
        } elseif ($stage === 'execucao') {
            if (sendWppMessage($tenant['id'], 'servico_iniciado', ['os_id' => $card['cod_ven'], 'link' => $link, 'total' => ''])) {
                $wppStatus = ' (Enviado pelo WhatsApp)';
            }
        } elseif ($stage === 'aguard_peca') {
            if (sendWppMessage($tenant['id'], 'aguardando_peca', ['os_id' => $card['cod_ven'], 'link' => $link, 'total' => ''])) {
                $wppStatus = ' (Enviado pelo WhatsApp)';
            }
        } elseif ($stage === 'entrada') {
            if (sendWppMessage($tenant['id'], 'os_aberta', ['os_id' => $card['cod_ven'], 'link' => $link, 'total' => ''])) {
                $wppStatus = ' (Enviado pelo WhatsApp)';
            }
        }

        recordOsHistory($tenant['id'], $card['cod_ven'], 'Mover no Kanban', "Estágio alterado para: $stage" . $wppStatus);
    }

    $db->prepare("UPDATE kanban_cards SET stage=?, updated_at=CURRENT_TIMESTAMP WHERE id=? AND tenant_id=?")
       ->execute([$stage, $cardId, $tenant['id']]);
    echo json_encode(['success'=>true]);
}

function handleKanbanPriority() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); return; }
    global $tenant;
    $db = getDB();
    $cardId = intval($_POST['card_id'] ?? 0);
    $prio   = preg_replace('/[^a-z]/', '', $_POST['priority'] ?? '');
    if (!$cardId || !$prio) { echo json_encode(['error'=>'Invalid']); return; }

    $stmt = $db->prepare("SELECT cod_ven FROM kanban_cards WHERE id=? AND tenant_id=?");
    $stmt->execute([$cardId, $tenant['id']]);
    $card = $stmt->fetch();
    if ($card && $card['cod_ven']) {
        recordOsHistory($tenant['id'], $card['cod_ven'], 'Prioridade Kanban', "Prioridade alterada para: $prio");
    }

    $db->prepare("UPDATE kanban_cards SET prioridade=?, updated_at=CURRENT_TIMESTAMP WHERE id=? AND tenant_id=?")
       ->execute([$prio, $cardId, $tenant['id']]);
    echo json_encode(['success'=>true]);
}

function renderKanbanPage($tenant) {
    ensureKanbanTable();
    $db = getDB();
    $tid = $tenant['id'];

    // Handle new card / quick add from OS
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'kanban_add') {
        $codVen   = !empty($_POST['cod_ven'])      ? intval($_POST['cod_ven'])            : null;
        $cliente  = mb_strtoupper(trim($_POST['cliente_nome'] ?? ''), 'UTF-8');
        $veiculo  = trim($_POST['veiculo']         ?? '');
        $placa    = strtoupper(trim($_POST['placa']?? ''));
        $mecanico = trim($_POST['mecanico']        ?? '');
        $prio     = in_array($_POST['prioridade']??'', ['baixa','normal','alta','urgente']) ? $_POST['prioridade'] : 'normal';
        $obs      = trim($_POST['obs']             ?? '');
        $cor      = in_array($_POST['cor']??'', ['#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4']) ? $_POST['cor'] : '#3b82f6';

        // Se veio de uma OS, preenche com dados dela
        if ($codVen) {
            $os = $db->prepare("SELECT * FROM vendas WHERE tenant_id=? AND cod_ven=?");
            $os->execute([$tid, $codVen]);
            $os = $os->fetch();
            if ($os) {
                $cliente  = $os['cliente_nome'];
                $veiculo  = formatVehicleName($os['veiculo'], $os['modelo']);
                $placa    = $os['placa'];
            }
        }
        $db->prepare("INSERT INTO kanban_cards (tenant_id,cod_ven,stage,cliente_nome,veiculo,placa,mecanico,prioridade,obs,cor) VALUES (?,?,?,?,?,?,?,?,?,?)")
           ->execute([$tid,$codVen,'entrada',$cliente,$veiculo,$placa,$mecanico,$prio,$obs,$cor]);
    }

    // Handle delete card
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'kanban_delete') {
        $db->prepare("DELETE FROM kanban_cards WHERE id=? AND tenant_id=?")->execute([intval($_POST['card_id']), $tid]);
    }

    // Load cards
    $stmt = $db->prepare("
        SELECT 
            k.*, 
            v.placa as v_placa, 
            v.veiculo as v_veiculo, 
            v.modelo as v_modelo,
            v.cliente_nome as v_cliente,
            v.defeito as v_defeito,
            v.obs as v_obs,
            v.total_geral as v_total,
            v.total_servicos as v_total_servicos,
            v.total_produtos as v_total_produtos,
            b.name as v_box_name
        FROM kanban_cards k
        LEFT JOIN vendas v ON v.tenant_id = k.tenant_id AND v.cod_ven = k.cod_ven
        LEFT JOIN boxes b ON b.id = v.box_id
        WHERE k.tenant_id=? 
        ORDER BY k.updated_at DESC
    ");
    $stmt->execute([$tid]);
    $allCards = $stmt->fetchAll();

    // OS recentes para sugestão
    $osStmt = $db->prepare("SELECT cod_ven, cliente_nome, veiculo, modelo, placa FROM vendas WHERE tenant_id=? AND status_os='A' ORDER BY cod_ven DESC LIMIT 50");
    $osStmt->execute([$tid]);
    $osAberto = $osStmt->fetchAll();

    $stages = [
        'entrada'        => ['label'=>'📥 Entrada',         'color'=>'#64748b'],
        'diagnostico'    => ['label'=>'🔍 Diagnóstico',     'color'=>'#3b82f6'],
        'aprovado'       => ['label'=>'✅ Aprovado',         'color'=>'#06b6d4'],
        'execucao'       => ['label'=>'🔧 Em Execução',      'color'=>'#f59e0b'],
        'aguard_peca'    => ['label'=>'📦 Aguard. Peça',     'color'=>'#8b5cf6'],
        'pronto'         => ['label'=>'🎉 Pronto',           'color'=>'#10b981'],
        'entregue'       => ['label'=>'🚗 Entregue',         'color'=>'#34d399'],
    ];

    $cardsByStage = [];
    foreach ($stages as $k => $_) $cardsByStage[$k] = [];
    foreach ($allCards as $c) {
        $s = $c['stage'];
        if (!isset($cardsByStage[$s])) $cardsByStage['entrada'][] = $c;
        else $cardsByStage[$s][] = $c;
    }

    $prioColors = ['normal'=>'#3b82f6','media'=>'#f59e0b','alta'=>'#ef4444'];
    $prioLabels = ['normal'=>'Normal','media'=>'Média','alta'=>'Alta'];
    ?>
<style>
.kanban-toolbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:12px;}
.kanban-board{display:flex;gap:14px;overflow-x:auto;padding-bottom:20px;min-height:70vh;align-items:flex-start;}
.kb-col{flex:0 0 260px;background:rgba(15,23,42,0.7);border:1px solid rgba(255,255,255,.07);border-radius:14px;display:flex;flex-direction:column;max-height:calc(100vh - 220px);}
.kb-col-header{padding:14px 16px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(255,255,255,.06);border-radius:14px 14px 0 0;position:sticky;top:0;}
.kb-col-title{font-size:13px;font-weight:700;color:#e2e8f0;}
.kb-col-count{background:rgba(255,255,255,.1);color:#94a3b8;font-size:11px;font-weight:700;padding:2px 8px;border-radius:20px;}
.kb-cards{padding:10px;overflow-y:auto;flex:1;display:flex;flex-direction:column;gap:8px;}
.kb-card{background:rgba(22,33,62,0.85);border:1px solid rgba(255,255,255,.08);border-radius:12px;padding:14px;cursor:grab;transition:all .15s;position:relative;user-select:none;}
.kb-card:hover{border-color:rgba(59,130,246,.4);transform:translateY(-1px);box-shadow:0 4px 16px rgba(0,0,0,.3);}
.kb-card.dragging{opacity:.5;transform:scale(.97);}
.kb-card-bar{width:3px;height:100%;position:absolute;left:0;top:0;border-radius:12px 0 0 12px;}
.kb-card-top{display:flex;align-items:flex-start;justify-content:space-between;gap:8px;margin-bottom:8px;}
.kb-card-os{font-size:11px;font-weight:700;color:#60a5fa;}
.kb-card-prio{font-size:10px;font-weight:700;padding:2px 7px;border-radius:20px;}
.kb-card-name{font-size:13px;font-weight:700;color:#f1f5f9;margin-bottom:4px;line-height:1.3;}
.kb-card-vehicle{font-size:11px;color:#94a3b8;margin-bottom:6px;}
.kb-card-footer{display:flex;align-items:center;justify-content:space-between;margin-top:8px;padding-top:8px;border-top:1px solid rgba(255,255,255,.05);}
.kb-card-mec{font-size:11px;color:#64748b;}
.kb-card-del{background:none;border:none;cursor:pointer;color:#ef4444;font-size:12px;opacity:.5;transition:opacity .15s;}
.kb-card-del:hover{opacity:1;}
.kb-drop-zone{min-height:60px;border:2px dashed transparent;border-radius:10px;transition:all .2s;}
.kb-drop-zone.drag-over{border-color:rgba(59,130,246,.5);background:rgba(59,130,246,.05);}
.btn-add-card{width:100%;padding:8px;background:rgba(255,255,255,.03);border:1px dashed rgba(255,255,255,.1);border-radius:10px;color:#64748b;font-size:12px;cursor:pointer;transition:all .15s;text-align:center;margin-top:4px;}
.btn-add-card:hover{background:rgba(59,130,246,.08);border-color:rgba(59,130,246,.3);color:#60a5fa;}

/* Modal */
.modal-kb{display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:500;align-items:center;justify-content:center;}
.modal-kb.open{display:flex;}
.modal-kb-box{background:#0f172a;border:1px solid rgba(255,255,255,.1);border-radius:20px;padding:32px;width:100%;max-width:520px;max-height:90vh;overflow-y:auto;}
.modal-kb-title{font-size:18px;font-weight:800;color:#f8fafc;margin-bottom:24px;}
.kb-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
.kb-form-group{display:flex;flex-direction:column;gap:6px;}
.kb-form-group.full{grid-column:1/-1;}
.kb-form-group label{font-size:11px;font-weight:600;color:#94a3b8;text-transform:uppercase;letter-spacing:.4px;}
.kb-form-group input,.kb-form-group select,.kb-form-group textarea{background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:10px;color:#e2e8f0;font-family:inherit;font-size:13px;padding:10px 12px;outline:none;transition:all .2s;width:100%;}
.kb-form-group input:focus,.kb-form-group select:focus,.kb-form-group textarea:focus{border-color:#3b82f6;background:rgba(59,130,246,.07);}
.kb-form-group select option{background:#1e293b;}
.kb-form-group textarea{resize:vertical;min-height:70px;}
.cor-picker{display:flex;gap:8px;flex-wrap:wrap;}
.cor-option{width:28px;height:28px;border-radius:8px;cursor:pointer;border:2px solid transparent;transition:all .15s;}
.cor-option:hover,.cor-option.selected{border-color:#fff;transform:scale(1.1);}
.modal-kb-actions{display:flex;gap:12px;margin-top:24px;}
.btn-kb-save{flex:1;padding:12px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:none;border-radius:10px;color:#fff;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;}
.btn-kb-cancel{padding:12px 20px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:10px;color:#94a3b8;font-family:inherit;cursor:pointer;}
</style>

<div class="kanban-toolbar">
    <div style="font-size:14px;color:#64748b;"><?= array_sum(array_map('count', $cardsByStage)) ?> cards ativos</div>
    <button onclick="document.getElementById('modalKb').classList.add('open')" style="padding:10px 20px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:none;border-radius:10px;color:#fff;font-family:inherit;font-size:13px;font-weight:700;cursor:pointer;">+ Novo Card</button>
</div>

<!-- BOARD -->
<div class="kanban-board" id="kanbanBoard">
<?php foreach ($stages as $stageKey => $stageInfo): ?>
<div class="kb-col" data-stage="<?= $stageKey ?>">
    <div class="kb-col-header" style="border-top:3px solid <?= $stageInfo['color'] ?>;border-radius:14px 14px 0 0;">
        <span class="kb-col-title"><?= $stageInfo['label'] ?></span>
        <span class="kb-col-count"><?= count($cardsByStage[$stageKey]) ?></span>
    </div>
    <div class="kb-cards kb-drop-zone" data-stage="<?= $stageKey ?>" id="zone_<?= $stageKey ?>">
        <?php foreach ($cardsByStage[$stageKey] as $card):
            $pc = $prioColors[$card['prioridade']] ?? '#60a5fa';
            $pl = $prioLabels[$card['prioridade']] ?? 'Normal';
        ?>
        <div class="kb-card" draggable="true" data-id="<?= $card['id'] ?>" data-stage="<?= $card['stage'] ?>">
            <div style="position:absolute;left:0;top:0;bottom:0;width:4px;background:<?= htmlspecialchars($card['cor']) ?>;border-radius:12px 0 0 12px;"></div>
            <div style="padding-left:6px;">
                <div class="kb-card-top">
                    <span class="kb-card-os"><?= $card['cod_ven'] ? '#'.$card['cod_ven'] : '—' ?></span>
                    <select class="kb-card-prio-select" style="background:<?= $pc ?>22;color:<?= $pc ?>;border:1px solid <?= $pc ?>44;border-radius:4px;padding:2px 4px;font-size:10px;font-weight:700;cursor:pointer;outline:none;appearance:none;text-align:center;" onchange="changeCardPriority(<?= $card['id'] ?>, this.value)">
                        <?php foreach($prioLabels as $k => $v): ?>
                            <option value="<?= $k ?>" <?= $card['prioridade'] === $k ? 'selected' : '' ?> style="background:#1e293b;color:#cbd5e1;"><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php
                    // Mesclar dados do card com os dados dinâmicos da OS
                    $cNome = !empty($card['v_cliente']) ? $card['v_cliente'] : $card['cliente_nome'];
                    $cPlaca = !empty($card['v_placa']) ? $card['v_placa'] : $card['placa'];
                    $cVeiculo = !empty($card['v_veiculo']) ? $card['v_veiculo'] : $card['veiculo'];
                    $cModelo = $card['v_modelo'] ?? '';
                    $cDefeito = trim(!empty($card['v_defeito']) ? $card['v_defeito'] : (!empty($card['v_obs']) ? $card['v_obs'] : ($card['obs'] ?? '')));
                    $cBox = $card['v_box_name'] ?? '—';
                    
                    // Identificador igual ao da listagem
                    $vIdent = $cVeiculo ?: $cModelo;
                    if ($cModelo && strtolower($cModelo) !== strtolower($cVeiculo)) {
                        $vIdent = $cVeiculo ? $cVeiculo . ' ' . $cModelo : $cModelo;
                    }
                ?>
                <div class="kb-card-name" title="<?= htmlspecialchars($cNome ?: 'Sem nome') ?>"><?= htmlspecialchars(mb_substr($cNome ?: 'Sem nome', 0, 25)) ?><?= mb_strlen($cNome)>25?'…':'' ?></div>
                <div class="kb-card-vehicle" style="margin-top:8px;display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                    <span style="background:#334155;padding:3px 6px;border-radius:4px;color:#f8fafc;font-size:10px;font-weight:600;" title="Identificador">🚗 <?= htmlspecialchars($vIdent ?: '—') ?></span>
                    <span style="background:#334155;padding:3px 6px;border-radius:4px;color:#cbd5e1;font-size:10px;font-family:monospace;letter-spacing:1px;" title="Placa"><?= htmlspecialchars($cPlaca ?: '—') ?></span>
                    <span style="background:#334155;padding:3px 6px;border-radius:4px;color:#cbd5e1;font-size:10px;font-weight:600;" title="Box">📦 <?= htmlspecialchars($cBox) ?></span>
                </div>
                <?php if ($cDefeito): ?>
                    <div style="font-size:11px;color:#94a3b8;margin-top:8px;background:#0f172a;padding:6px;border-radius:6px;border-left:2px solid #64748b;line-height:1.4;" title="<?= htmlspecialchars($cDefeito) ?>">
                        <strong style="color:#64748b;">Defeito:</strong> <?= htmlspecialchars(mb_substr($cDefeito, 0, 60)) ?><?= mb_strlen($cDefeito)>60?'…':'' ?>
                    </div>
                <?php endif; ?>
                
                <?php
                    $vTot = (float)($card['v_total'] ?? 0);
                    $vSrv = (float)($card['v_total_servicos'] ?? 0);
                    $vPrd = (float)($card['v_total_produtos'] ?? 0);
                    if ($vTot > 0 || $vSrv > 0 || $vPrd > 0):
                ?>
                <div style="margin-top:8px; display:flex; flex-wrap:wrap; gap:6px; font-size:10px;">
                    <?php if ($vSrv > 0): ?>
                    <span style="background:#1e293b; border:1px solid #334155; padding:3px 6px; border-radius:4px; color:#cbd5e1;" title="Serviços">
                        <span style="color:#94a3b8;margin-right:2px;">🔧</span> R$ <?= number_format($vSrv, 2, ',', '.') ?>
                    </span>
                    <?php endif; ?>
                    <?php if ($vPrd > 0): ?>
                    <span style="background:#1e293b; border:1px solid #334155; padding:3px 6px; border-radius:4px; color:#cbd5e1;" title="Produtos">
                        <span style="color:#94a3b8;margin-right:2px;">📦</span> R$ <?= number_format($vPrd, 2, ',', '.') ?>
                    </span>
                    <?php endif; ?>
                    <?php if ($vTot > 0): ?>
                    <span style="background:#064e3b; border:1px solid #047857; padding:3px 6px; border-radius:4px; color:#34d399; font-weight:600;" title="Total Geral">
                        <span style="margin-right:2px;">💰</span> R$ <?= number_format($vTot, 2, ',', '.') ?>
                    </span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="kb-card-footer">
                    <span class="kb-card-mec"><?= $card['mecanico'] ? '🔧 '.htmlspecialchars($card['mecanico']) : '' ?></span>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Remover card?')">
                        <input type="hidden" name="page" value="kanban">
                        <input type="hidden" name="action" value="kanban_delete">
                        <input type="hidden" name="card_id" value="<?= $card['id'] ?>">
                        <button type="submit" class="kb-card-del" title="Remover">✕</button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- MODAL NOVO CARD -->
<div class="modal-kb" id="modalKb">
    <div class="modal-kb-box">
        <div class="modal-kb-title">🗂️ Novo Card Kanban</div>
        <form method="POST" action="/?page=kanban">
            <input type="hidden" name="action" value="kanban_add">
            <div class="kb-form-grid">
                <div class="kb-form-group">
                    <label>OS (opcional)</label>
                    <select name="cod_ven" onchange="preencheOS(this)">
                        <option value="">Sem OS vinculada</option>
                        <?php foreach ($osAberto as $o): ?>
                        <option value="<?= $o['cod_ven'] ?>" data-nome="<?= htmlspecialchars($o['cliente_nome']) ?>" data-veiculo="<?= htmlspecialchars(formatVehicleName($o['veiculo'], $o['modelo'])) ?>" data-placa="<?= htmlspecialchars($o['placa']) ?>">
                            #<?= $o['cod_ven'] ?> — <?= htmlspecialchars(substr($o['cliente_nome'],0,25)) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="kb-form-group">
                    <label>Prioridade</label>
                    <select name="prioridade">
                        <option value="normal" selected>🔵 Normal</option>
                        <option value="media">🟡 Média</option>
                        <option value="alta">🔴 Alta</option>
                    </select>
                </div>
                <div class="kb-form-group full">
                    <label>Cliente</label>
                    <input type="text" name="cliente_nome" id="kbCliente" placeholder="Nome do cliente" required style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase()">
                </div>
                <div class="kb-form-group">
                    <label>Veículo</label>
                    <input type="text" name="veiculo" id="kbVeiculo" placeholder="Ex: Siena Fire">
                </div>
                <div class="kb-form-group">
                    <label>Placa</label>
                    <input type="text" name="placa" id="kbPlaca" placeholder="ABC1D23">
                </div>
                <div class="kb-form-group full">
                    <label>Mecânico</label>
                    <input type="text" name="mecanico" placeholder="Nome do mecânico responsável">
                </div>
                <div class="kb-form-group full">
                    <label>Observação</label>
                    <textarea name="obs" placeholder="Descreva o problema ou serviço..."></textarea>
                </div>
                <div class="kb-form-group full">
                    <label>Cor do card</label>
                    <div class="cor-picker">
                        <?php foreach (['#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4'] as $cor): ?>
                        <div class="cor-option <?= $cor==='#3b82f6'?'selected':'' ?>" style="background:<?= $cor ?>;" onclick="selectCor('<?= $cor ?>', this)"></div>
                        <?php endforeach; ?>
                        <input type="hidden" name="cor" id="kbCor" value="#3b82f6">
                    </div>
                </div>
            </div>
            <div class="modal-kb-actions">
                <button type="button" class="btn-kb-cancel" onclick="document.getElementById('modalKb').classList.remove('open')">Cancelar</button>
                <button type="submit" class="btn-kb-save">Criar Card</button>
            </div>
        </form>
    </div>
</div>

<script>
// Drag & Drop Kanban
var dragging = null;
document.querySelectorAll('.kb-card').forEach(function(card){
    card.addEventListener('dragstart', function(){ dragging = this; this.classList.add('dragging'); });
    card.addEventListener('dragend',   function(){ this.classList.remove('dragging'); dragging = null; });
});
document.querySelectorAll('.kb-drop-zone').forEach(function(zone){
    zone.addEventListener('dragover', function(e){ e.preventDefault(); this.classList.add('drag-over'); });
    zone.addEventListener('dragleave',function(){ this.classList.remove('drag-over'); });
    zone.addEventListener('drop', function(e){
        e.preventDefault();
        this.classList.remove('drag-over');
        if (!dragging) return;
        var stage = this.dataset.stage;
        this.appendChild(dragging);
        dragging.dataset.stage = stage;
        // AJAX
        var fd = new FormData();
        fd.append('card_id', dragging.dataset.id);
        fd.append('stage', stage);
        fetch('/api/kanban/move', {method:'POST', body:fd}).catch(console.error);
        // Atualiza contagens
        document.querySelectorAll('.kb-col').forEach(function(col){
            var cnt = col.querySelectorAll('.kb-card').length;
            col.querySelector('.kb-col-count').textContent = cnt;
        });
    });
});
// Preenche OS no modal
async function changeCardPriority(cardId, prio) {
    try {
        let fd = new FormData(); fd.append('card_id', cardId); fd.append('priority', prio);
        await fetch('/api/kanban/priority', {method:'POST', body:fd});
        location.reload();
    } catch(e){ console.error(e); alert('Erro ao mudar prioridade.'); }
}
function preencheOS(sel){ var o=sel.options[sel.selectedIndex]; document.getElementById('kbCliente').value=o.dataset.nome||''; document.getElementById('kbVeiculo').value=o.dataset.veiculo||''; document.getElementById('kbPlaca').value=o.dataset.placa||''; }
function selectCor(cor, el){ document.getElementById('kbCor').value=cor; document.querySelectorAll('.cor-option').forEach(function(x){x.classList.remove('selected');}); el.classList.add('selected'); }
document.getElementById('modalKb').addEventListener('click',function(e){ if(e.target===this) this.classList.remove('open'); });
</script>
<?php
}

// ============================================================
// AGENDAMENTO PAGE
// ============================================================
function ensureAgendaTable() {
    $db = getDB();
    $db->exec("
        CREATE TABLE IF NOT EXISTS agendamentos (
            id SERIAL PRIMARY KEY,
            tenant_id INT NOT NULL,
            cliente_nome VARCHAR(200) NOT NULL,
            telefone VARCHAR(30),
            veiculo VARCHAR(100),
            placa VARCHAR(20),
            servico VARCHAR(200),
            data_agenda DATE NOT NULL,
            hora_inicio TIME NOT NULL,
            hora_fim TIME,
            status VARCHAR(20) DEFAULT 'agendado',
            obs TEXT,
            cor VARCHAR(10) DEFAULT '#3b82f6',
            reminder_sent BOOLEAN DEFAULT false,
            retorno_sent BOOLEAN DEFAULT false,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        CREATE INDEX IF NOT EXISTS idx_ag_tenant_data ON agendamentos(tenant_id, data_agenda);
    ");
    try {
        $db->exec("ALTER TABLE agendamentos ADD COLUMN IF NOT EXISTS reminder_sent BOOLEAN DEFAULT false;");
    } catch(Exception $e) {}
    try {
        $db->exec("ALTER TABLE agendamentos ADD COLUMN IF NOT EXISTS retorno_sent BOOLEAN DEFAULT false;");
    } catch(Exception $e) {}
}

function handleAgendaSave() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); return; }
    global $tenant;
    $db = getDB();
    $id         = intval($_POST['id'] ?? 0);
    $cliente    = mb_strtoupper(trim($_POST['cliente_nome'] ?? ''), 'UTF-8');
    $telefone   = trim($_POST['telefone'] ?? '');
    $veiculo    = trim($_POST['veiculo'] ?? '');
    $placa      = strtoupper(trim($_POST['placa'] ?? ''));
    $servico    = trim($_POST['servico'] ?? '');
    $dataAg     = trim($_POST['data_agenda'] ?? '');
    $horaIni    = trim($_POST['hora_inicio'] ?? '');
    $horaFim    = trim($_POST['hora_fim'] ?? '') ?: null;
    $status     = in_array($_POST['status']??'', ['pendente','agendado','confirmado','em_andamento','concluido','cancelado']) ? $_POST['status'] : 'agendado';
    $obs        = trim($_POST['obs'] ?? '');
    $cor        = in_array($_POST['cor']??'', ['#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4','#ec4899']) ? $_POST['cor'] : '#3b82f6';
    if (!$cliente || !$dataAg || !$horaIni) { echo json_encode(['error'=>'Campos obrigatórios faltando']); return; }
    if ($id) {
        $db->prepare("UPDATE agendamentos SET cliente_nome=?,telefone=?,veiculo=?,placa=?,servico=?,data_agenda=?,hora_inicio=?,hora_fim=?,status=?,obs=?,cor=? WHERE id=? AND tenant_id=?")
           ->execute([$cliente,$telefone,$veiculo,$placa,$servico,$dataAg,$horaIni,$horaFim,$status,$obs,$cor,$id,$tenant['id']]);
    } else {
        $db->prepare("INSERT INTO agendamentos (tenant_id,cliente_nome,telefone,veiculo,placa,servico,data_agenda,hora_inicio,hora_fim,status,obs,cor) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")
           ->execute([$tenant['id'],$cliente,$telefone,$veiculo,$placa,$servico,$dataAg,$horaIni,$horaFim,$status,$obs,$cor]);
    }
    echo json_encode(['success'=>true]);
}

function handleAgendaDelete() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); return; }
    global $tenant;
    $db = getDB();
    $db->prepare("DELETE FROM agendamentos WHERE id=? AND tenant_id=?")->execute([intval($_POST['id']??0), $tenant['id']]);
    echo json_encode(['success'=>true]);
}

function handleAgendaSendWhatsappApi() {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_role'])) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); return; }
    global $tenant;
    $db = getDB();
    $id = intval($_POST['id'] ?? 0);
    $tenantId = $tenant['id'];
    
    // Load appointment
    $stmt = $db->prepare("SELECT * FROM agendamentos WHERE id = ? AND tenant_id = ?");
    $stmt->execute([$id, $tenantId]);
    $appointment = $stmt->fetch();
    if (!$appointment) {
        echo json_encode(['success'=>false, 'error'=>'Agendamento não encontrado.']);
        return;
    }
    
    $phone = preg_replace('/[^0-9]/', '', $appointment['telefone'] ?? '');
    if (empty($phone) || strlen($phone) < 10) {
        echo json_encode(['success'=>false, 'error'=>'Este agendamento não possui um telefone celular válido.']);
        return;
    }
    if (strlen($phone) <= 11) {
        $phone = "55" . $phone;
    }
    
    // Fetch active automation template for 'agendamento_confirmado' or fallback
    $stAut = $db->prepare("
        SELECT message_template 
        FROM wpp_automations 
        WHERE tenant_id = ? AND trigger_event = 'agendamento_confirmado' AND is_active = true
        LIMIT 1
    ");
    $stAut->execute([$tenantId]);
    $templateRow = $stAut->fetch();
    $template = $templateRow ? $templateRow['message_template'] : null;
    
    if (!$template) {
        // Fallback standard template
        $template = "📅 *Agendamento Confirmado!*\n\nOlá, {cliente}!\n\nSeu agendamento foi realizado com sucesso em nosso portal online! 🚗\n\n📆 Data: *{data_agenda}*\n🕐 Horário: *{hora}*\n🚗 Veículo: {veiculo} ({placa})\n🔧 Serviço: {servico}\n\n📲 Confirme ou altere seu horário aqui:\n{link}\n\n_Aguardamos você!_\n_Equipe {oficina}_ 🔧";
    }
    
    // Generate secure link
    $token = md5($appointment['id'] . 'agenda_salt_9981' . $tenantId);
    $link = "https://" . strtolower($tenant['subdomain']) . ".tmatecnologia.com/confirmar-agendamento?id=" . $appointment['id'] . "&h=" . $token;
    
    // Replace placeholders
    $placeholders = [
        'cliente' => $appointment['cliente_nome'],
        'data_agenda' => date('d/m/Y', strtotime($appointment['data_agenda'])),
        'hora' => substr($appointment['hora_inicio'], 0, 5),
        'veiculo' => $appointment['veiculo'] ?: 'Não informado',
        'placa' => $appointment['placa'] ?: 'Não informada',
        'servico' => $appointment['servico'] ?: 'Geral',
        'oficina' => $tenant['name'],
        'link' => $link
    ];
    
    $msg = $template;
    foreach ($placeholders as $k => $v) {
        $msg = str_replace('{{' . $k . '}}', $v, $msg);
        $msg = str_replace('{' . $k . '}', $v, $msg);
    }
    
    // Send to Evolution API
    $instanceName = "tenant_" . $tenant['subdomain'];
    $evoUrl = "http://oficina_whatsapp:8080";
    $evoKey = "evo_oficina_token_8892";
    
    $payload = [
        "number" => $phone,
        "text" => $msg,
        "options" => [
            "delay" => 500,
            "presence" => "composing",
            "linkPreview" => false
        ]
    ];
    
    $ch = curl_init("$evoUrl/message/sendText/$instanceName");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "apikey: $evoKey"
        ],
        CURLOPT_TIMEOUT => 8
    ]);
    
    $res = curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    
    if ($info['http_code'] === 200 || $info['http_code'] === 201) {
        // Mark as sent
        $db->prepare("UPDATE agendamentos SET reminder_sent = true WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true]);
    } else {
        $resDec = json_decode($res, true);
        $errMsg = extractEvoError($resDec, $info['http_code']);
        echo json_encode(['success' => false, 'error' => $errMsg]);
    }
}

function renderAgendaPage($tenant) {
    ensureAgendaTable();
    $db = getDB();
    $tid = $tenant['id'];

    // Fetch clients for autocomplete
    $clientsAutocomplete = [];
    try {
        $stCl = $db->prepare("
            SELECT DISTINCT ON (c.cod_cli) 
                c.name as cliente_nome, 
                c.phone as cliente_telefone, 
                v.veiculo, 
                v.modelo, 
                v.placa
            FROM clientes c
            LEFT JOIN vendas v ON c.cod_cli = v.cod_cli AND c.tenant_id = v.tenant_id
            WHERE c.tenant_id = ?
            ORDER BY c.cod_cli, v.id DESC
        ");
        $stCl->execute([$tid]);
        $clientsAutocomplete = $stCl->fetchAll();
    } catch(Exception $e) {}

    // Fetch distinct service descriptions for autocomplete
    $servicesAutocomplete = [];
    try {
        $stSv = $db->prepare("
            SELECT DISTINCT descricao 
            FROM servicos_venda 
            WHERE tenant_id = ? AND descricao IS NOT NULL AND TRIM(descricao) != ''
            ORDER BY descricao ASC
        ");
        $stSv->execute([$tid]);
        $servicesAutocomplete = $stSv->fetchAll(PDO::FETCH_COLUMN);
    } catch(Exception $e) {}

    // KPIs de agendamentos (Semanal, Quinzenal, Mensal e por Status)
    $kpiAgSemana = 0;
    $kpiAgQuinzena = 0;
    $kpiAgMes = 0;
    $kpiAgPendente = 0;
    $kpiAgAgendados = 0;
    $kpiAgConfirmados = 0;
    try {
        $todayDt = new DateTime();
        
        // Semana (segunda a domingo desta semana)
        $stS = $db->prepare("SELECT COUNT(*) FROM agendamentos WHERE tenant_id=? AND data_agenda BETWEEN ? AND ? AND status != 'cancelado'");
        $startOfWeek = clone $todayDt;
        $startOfWeek->modify('monday this week');
        $endOfWeek = clone $startOfWeek;
        $endOfWeek->modify('+6 days');
        $stS->execute([$tid, $startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d')]);
        $kpiAgSemana = $stS->fetchColumn();

        // Quinzena (próximos 15 dias a partir de hoje)
        $stQ = $db->prepare("SELECT COUNT(*) FROM agendamentos WHERE tenant_id=? AND data_agenda BETWEEN ? AND ? AND status != 'cancelado'");
        $endOfQuinzena = clone $todayDt;
        $endOfQuinzena->modify('+14 days');
        $stQ->execute([$tid, $todayDt->format('Y-m-d'), $endOfQuinzena->format('Y-m-d')]);
        $kpiAgQuinzena = $stQ->fetchColumn();

        // Mês (primeiro ao último dia deste mês)
        $stM = $db->prepare("SELECT COUNT(*) FROM agendamentos WHERE tenant_id=? AND data_agenda BETWEEN ? AND ? AND status != 'cancelado'");
        $startOfMonth = clone $todayDt;
        $startOfMonth->modify('first day of this month');
        $endOfMonth = clone $todayDt;
        $endOfMonth->modify('last day of this month');
        $stM->execute([$tid, $startOfMonth->format('Y-m-d'), $endOfMonth->format('Y-m-d')]);
        $kpiAgMes = $stM->fetchColumn();

        // Status: Pendente (Aguardando Confirmação)
        $stPend = $db->prepare("SELECT COUNT(*) FROM agendamentos WHERE tenant_id=? AND status = 'pendente'");
        $stPend->execute([$tid]);
        $kpiAgPendente = $stPend->fetchColumn();

        // Status: Agendado
        $stAgen = $db->prepare("SELECT COUNT(*) FROM agendamentos WHERE tenant_id=? AND status = 'agendado'");
        $stAgen->execute([$tid]);
        $kpiAgAgendados = $stAgen->fetchColumn();

        // Status: Confirmado
        $stConf = $db->prepare("SELECT COUNT(*) FROM agendamentos WHERE tenant_id=? AND status = 'confirmado'");
        $stConf->execute([$tid]);
        $kpiAgConfirmados = $stConf->fetchColumn();
    } catch(Exception $e) {}

    $view = $_GET['view'] ?? 'semana'; // 'semana' or 'mes'
    $weekOffset = intval($_GET['w'] ?? 0);
    $monthOffset = intval($_GET['mo'] ?? 0);

    $meses = ['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
    $diasSemana = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];

    if ($view === 'mes') {
        $selectedMonth = new DateTime();
        $selectedMonth->modify('first day of this month');
        if ($monthOffset !== 0) {
            $selectedMonth->modify("$monthOffset month");
        }
        
        $startOfCalendar = clone $selectedMonth;
        $startOfCalendar->modify('monday this week');
        
        $endOfMonth = clone $selectedMonth;
        $endOfMonth->modify('last day of this month');
        $endOfCalendar = clone $endOfMonth;
        $endOfCalendar->modify('sunday this week');

        $stmt = $db->prepare("SELECT * FROM agendamentos WHERE tenant_id=? AND data_agenda BETWEEN ? AND ? ORDER BY data_agenda ASC, hora_inicio ASC");
        $stmt->execute([$tid, $startOfCalendar->format('Y-m-d'), $endOfCalendar->format('Y-m-d')]);
        $agendamentos = $stmt->fetchAll();
        
        // Organizar por dia
        $porDia = [];
        $curr = clone $startOfCalendar;
        while ($curr <= $endOfCalendar) {
            $porDia[$curr->format('Y-m-d')] = [];
            $curr->modify('+1 day');
        }
        foreach ($agendamentos as $ag) {
            $porDia[$ag['data_agenda']][] = $ag;
        }
    } else {
        $monday = new DateTime();
        $monday->modify('monday this week');
        if ($weekOffset !== 0) $monday->modify("$weekOffset week");
        $sunday = clone $monday;
        $sunday->modify('+6 days');

        $stmt = $db->prepare("SELECT * FROM agendamentos WHERE tenant_id=? AND data_agenda BETWEEN ? AND ? ORDER BY data_agenda ASC, hora_inicio ASC");
        $stmt->execute([$tid, $monday->format('Y-m-d'), $sunday->format('Y-m-d')]);
        $agendamentos = $stmt->fetchAll();

        // Organizar por dia
        $porDia = [];
        for ($d = 0; $d < 7; $d++) {
            $dt = clone $monday;
            $dt->modify("+$d days");
            $porDia[$dt->format('Y-m-d')] = [];
        }
        foreach ($agendamentos as $ag) {
            $porDia[$ag['data_agenda']][] = $ag;
        }
    }

    // Próximos agendamentos (lista lateral)
    $proximos = $db->prepare("SELECT * FROM agendamentos WHERE tenant_id=? AND data_agenda >= CURRENT_DATE ORDER BY data_agenda, hora_inicio LIMIT 10");
    $proximos->execute([$tid]);
    $proximos = $proximos->fetchAll();

    $statusColors = ['pendente'=>'#eab308','agendado'=>'#3b82f6','confirmado'=>'#10b981','em_andamento'=>'#f59e0b','concluido'=>'#34d399','cancelado'=>'#ef4444'];
    $statusLabels = ['pendente'=>'Pendente','agendado'=>'Agendado','confirmado'=>'Confirmado','em_andamento'=>'Em Andamento','concluido'=>'Concluído','cancelado'=>'Cancelado'];
    ?>
<style>
.agenda-layout{display:grid;grid-template-columns:1fr 280px;gap:20px;align-items:flex-start;}
.agenda-toolbar{display:flex;align-items:center;gap:16px;margin-bottom:20px;flex-wrap:wrap;}
.agenda-nav-btn{padding:8px 14px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:10px;color:#e2e8f0;cursor:pointer;font-family:inherit;font-size:13px;transition:all .15s;text-decoration:none;}
.agenda-nav-btn:hover{background:rgba(255,255,255,.1);}
.agenda-month{font-size:18px;font-weight:800;color:#f8fafc;min-width:200px;text-align:center;}
.btn-new-agenda{padding:10px 20px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:none;border-radius:10px;color:#fff;font-family:inherit;font-size:13px;font-weight:700;cursor:pointer;margin-left:auto;}
/* Semana */
.week-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:8px;}
.day-col{background:rgba(15,23,42,.7);border:1px solid rgba(255,255,255,.07);border-radius:12px;min-height:400px;display:flex;flex-direction:column;}
.day-header{padding:12px 10px 8px;text-align:center;border-bottom:1px solid rgba(255,255,255,.06);}
.day-name{font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.5px;}
.day-num{font-size:20px;font-weight:800;color:#e2e8f0;line-height:1.2;}
.day-col.today .day-num{color:#3b82f6;}
.day-col.today{border-color:rgba(59,130,246,.3);background:rgba(59,130,246,.04);}
.day-events{padding:8px;flex:1;display:flex;flex-direction:column;gap:6px;}
.event-chip{border-radius:8px;padding:8px 10px;cursor:pointer;transition:all .15s;border-left:3px solid;}
.event-chip:hover{filter:brightness(1.1);transform:translateY(-1px);}
.event-chip-time{font-size:10px;font-weight:700;color:rgba(255,255,255,.7);margin-bottom:3px;}
.event-chip-name{font-size:12px;font-weight:700;color:#f1f5f9;line-height:1.3;}
.event-chip-service{font-size:11px;color:rgba(255,255,255,.6);}
.btn-add-day{width:100%;background:none;border:none;color:#475569;font-size:11px;cursor:pointer;padding:6px;text-align:center;transition:all .15s;margin-top:auto;}
.btn-add-day:hover{color:#60a5fa;}
/* Sidebar lista */
.agenda-sidebar .card{margin-bottom:0;}
.upcoming-list{display:flex;flex-direction:column;gap:10px;margin-top:0;}
.upcoming-item{background:rgba(22,33,62,.7);border:1px solid rgba(255,255,255,.07);border-radius:10px;padding:12px 14px;cursor:pointer;transition:all .15s;border-left:3px solid;}
.upcoming-item:hover{background:rgba(30,45,80,.8);transform:translateX(2px);}
.upcoming-date{font-size:11px;font-weight:700;color:#64748b;margin-bottom:4px;}
.upcoming-name{font-size:13px;font-weight:700;color:#e2e8f0;}
.upcoming-info{font-size:11px;color:#64748b;margin-top:2px;}
/* Modal */
.modal-agenda{display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:500;align-items:center;justify-content:center;}
.modal-agenda.open{display:flex;}
.modal-agenda-box{background:#0f172a;border:1px solid rgba(255,255,255,.1);border-radius:20px;padding:32px;width:100%;max-width:560px;max-height:90vh;overflow-y:auto;}
.ag-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
.ag-form-group{display:flex;flex-direction:column;gap:6px;}
.ag-form-group.full{grid-column:1/-1;}
.ag-form-group label{font-size:11px;font-weight:600;color:#94a3b8;text-transform:uppercase;letter-spacing:.4px;}
.ag-form-group input,.ag-form-group select,.ag-form-group textarea{background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:10px;color:#e2e8f0;font-family:inherit;font-size:13px;padding:10px 12px;outline:none;transition:all .2s;width:100%;}
.ag-form-group input:focus,.ag-form-group select:focus{border-color:#3b82f6;background:rgba(59,130,246,.07);}
.ag-form-group select option{background:#1e293b;}
.status-pills{display:flex;gap:8px;flex-wrap:wrap;}
.status-pill{padding:5px 12px;border-radius:20px;font-size:11px;font-weight:700;cursor:pointer;border:2px solid transparent;transition:all .15s;opacity:.5;}
.status-pill.active{opacity:1;border-color:#fff;}

/* Hour slots */
.hour-slot{display:flex;justify-content:between;align-items:center;padding:6px 8px;border-bottom:1px solid rgba(255,255,255,0.03);font-size:11px;color:rgba(255,255,255,0.2);cursor:pointer;border-radius:4px;transition:all 0.12s;user-select:none;}
.hour-slot:hover{background:rgba(255,255,255,0.03);color:#60a5fa;}
.hour-label{font-family:monospace;flex:1;}
.hour-add{opacity:0;transition:opacity 0.12s;}
.hour-slot:hover .hour-add{opacity:1;}
</style>

<div style="background:rgba(59,130,246,0.06);border:1px solid rgba(59,130,246,0.15);border-radius:12px;padding:12px 16px;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;width:100%;box-sizing:border-box;">
    <div style="display:flex;align-items:center;gap:8px;">
        <span style="font-size:18px;">🔗</span>
        <div style="font-size:13px;color:var(--text);">
            <strong>Link de Agendamento Online:</strong> 
            <span style="color:#60a5fa;font-family:monospace;margin-left:4px;"><?= getPublicBookingUrl($tenant) ?></span>
        </div>
    </div>
    <button onclick="navigator.clipboard.writeText('<?= getPublicBookingUrl($tenant) ?>'); alert('Link copiado!');" style="padding:6px 14px;background:#3b82f6;border:none;border-radius:8px;color:#fff;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;">Copiar Link</button>
</div>

<div class="agenda-toolbar">
    <!-- View Switcher -->
    <div style="display:flex;gap:4px;background:rgba(255,255,255,.05);padding:3px;border-radius:10px;border:1px solid rgba(255,255,255,.1);margin-right:12px;">
        <a href="/?page=agenda&view=semana" class="agenda-nav-btn" style="border:none;border-radius:8px;padding:6px 14px;background:<?= $view === 'semana' ? '#3b82f6' : 'transparent' ?>;color:<?= $view === 'semana' ? '#fff' : '#94a3b8' ?>;font-weight:700;text-decoration:none;font-size:12px;">Semana</a>
        <a href="/?page=agenda&view=mes" class="agenda-nav-btn" style="border:none;border-radius:8px;padding:6px 14px;background:<?= $view === 'mes' ? '#3b82f6' : 'transparent' ?>;color:<?= $view === 'mes' ? '#fff' : '#94a3b8' ?>;font-weight:700;text-decoration:none;font-size:12px;">Mês</a>
    </div>

    <?php if ($view === 'mes'): ?>
        <a href="/?page=agenda&view=mes&mo=<?= $monthOffset-1 ?>" class="agenda-nav-btn">‹ Anterior</a>
        <div class="agenda-month">
            <?= $meses[(int)$selectedMonth->format('n')-1] ?> de <?= $selectedMonth->format('Y') ?>
        </div>
        <a href="/?page=agenda&view=mes&mo=<?= $monthOffset+1 ?>" class="agenda-nav-btn">Próxima ›</a>
        <?php if ($monthOffset !== 0): ?>
        <a href="/?page=agenda&view=mes" class="agenda-nav-btn" style="color:#60a5fa;">Hoje</a>
        <?php endif; ?>
    <?php else: ?>
        <a href="/?page=agenda&view=semana&w=<?= $weekOffset-1 ?>" class="agenda-nav-btn">‹ Anterior</a>
        <div class="agenda-month">
            <?= $monday->format('d') ?> — <?= $sunday->format('d') ?> de <?= $meses[(int)$sunday->format('n')-1] ?> <?= $sunday->format('Y') ?>
        </div>
        <a href="/?page=agenda&view=semana&w=<?= $weekOffset+1 ?>" class="agenda-nav-btn">Próxima ›</a>
        <?php if ($weekOffset !== 0): ?>
        <a href="/?page=agenda&view=semana" class="agenda-nav-btn" style="color:#60a5fa;">Hoje</a>
        <?php endif; ?>
    <?php endif; ?>

    <button class="btn-new-agenda" onclick="openAgendaModal()">+ Novo Agendamento</button>
</div>

<!-- Agenda KPIs Row -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:20px;">
    <div class="card" style="padding:16px;display:flex;align-items:center;gap:14px;border-left:4px solid #3b82f6;">
        <div style="font-size:24px;">📅</div>
        <div>
            <div style="font-size:20px;font-weight:800;color:#3b82f6;"><?= $kpiAgSemana ?></div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;margin-top:2px;">Agendamentos Semana</div>
        </div>
    </div>
    <div class="card" style="padding:16px;display:flex;align-items:center;gap:14px;border-left:4px solid #8b5cf6;">
        <div style="font-size:24px;">📆</div>
        <div>
            <div style="font-size:20px;font-weight:800;color:#8b5cf6;"><?= $kpiAgQuinzena ?></div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;margin-top:2px;">Agendamentos Quinzena</div>
        </div>
    </div>
    <div class="card" style="padding:16px;display:flex;align-items:center;gap:14px;border-left:4px solid #10b981;">
        <div style="font-size:24px;">🗓️</div>
        <div>
            <div style="font-size:20px;font-weight:800;color:#10b981;"><?= $kpiAgMes ?></div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;margin-top:2px;">Agendamentos Mês</div>
        </div>
    </div>
    <div class="card" style="padding:16px;display:flex;align-items:center;gap:14px;border-left:4px solid #eab308;">
        <div style="font-size:24px;">⏳</div>
        <div>
            <div style="font-size:20px;font-weight:800;color:#eab308;"><?= $kpiAgPendente ?></div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;margin-top:2px;">Aguardando Confirmação</div>
        </div>
    </div>
    <div class="card" style="padding:16px;display:flex;align-items:center;gap:14px;border-left:4px solid #3b82f6;">
        <div style="font-size:24px;">🔵</div>
        <div>
            <div style="font-size:20px;font-weight:800;color:#3b82f6;"><?= $kpiAgAgendados ?></div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;margin-top:2px;">Agendados</div>
        </div>
    </div>
    <div class="card" style="padding:16px;display:flex;align-items:center;gap:14px;border-left:4px solid #10b981;">
        <div style="font-size:24px;">🟢</div>
        <div>
            <div style="font-size:20px;font-weight:800;color:#10b981;"><?= $kpiAgConfirmados ?></div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;margin-top:2px;">Confirmados</div>
        </div>
    </div>
</div>

<div class="agenda-layout">
    <!-- Calendário -->
    <div style="flex:1;min-width:0;">
        <?php if ($view === 'mes'): ?>
        <!-- Modo Mensal -->
        <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:4px;background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.05);border-radius:12px;padding:8px;">
            <!-- Dias da semana -->
            <?php foreach (['Seg','Ter','Qua','Qui','Sex','Sáb','Dom'] as $wd): ?>
            <div style="text-align:center;padding:8px;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.5px;"><?= $wd ?></div>
            <?php endforeach; ?>
            
            <?php
            $today = date('Y-m-d');
            foreach ($porDia as $data => $eventos):
                $dt = new DateTime($data);
                $isToday = $data === $today;
                $isCurrentMonth = $dt->format('Y-m') === $selectedMonth->format('Y-m');
            ?>
            <div style="min-height:100px;background:<?= $isToday ? 'rgba(59,130,246,.04)' : 'rgba(15,23,42,.3)' ?>;border:1px solid <?= $isToday ? 'rgba(59,130,246,.3)' : 'rgba(255,255,255,.05)' ?>;border-radius:8px;padding:6px;display:flex;flex-direction:column;opacity:<?= $isCurrentMonth ? '1' : '0.4' ?>;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                    <span style="font-size:12px;font-weight:700;color:<?= $isToday ? '#3b82f6' : '#e2e8f0' ?>;"><?= $dt->format('d') ?></span>
                    <button onclick="openAgendaModal('<?= $data ?>')" style="background:none;border:none;color:#64748b;font-size:10px;cursor:pointer;padding:0;">＋</button>
                </div>
                <div style="display:flex;flex-direction:column;gap:3px;overflow-y:auto;max-height:80px;flex:1;">
                    <?php foreach ($eventos as $ev):
                        $sc = $statusColors[$ev['status']] ?? '#3b82f6';
                    ?>
                    <div class="event-chip" style="background:<?= $sc ?>18;border-color:<?= $sc ?>;padding:4px 8px;border-radius:6px;margin-bottom:2px;" onclick="editAgenda(<?= htmlspecialchars(json_encode($ev)) ?>)" title="Cliente: <?= htmlspecialchars($ev['cliente_nome']) ?>&#10;Veículo: <?= htmlspecialchars($ev['veiculo']) ?>&#10;Placa: <?= htmlspecialchars($ev['placa']) ?>&#10;Serviço: <?= htmlspecialchars($ev['servico']) ?>">
                        <div style="font-size:9px;font-weight:700;color:#f1f5f9;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            <?= substr($ev['hora_inicio'],0,5) ?> - <?= htmlspecialchars($ev['cliente_nome']) ?>
                        </div>
                        <?php if ($ev['veiculo'] || $ev['placa']): ?>
                        <div style="font-size:9px;color:rgba(255,255,255,0.4);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            🚗 <?= htmlspecialchars(trim(($ev['veiculo']??'') . ' ' . ($ev['placa']??''))) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php else: ?>
        <!-- Modo Semanal -->
        <div class="week-grid">
            <?php
            $today = date('Y-m-d');
            foreach ($porDia as $data => $eventos):
                $dt = new DateTime($data);
                $isToday = $data === $today;
            ?>
            <div class="day-col <?= $isToday ? 'today' : '' ?>">
                <div class="day-header">
                    <div class="day-name"><?= $diasSemana[(int)$dt->format('w')] ?></div>
                    <div class="day-num"><?= $dt->format('d') ?></div>
                </div>
                <div class="day-events">
                    <?php
                    $hoursRange = ['08', '09', '10', '11', '12', '13', '14', '15', '16', '17', '18'];
                    $groupedEvents = [];
                    $outsideBefore = [];
                    $outsideAfter = [];
                    
                    foreach ($eventos as $ev) {
                        $h = substr($ev['hora_inicio'] ?? '', 0, 2);
                        if (in_array($h, $hoursRange)) {
                            $groupedEvents[$h][] = $ev;
                        } else {
                            if (intval($h) < 8) {
                                $outsideBefore[] = $ev;
                            } else {
                                $outsideAfter[] = $ev;
                            }
                        }
                    }
                    
                    // Render before 08:00
                    foreach ($outsideBefore as $ev) {
                        $sc = $statusColors[$ev['status']] ?? '#3b82f6';
                        ?>
                        <div class="event-chip" style="background:<?= $sc ?>18;border-color:<?= $sc ?>;margin-bottom:4px;" onclick="editAgenda(<?= htmlspecialchars(json_encode($ev)) ?>)">
                            <div class="event-chip-time"><?= substr($ev['hora_inicio'],0,5) ?><?= $ev['hora_fim'] ? ' – '.substr($ev['hora_fim'],0,5) : '' ?></div>
                            <div class="event-chip-name" style="word-break:break-all;"><?= htmlspecialchars($ev['cliente_nome']) ?></div>
                            <?php if ($ev['veiculo'] || $ev['placa']): ?>
                            <div style="font-size:10px;color:rgba(255,255,255,0.4);margin:2px 0;">
                                🚗 <?= htmlspecialchars(trim(($ev['veiculo']??'') . ' ' . ($ev['placa']??''))) ?>
                            </div>
                            <?php endif; ?>
                            <?php if ($ev['servico']): ?>
                            <div class="event-chip-service" style="font-weight:600;margin-top:2px;">🔧 <?= htmlspecialchars($ev['servico']) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php
                    }
                    
                    // Render standard hours
                    foreach ($hoursRange as $h) {
                        $hourLabel = $h . ':00';
                        if (!empty($groupedEvents[$h])) {
                            foreach ($groupedEvents[$h] as $ev) {
                                $sc = $statusColors[$ev['status']] ?? '#3b82f6';
                                ?>
                                <div class="event-chip" style="background:<?= $sc ?>18;border-color:<?= $sc ?>;margin-bottom:4px;" onclick="editAgenda(<?= htmlspecialchars(json_encode($ev)) ?>)">
                                    <div class="event-chip-time"><?= substr($ev['hora_inicio'],0,5) ?><?= $ev['hora_fim'] ? ' – '.substr($ev['hora_fim'],0,5) : '' ?></div>
                                    <div class="event-chip-name" style="word-break:break-all;"><?= htmlspecialchars($ev['cliente_nome']) ?></div>
                                    <?php if ($ev['veiculo'] || $ev['placa']): ?>
                                    <div style="font-size:10px;color:rgba(255,255,255,0.4);margin:2px 0;">
                                        🚗 <?= htmlspecialchars(trim(($ev['veiculo']??'') . ' ' . ($ev['placa']??''))) ?>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($ev['servico']): ?>
                                    <div class="event-chip-service" style="font-weight:600;margin-top:2px;">🔧 <?= htmlspecialchars($ev['servico']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <?php
                            }
                        } else {
                            ?>
                            <div class="hour-slot" onclick="openAgendaModal('<?= $data ?>', '<?= $hourLabel ?>')">
                                <span class="hour-label"><?= $hourLabel ?></span>
                                <span class="hour-add">＋</span>
                            </div>
                            <?php
                        }
                    }
                    
                    // Render after 18:00
                    foreach ($outsideAfter as $ev) {
                        $sc = $statusColors[$ev['status']] ?? '#3b82f6';
                        ?>
                        <div class="event-chip" style="background:<?= $sc ?>18;border-color:<?= $sc ?>;margin-bottom:4px;" onclick="editAgenda(<?= htmlspecialchars(json_encode($ev)) ?>)">
                            <div class="event-chip-time"><?= substr($ev['hora_inicio'],0,5) ?><?= $ev['hora_fim'] ? ' – '.substr($ev['hora_fim'],0,5) : '' ?></div>
                            <div class="event-chip-name" style="word-break:break-all;"><?= htmlspecialchars($ev['cliente_nome']) ?></div>
                            <?php if ($ev['veiculo'] || $ev['placa']): ?>
                            <div style="font-size:10px;color:rgba(255,255,255,0.4);margin:2px 0;">
                                🚗 <?= htmlspecialchars(trim(($ev['veiculo']??'') . ' ' . ($ev['placa']??''))) ?>
                            </div>
                            <?php endif; ?>
                            <?php if ($ev['servico']): ?>
                            <div class="event-chip-service" style="font-weight:600;margin-top:2px;">🔧 <?= htmlspecialchars($ev['servico']) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php
                    }
                    ?>
                </div>
                <button class="btn-add-day" onclick="openAgendaModal('<?= $data ?>')">+ adicionar</button>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Sidebar: próximos -->
    <div class="agenda-sidebar">
        <div class="card" style="padding:20px;">
            <div class="card-header" style="margin-bottom:16px;">
                <div class="card-title">📋 Próximos</div>
            </div>
            <?php if (empty($proximos)): ?>
            <p style="color:#64748b;font-size:13px;text-align:center;padding:20px 0;">Nenhum agendamento.</p>
            <?php else: ?>
            <div class="upcoming-list">
            <?php foreach ($proximos as $p):
                $sc = $statusColors[$p['status']] ?? '#3b82f6';
                $sl = $statusLabels[$p['status']] ?? '';
                $dtP = new DateTime($p['data_agenda']);
                $vDesc = trim($p['veiculo'] ?? '');
                if ($vDesc === '-' || $vDesc === '—') $vDesc = '';
            ?>
            <div class="upcoming-item" style="border-color:<?= $sc ?>; display:flex; justify-content:space-between; align-items:center;" onclick="editAgenda(<?= htmlspecialchars(json_encode($p)) ?>)">
                <div style="flex:1; min-width:0;">
                    <div class="upcoming-date"><?= $dtP->format('d/m/Y') ?> às <?= substr($p['hora_inicio'],0,5) ?> · <span style="color:<?= $sc ?>"><?= $sl ?></span></div>
                    <div class="upcoming-name" style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= htmlspecialchars($p['cliente_nome']) ?></div>
                    <div class="upcoming-info" style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">🚗 <?= htmlspecialchars($vDesc ?: '—') ?> &nbsp;|&nbsp; <?= htmlspecialchars($p['placa'] ?: '—') ?></div>
                </div>
                <button onclick="event.stopPropagation(); directSendWhatsapp(<?= $p['id'] ?>)" title="Enviar WhatsApp de Confirmação" style="background:#10b981; border:none; border-radius:8px; width:34px; height:34px; display:flex; align-items:center; justify-content:center; color:#fff; cursor:pointer; font-size:16px; margin-left:8px; transition:all 0.15s; flex-shrink:0;" onmouseover="this.style.background='#059669'" onmouseout="this.style.background='#10b981'">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946C.06 5.348 5.397.01 12.008.01c3.202.001 6.212 1.246 8.477 3.514 2.266 2.268 3.507 5.28 3.505 8.484-.004 6.657-5.34 11.997-11.953 11.997-2.005-.001-3.973-.502-5.724-1.455L0 24zm6.09-3.978c1.616.96 3.197 1.485 4.85 1.487 5.432.003 9.854-4.416 9.857-9.845.002-2.63-1.02-5.102-2.88-6.964a9.782 9.782 0 00-6.964-2.879c-5.43 0-9.852 4.417-9.855 9.847-.001 1.761.472 3.477 1.395 5.015l-.999 3.647 3.753-.984zm11.087-7.425c-.29-.145-1.72-.848-1.986-.944-.266-.096-.46-.145-.652.145-.19.29-.738.944-.905 1.134-.167.19-.332.213-.622.068-.29-.145-1.228-.453-2.338-1.444-.864-.771-1.448-1.723-1.617-2.013-.169-.29-.018-.447.127-.591.131-.13.29-.338.436-.507.145-.17.193-.29.29-.483.097-.19.048-.362-.024-.507-.072-.145-.652-1.57-.894-2.148-.235-.572-.476-.494-.652-.503-.169-.009-.362-.01-.556-.01-.193 0-.507.072-.772.362-.266.29-1.014.99-1.014 2.415 0 1.425 1.038 2.802 1.182 2.996.145.195 2.043 3.12 4.949 4.377.691.3 1.232.478 1.653.612.695.22 1.328.19 1.828.115.556-.083 1.72-.701 1.962-1.378.24-.678.24-1.257.17-1.378-.07-.122-.266-.195-.556-.34z"/></svg>
                </button>
            </div>
            <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- MODAL AGENDAMENTO -->
<div class="modal-agenda" id="modalAgenda">
    <div class="modal-agenda-box">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;">
            <div style="font-size:18px;font-weight:800;color:#f8fafc;" id="modalAgendaTitle">📅 Novo Agendamento</div>
            <button onclick="document.getElementById('modalAgenda').classList.remove('open')" style="background:none;border:none;color:#64748b;font-size:20px;cursor:pointer;">✕</button>
        </div>
        <form id="agendaForm">
            <input type="hidden" id="agId" name="id" value="">
            <div class="ag-form-grid">
                <div class="ag-form-group full">
                    <label>Cliente *</label>
                    <input type="text" name="cliente_nome" id="agCliente" placeholder="Nome do cliente" list="clientsList" required style="text-transform: uppercase;" oninput="this.value = this.value.toUpperCase()">
                    <datalist id="clientsList">
                        <?php foreach ($clientsAutocomplete as $cl): 
                            $vName = formatVehicleName($cl['veiculo'], $cl['modelo']);
                        ?>
                        <option value="<?= htmlspecialchars($cl['cliente_nome']) ?>" 
                                data-phone="<?= htmlspecialchars($cl['cliente_telefone'] ?? '') ?>" 
                                data-vehicle="<?= htmlspecialchars($vName) ?>" 
                                data-plate="<?= htmlspecialchars($cl['placa'] ?? '') ?>">
                        </option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="ag-form-group">
                    <label>Telefone</label>
                    <input type="text" name="telefone" id="agTelefone" placeholder="(99) 99999-9999">
                </div>
                <div class="ag-form-group">
                    <label>Veículo</label>
                    <input type="text" name="veiculo" id="agVeiculo" placeholder="Ex: Siena Fire">
                </div>
                <div class="ag-form-group">
                    <label>Placa</label>
                    <input type="text" name="placa" id="agPlaca" placeholder="ABC1D23">
                </div>
                <div class="ag-form-group full">
                    <label>Serviço</label>
                    <input type="text" name="servico" id="agServico" placeholder="Revisão, troca de óleo, alinhamento..." list="servicesList">
                    <datalist id="servicesList">
                        <?php foreach ($servicesAutocomplete as $sv): ?>
                        <option value="<?= htmlspecialchars($sv) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="ag-form-group">
                    <label>Data *</label>
                    <input type="date" name="data_agenda" id="agData" required>
                </div>
                <div class="ag-form-group">
                    <label>Horário início *</label>
                    <input type="time" name="hora_inicio" id="agHoraIni" required>
                </div>
                <div class="ag-form-group">
                    <label>Horário fim</label>
                    <input type="time" name="hora_fim" id="agHoraFim">
                </div>
                <div class="ag-form-group">
                    <label>Status</label>
                    <select name="status" id="agStatus">
                        <option value="pendente">Pendente</option>
                        <option value="agendado">Agendado</option>
                        <option value="confirmado">Confirmado</option>
                        <option value="em_andamento">Em Andamento</option>
                        <option value="concluido">Concluído</option>
                        <option value="cancelado">Cancelado</option>
                    </select>
                </div>
                <div class="ag-form-group">
                    <label>Cor</label>
                    <select name="cor" id="agCor">
                        <option value="#3b82f6">🔵 Azul</option>
                        <option value="#10b981">🟢 Verde</option>
                        <option value="#f59e0b">🟡 Amarelo</option>
                        <option value="#ef4444">🔴 Vermelho</option>
                        <option value="#8b5cf6">🟣 Roxo</option>
                        <option value="#06b6d4">🩵 Ciano</option>
                        <option value="#ec4899">🩷 Rosa</option>
                    </select>
                </div>
                <div class="ag-form-group full">
                    <label>Observação</label>
                    <textarea name="obs" id="agObs" rows="2" placeholder="Informações adicionais..."></textarea>
                </div>
            </div>
            <div style="display:flex;gap:12px;margin-top:24px;flex-wrap:wrap;">
                <button type="button" id="agDeleteBtn" onclick="deleteAgenda()" style="display:none;padding:12px 16px;background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);border-radius:10px;color:#fca5a5;cursor:pointer;font-family:inherit;">🗑️ Excluir</button>
                <button type="button" id="agWppBtn" onclick="sendWhatsappFromModal()" style="display:none;padding:12px 16px;background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);border-radius:10px;color:#a7f3d0;cursor:pointer;font-family:inherit;font-weight:700;display:flex;align-items:center;gap:6px;">📲 Enviar WhatsApp</button>
                <div style="flex:1;display:flex;gap:12px;justify-content:flex-end;min-width:200px;">
                    <button type="button" onclick="document.getElementById('modalAgenda').classList.remove('open')" style="padding:12px 20px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);border-radius:10px;color:#94a3b8;font-family:inherit;cursor:pointer;">Cancelar</button>
                    <button type="button" onclick="saveAgenda()" style="padding:12px 24px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:none;border-radius:10px;color:#fff;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;">Salvar</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function openAgendaModal(data, hora) {
    document.getElementById('agendaForm').reset();
    document.getElementById('agId').value = '';
    document.getElementById('agDeleteBtn').style.display = 'none';
    document.getElementById('agWppBtn').style.display = 'none';
    document.getElementById('modalAgendaTitle').textContent = '📅 Novo Agendamento';
    if (data) document.getElementById('agData').value = data;
    if (hora) document.getElementById('agHoraIni').value = hora;
    document.getElementById('modalAgenda').classList.add('open');
}
function editAgenda(ev) {
    document.getElementById('agId').value        = ev.id;
    document.getElementById('agCliente').value   = ev.cliente_nome || '';
    document.getElementById('agTelefone').value  = ev.telefone || '';
    document.getElementById('agVeiculo').value   = ev.veiculo || '';
    document.getElementById('agPlaca').value     = ev.placa || '';
    document.getElementById('agServico').value   = ev.servico || '';
    document.getElementById('agData').value      = ev.data_agenda || '';
    document.getElementById('agHoraIni').value   = (ev.hora_inicio || '').substring(0,5);
    document.getElementById('agHoraFim').value   = (ev.hora_fim || '').substring(0,5);
    document.getElementById('agStatus').value    = ev.status || 'agendado';
    document.getElementById('agCor').value       = ev.cor || '#3b82f6';
    document.getElementById('agObs').value       = ev.obs || '';
    document.getElementById('agDeleteBtn').style.display = '';
    document.getElementById('agWppBtn').style.display = 'inline-flex';
    document.getElementById('modalAgendaTitle').textContent = '✏️ Editar Agendamento';
    document.getElementById('modalAgenda').classList.add('open');
}
function saveAgenda() {
    var form = document.getElementById('agendaForm');
    var fd = new FormData(form);
    fetch('/api/agenda/save', {method:'POST', body:fd})
        .then(r=>r.json())
        .then(function(d){ if(d.success) location.reload(); else alert(d.error||'Erro'); });
}
function deleteAgenda() {
    if (!confirm('Excluir este agendamento?')) return;
    var fd = new FormData();
    fd.append('id', document.getElementById('agId').value);
    fetch('/api/agenda/delete', {method:'POST', body:fd})
        .then(r=>r.json())
        .then(function(d){ if(d.success) location.reload(); });
}
function directSendWhatsapp(id) {
    if (!confirm('Enviar mensagem de agendamento por WhatsApp para o cliente?')) return;
    var fd = new FormData();
    fd.append('id', id);
    fetch('/api/agenda/send-whatsapp', {method:'POST', body:fd})
        .then(r=>r.json())
        .then(function(d){ 
            if(d.success) alert('WhatsApp enviado com sucesso!'); 
            else alert(d.error || 'Erro ao enviar WhatsApp'); 
        });
}
function sendWhatsappFromModal() {
    var id = document.getElementById('agId').value;
    if (!id) return;
    directSendWhatsapp(id);
}
document.getElementById('agCliente').addEventListener('input', function(e) {
    const val = this.value;
    const options = document.querySelectorAll('#clientsList option');
    for (const opt of options) {
        if (opt.value === val) {
            const phone = opt.getAttribute('data-phone') || '';
            const vehicle = opt.getAttribute('data-vehicle') || '';
            const plate = opt.getAttribute('data-plate') || '';
            
            if (phone) document.getElementById('agTelefone').value = phone;
            if (vehicle) document.getElementById('agVeiculo').value = vehicle;
            if (plate) document.getElementById('agPlaca').value = plate;
            break;
        }
    }
});
document.getElementById('modalAgenda').addEventListener('click',function(e){ if(e.target===this) this.classList.remove('open'); });
</script>


<?php
}
