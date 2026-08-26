<?php
// cron_send_reminders.php
// Run this script daily via crontab or API to dispatch confirmation reminders.

define('DB_HOST', 'oficina_db');
define('DB_PORT', '5432');
define('DB_NAME', 'oficina_saas');
define('DB_USER', 'postgres');
define('DB_PASS', 'pg_oficina_secure_9238');

try {
    $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
    $db = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    // Select active reminder automations
    $stAut = $db->query("
        SELECT wa.tenant_id, wa.message_template, wa.trigger_days, wa.trigger_event, t.name as oficina_nome, t.subdomain
        FROM wpp_automations wa
        JOIN tenants t ON t.id = wa.tenant_id
        WHERE wa.trigger_event IN ('retorno_agendado', 'agendamento_confirmado') AND wa.is_active = true
    ");
    $automations = $stAut->fetchAll();
    
    echo "Found " . count($automations) . " active reminder automations.\n";
    
    foreach ($automations as $row) {
        $tenantId = $row['tenant_id'];
        $triggerEvent = $row['trigger_event'];
        $daysBefore = intval($row['trigger_days'] ?: 1);
        $targetDate = date('Y-m-d', strtotime('+' . $daysBefore . ' days'));
        
        echo "Processing tenant ID $tenantId ({$row['oficina_nome']}) for trigger '$triggerEvent' and date $targetDate ($daysBefore days before)...\n";
        
        // Define check column based on trigger type
        $sentColumn = ($triggerEvent === 'agendamento_confirmado') ? 'reminder_sent' : 'retorno_sent';
        
        // Find matching appointments
        $stmtAg = $db->prepare("
            SELECT id, cliente_nome, telefone, veiculo, placa, servico, hora_inicio 
            FROM agendamentos 
            WHERE tenant_id = ? 
              AND data_agenda = ? 
              AND status IN ('agendado', 'pendente')
              AND $sentColumn = false
              AND telefone IS NOT NULL 
              AND TRIM(telefone) != ''
        ");
        $stmtAg->execute([$tenantId, $targetDate]);
        $appointments = $stmtAg->fetchAll();
        
        echo "Found " . count($appointments) . " appointments needing reminders for '$triggerEvent'.\n";
        
        foreach ($appointments as $appointment) {
            $phone = preg_replace('/[^0-9]/', '', $appointment['telefone']);
            if (strlen($phone) < 10) {
                echo "Skipping appointment ID {$appointment['id']} (invalid phone: '{$appointment['telefone']}')\n";
                continue;
            }
            if (strlen($phone) <= 11) {
                $phone = "55" . $phone;
            }
            
            // Generate link
            $token = md5($appointment['id'] . 'agenda_salt_9981' . $tenantId);
            $link = "https://" . strtolower($row['subdomain']) . ".tmatecnologia.com/confirmar-agendamento?id=" . $appointment['id'] . "&h=" . $token;
            
            // Build message content
            $msg = $row['message_template'];
            $placeholders = [
                'cliente' => $appointment['cliente_nome'],
                'data_agenda' => date('d/m/Y', strtotime($targetDate)),
                'hora' => substr($appointment['hora_inicio'], 0, 5),
                'veiculo' => $appointment['veiculo'] ?: 'Não informado',
                'placa' => $appointment['placa'] ?: 'Não informada',
                'servico' => $appointment['servico'] ?: 'Geral',
                'oficina' => $row['oficina_nome'],
                'link' => $link
            ];
            
            foreach ($placeholders as $k => $v) {
                $msg = str_replace('{{' . $k . '}}', $v, $msg);
                $msg = str_replace('{' . $k . '}', $v, $msg);
            }
            
            // Send request to Evolution API
            $instanceName = "tenant_" . $row['subdomain'];
            $evoUrl = "http://oficina_whatsapp:8080/message/sendText/" . $instanceName;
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
            
            $ch = curl_init($evoUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "Content-Type: application/json",
                "apikey: " . $globalApiKey
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 201 || $httpCode === 200) {
                // Success: update correct status column
                $stmtUpdate = $db->prepare("UPDATE agendamentos SET $sentColumn = true WHERE id = ?");
                $stmtUpdate->execute([$appointment['id']]);
                echo "SUCCESS: Reminder sent to {$appointment['cliente_nome']} ({$phone})\n";
            } else {
                echo "FAILED: To send reminder to {$appointment['cliente_nome']} (HTTP $httpCode): $response\n";
            }
        }
    }
    
    echo "Done.\n";
} catch(Exception $e) {
    echo "CRITICAL ERROR: " . $e->getMessage() . "\n";
}
